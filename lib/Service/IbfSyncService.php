<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Service;

use OCA\FlzBqPlanning\Repository\IbfSyncRepository;
use OCA\FlzBqPlanning\Sync\IbfSyncSignature;
use Psr\Log\LoggerInterface;

/**
 * IBF-WP-Sync-Service (Vertrag ibf-wp-sync-v1): idempotente Upsert-Logik,
 * Statusmapping, Last-Write-Wins pro Datensatz über source_updated_at.
 * Fehlversuche werden nur geloggt (kein Dead-Letter), Duplikate über
 * event_id/Fremdschlüssel verworfen.
 */
final class IbfSyncService {
    public const CONTRACT = 'ibf-wp-sync-v1';

    public const EVENTS = [
        'fortbildung.created',
        'fortbildung.updated',
        'fortbildung.deleted',
        'anmeldung.created',
        'anmeldung.updated',
        'anmeldung.deleted',
        'sync.initial',
    ];

    /** Statusmodell-Mapping WP ↔ NC (1:1, Vertrag §5). */
    public const STATUS_MAP = [
        'angemeldet' => 'angemeldet',
        'bestaetigt' => 'bestaetigt',
        'warteliste' => 'warteliste',
        'abgemeldet' => 'abgemeldet',
        'krank' => 'krank',
    ];

    public function __construct(
        private IbfSyncRepository $repository,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * Signatur eines eingehenden Requests prüfen.
     *
     * @param array<string, string> $headers kleingeschriebene Header-Namen
     */
    public function verifyRequest(string $secret, array $headers, string $body, ?int $now = null): bool {
        return IbfSyncSignature::verify(
            $secret,
            (string)($headers['x_flz_sync_timestamp'] ?? ''),
            (string)($headers['x_flz_sync_signature'] ?? ''),
            $body,
            $now,
        );
    }

    public function signatureErrorCode(array $headers, ?int $now = null): string {
        return IbfSyncSignature::errorCode((string)($headers['x_flz_sync_timestamp'] ?? ''), $now);
    }

    /**
     * Envelope verarbeiten (WP→NC). Liefert ['ok'=>bool, ...]; Fehlercodes gemäß Vertrag §8.
     *
     * @return array{ok: bool, error?: string, duplicate?: bool}
     */
    public function applyEnvelope(array $envelope): array {
        if (($envelope['contract'] ?? '') !== self::CONTRACT) {
            return ['ok' => false, 'error' => 'invalid_contract'];
        }
        $event = (string)($envelope['event'] ?? '');
        if (!in_array($event, self::EVENTS, true)) {
            return ['ok' => false, 'error' => 'unknown_event'];
        }
        if (($envelope['source'] ?? '') !== 'wp') {
            return ['ok' => false, 'error' => 'invalid_payload'];
        }
        $eventId = (string)($envelope['event_id'] ?? '');
        if ($eventId !== '' && $this->repository->eventSeen($eventId)) {
            return ['ok' => true, 'duplicate' => true];
        }
        $payload = is_array($envelope['payload'] ?? null) ? $envelope['payload'] : [];
        $error = $this->applyEvent($event, $payload);
        if ($error !== null) {
            // Fehlversuche nur loggen (Vertrag §2), Event nicht als verarbeitet markieren.
            $this->logger->warning('IBF-Sync: Event {event} abgelehnt: {error}', ['event' => $event, 'error' => $error, 'app' => 'flzbqplanung']);
            return ['ok' => false, 'error' => $error];
        }
        if ($eventId !== '') {
            $this->repository->recordEvent($eventId, $event);
        }
        return ['ok' => true];
    }

    /**
     * Einzelnes Event anwenden. Null = ok, sonst Fehlercode.
     *
     * @return string|null
     */
    public function applyEvent(string $event, array $payload): ?string {
        switch ($event) {
            case 'fortbildung.created':
            case 'fortbildung.updated':
                $error = $this->validateFortbildungPayload($payload);
                if ($error !== null) {
                    return $error;
                }
                $existing = $this->repository->findFortbildungByWpId((int)$payload['wp_post_id']);
                if ($existing !== null && !$this->isNewer($payload['updated_at'] ?? '', $existing['sourceUpdatedAt'])) {
                    return null; // LWW: älterer Stand wird verworfen.
                }
                $id = $this->repository->upsertFortbildung($payload);
                if (isset($payload['termine']) && is_array($payload['termine'])) {
                    $this->repository->replaceTermine($id, $this->sanitizeTermine($payload['termine']));
                }
                return null;
            case 'fortbildung.deleted':
                if (empty($payload['wp_post_id'])) {
                    return 'invalid_payload';
                }
                if (!$this->repository->deleteFortbildungByWpId((int)$payload['wp_post_id'])) {
                    return 'unknown_reference';
                }
                return null;
            case 'anmeldung.created':
            case 'anmeldung.updated':
                $error = $this->validateAnmeldungPayload($payload);
                if ($error !== null) {
                    return $error;
                }
                $fb = $this->repository->findFortbildungByWpId((int)$payload['wp_post_id']);
                if ($fb === null) {
                    return 'unknown_reference';
                }
                $payload['wp_post_id'] = $fb['id']; // auf interne ID auflösen
                $existing = $this->repository->findAnmeldungByWpId((int)$payload['wp_anmeldung_id']);
                if ($existing === null && 'anmeldung.updated' === $event) {
                    // update einer unbekannten Referenz -> 404 (created legt an).
                    return 'unknown_reference';
                }
                if ($existing !== null && !$this->isNewer($payload['updated_at'] ?? '', $existing['sourceUpdatedAt'])) {
                    return null; // LWW.
                }
                $this->repository->upsertAnmeldung($payload);
                return null;
            case 'anmeldung.deleted':
                if (empty($payload['wp_anmeldung_id'])) {
                    return 'invalid_payload';
                }
                if (!$this->repository->deleteAnmeldungByWpId((int)$payload['wp_anmeldung_id'])) {
                    return 'unknown_reference';
                }
                return null;
            case 'sync.initial':
                return $this->applyInitial($payload);
            default:
                return 'unknown_event';
        }
    }

    /**
     * Initialer Vollabgleich (idempotent über Fremdschlüssel).
     *
     * @return string|null
     */
    public function applyInitial(array $payload): ?string {
        foreach ((array)($payload['fortbildungen'] ?? []) as $fb) {
            if (!is_array($fb) || empty($fb['wp_post_id'])) {
                return 'invalid_payload';
            }
            $error = $this->validateFortbildungPayload($fb);
            if ($error !== null) {
                return $error;
            }
            $existing = $this->repository->findFortbildungByWpId((int)$fb['wp_post_id']);
            if ($existing === null || $this->isNewer($fb['updated_at'] ?? '', $existing['sourceUpdatedAt'])) {
                $id = $this->repository->upsertFortbildung($fb);
                if (isset($fb['termine']) && is_array($fb['termine'])) {
                    $this->repository->replaceTermine($id, $this->sanitizeTermine($fb['termine']));
                }
            }
        }
        foreach ((array)($payload['anmeldungen'] ?? []) as $an) {
            if (!is_array($an) || empty($an['wp_anmeldung_id']) || empty($an['wp_post_id'])) {
                return 'invalid_payload';
            }
            $error = $this->validateAnmeldungPayload($an);
            if ($error !== null) {
                return $error;
            }
            $fb = $this->repository->findFortbildungByWpId((int)$an['wp_post_id']);
            if ($fb === null) {
                return 'unknown_reference';
            }
            $an['wp_post_id'] = $fb['id'];
            $existing = $this->repository->findAnmeldungByWpId((int)$an['wp_anmeldung_id']);
            if ($existing === null || $this->isNewer($an['updated_at'] ?? '', $existing['sourceUpdatedAt'])) {
                $this->repository->upsertAnmeldung($an);
            }
        }
        return null;
    }

    /**
     * LWW: Event-Zeitstempel neuer als gespeicherter Stand?
     */
    public function isNewer(string $updatedAt, string $existingSourceUpdatedAt): bool {
        $ts = strtotime($updatedAt);
        $existing = strtotime($existingSourceUpdatedAt);
        if ($ts === false) {
            return true; // ungültiger/absenter Zeitstempel: nicht zurückweisen
        }
        return $existing === false || $ts > $existing;
    }

    /** @return string|null Fehlercode oder null */
    private function validateFortbildungPayload(array $payload): ?string {
        if (empty($payload['wp_post_id']) || !is_numeric($payload['wp_post_id'])) {
            return 'invalid_payload';
        }
        if (!isset($payload['title']) || trim((string)$payload['title']) === '') {
            return 'invalid_payload';
        }
        return null;
    }

    /** @return string|null Fehlercode oder null */
    private function validateAnmeldungPayload(array $payload): ?string {
        if (empty($payload['wp_anmeldung_id']) || !is_numeric($payload['wp_anmeldung_id'])) {
            return 'invalid_payload';
        }
        if (empty($payload['wp_post_id']) || !is_numeric($payload['wp_post_id'])) {
            return 'invalid_payload';
        }
        $status = (string)($payload['status'] ?? '');
        if (!isset(self::STATUS_MAP[$status])) {
            return 'invalid_status';
        }
        return null;
    }

    /**
     * Terminblöcke sanitizen (Vertrag §4.1).
     *
     * @return list<array{datum: string, beginn: string, ende: string}>
     */
    public function sanitizeTermine(array $termine): array {
        $out = [];
        foreach ($termine as $t) {
            if (!is_array($t)) {
                continue;
            }
            $datum = (string)($t['datum'] ?? '');
            $beginn = (string)($t['beginn'] ?? '');
            $ende = (string)($t['ende'] ?? '');
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $datum) !== 1
                || preg_match('/^\d{2}:\d{2}$/', $beginn) !== 1
                || preg_match('/^\d{2}:\d{2}$/', $ende) !== 1) {
                continue;
            }
            $out[] = ['datum' => $datum, 'beginn' => $beginn, 'ende' => $ende];
        }
        usort($out, static fn (array $a, array $b): int => strcmp($a['datum'] . $a['beginn'], $b['datum'] . $b['beginn']));
        return $out;
    }

    /**
     * Status einer Anmeldung lokal setzen (NC-seitige Änderung, wird per
     * Rückkanal an WP gemeldet).
     */
    public function updateStatus(int $wpAnmeldungId, string $status, string $sourceUpdatedAt): bool {
        if (!isset(self::STATUS_MAP[$status])) {
            return false;
        }
        return $this->repository->setAnmeldungStatus($wpAnmeldungId, self::STATUS_MAP[$status], $sourceUpdatedAt);
    }

    /**
     * Alle Fortbildungen inkl. Termine (für UI/API).
     *
     * @return list<array<string, mixed>>
     */
    public function listFortbildungen(): array {
        $out = [];
        foreach ($this->repository->fortbildungen() as $fb) {
            $fb['termine'] = $this->repository->termine((int)$fb['id']);
            $fb['anmeldungen'] = array_map(static function (array $an) use ($fb): array {
                $an['wpPostId'] = (int)$fb['wpPostId'];
                return $an;
            }, $this->repository->anmeldungen((int)$fb['id']));
            $out[] = $fb;
        }
        return $out;
    }
}
