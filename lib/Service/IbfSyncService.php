<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Service;

use OCA\FlzBqPlanning\Repository\IbfSyncRepository;
use OCA\FlzBqPlanning\Sync\IbfHtmlSanitizer;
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
                if (isset($payload['kurzbeschreibung'])) {
                    $payload['kurzbeschreibung'] = IbfHtmlSanitizer::sanitize((string)$payload['kurzbeschreibung']);
                }
                $payload['kategorie'] = self::sanitizeKategorie((string)($payload['kategorie'] ?? ''));
                $payload['farbe'] = self::sanitizeFarbe((string)($payload['farbe'] ?? ''));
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
                if (isset($fb['kurzbeschreibung'])) {
                    $fb['kurzbeschreibung'] = IbfHtmlSanitizer::sanitize((string)$fb['kurzbeschreibung']);
                }
                $fb['kategorie'] = self::sanitizeKategorie((string)($fb['kategorie'] ?? ''));
                $fb['farbe'] = self::sanitizeFarbe((string)($fb['farbe'] ?? ''));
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
     * NC-seitig eine Fortbildung anlegen (Vertrag §11): Platzhalter-wp_post_id
     * aus dem reservierten negativen Bereich, Persistenz + Payload für den
     * Rückkanal. Liefert ['ok'=>bool, ...].
     *
     * @return array{ok: bool, error?: string, wp_post_id?: int, payload?: array<string, mixed>, fortbildung?: array<string, mixed>}
     */
    public function createFortbildung(array $data): array {
        $error = $this->validateEditableFortbildung($data);
        if ($error !== null) {
            return ['ok' => false, 'error' => $error];
        }
        $wpPostId = $this->repository->nextNegativeWpPostId();
        $payload = $this->buildFortbildungPayload($wpPostId, $data);
        $id = $this->repository->upsertFortbildung($payload);
        $this->repository->replaceTermine($id, $this->sanitizeTermine((array)($payload['termine'] ?? [])));
        return [
            'ok' => true,
            'wp_post_id' => $wpPostId,
            'payload' => $payload,
            'fortbildung' => $this->fortbildungWithTermine($wpPostId),
        ];
    }

    /**
     * NC-seitig eine Fortbildung bearbeiten (Vertrag §11). Unbekannte Referenz
     * -> unknown_reference.
     *
     * @return array{ok: bool, error?: string, wp_post_id?: int, payload?: array<string, mixed>, fortbildung?: array<string, mixed>}
     */
    public function updateFortbildung(int $wpPostId, array $data): array {
        $existing = $this->repository->findFortbildungByWpId($wpPostId);
        if ($existing === null) {
            return ['ok' => false, 'error' => 'unknown_reference'];
        }
        $merged = array_merge($existing, $data);
        $error = $this->validateEditableFortbildung($merged);
        if ($error !== null) {
            return ['ok' => false, 'error' => $error];
        }
        $payload = $this->buildFortbildungPayload($wpPostId, $merged);
        $id = $this->repository->upsertFortbildung($payload);
        if (array_key_exists('termine', $data)) {
            $this->repository->replaceTermine($id, $this->sanitizeTermine((array)($payload['termine'] ?? [])));
        }
        return [
            'ok' => true,
            'wp_post_id' => $wpPostId,
            'payload' => $payload,
            'fortbildung' => $this->fortbildungWithTermine($wpPostId),
        ];
    }

    /**
     * NC-Platzhalter-wp_post_id auf die echte WP-Post-ID migrieren (Vertrag §11).
     */
    public function migrateFortbildungWpId(int $fromWpPostId, int $toWpPostId): bool {
        return $this->repository->migrateWpPostId($fromWpPostId, $toWpPostId);
    }

    /**
     * Eine Fortbildung inkl. Terminblöcke liefern (null wenn unbekannt).
     *
     * @return array<string, mixed>|null
     */
    public function getFortbildung(int $wpPostId): ?array {
        $fb = $this->repository->findFortbildungByWpId($wpPostId);
        if ($fb === null) {
            return null;
        }
        $fb['termine'] = $this->repository->termine((int)$fb['id']);
        return $fb;
    }

    /** @return array<string, mixed> */
    private function fortbildungWithTermine(int $wpPostId): array {
        return $this->getFortbildung($wpPostId) ?? [];
    }

    /**
     * Editierbare Fortbildungsfelder validieren (Titel Pflicht, Kapazität >= 0,
     * Anmeldeschluss optional JJJJ-MM-TT).
     *
     * @return string|null Fehlercode oder null
     */
    private function validateEditableFortbildung(array $data): ?string {
        if (!isset($data['title']) || trim((string)$data['title']) === '') {
            return 'invalid_payload';
        }
        $kap = (int)($data['kapazitaet'] ?? 0);
        if ($kap < 0) {
            return 'invalid_payload';
        }
        $schluss = (string)($data['anmeldeschluss'] ?? '');
        if ('' !== $schluss && preg_match('/^\d{4}-\d{2}-\d{2}$/', $schluss) !== 1) {
            return 'invalid_payload';
        }
        return null;
    }

    /**
     * Kategorie sanitizen: HTML entfernen, auf 128 Zeichen begrenzen (Vertrag §12 v1.2).
     */
    public static function sanitizeKategorie(string $value): string {
        // script/style-Blöcke samt Inhalt entfernen, dann Tags strippen.
        $value = (string)preg_replace('#<(script|style)[^>]*>.*?</\1>#is', '', $value);
        $clean = trim(strip_tags($value));
        if (function_exists('mb_substr')) {
            return mb_substr($clean, 0, 128);
        }
        return substr($clean, 0, 128);
    }

    /**
     * Farbe sanitizen: nur #RRGGBB (Großbuchstaben) oder leerer String (Vertrag §12 v1.2).
     */
    public static function sanitizeFarbe(string $value): string {
        $value = trim($value);
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1) {
            return strtoupper($value);
        }
        return '';
    }

    /**
     * Volles §4.1-Payload (inkl. kurzbeschreibung, Vertrag §11) für Persistenz
     * und Rückkanal bauen.
     *
     * @return array<string, mixed>
     */
    private function buildFortbildungPayload(int $wpPostId, array $data): array {
        return [
            'wp_post_id' => $wpPostId,
            'title' => trim((string)$data['title']),
            'kurzbeschreibung' => IbfHtmlSanitizer::sanitize((string)($data['kurzbeschreibung'] ?? '')),
            'zielgruppe' => (string)($data['zielgruppe'] ?? ''),
            'ort' => (string)($data['ort'] ?? ''),
            'kapazitaet' => max(0, (int)($data['kapazitaet'] ?? 0)),
            'anmeldeschluss' => (string)($data['anmeldeschluss'] ?? ''),
            'sichtbar' => !empty($data['sichtbar']),
            'kategorie' => self::sanitizeKategorie((string)($data['kategorie'] ?? '')),
            'farbe' => self::sanitizeFarbe((string)($data['farbe'] ?? '')),
            'felder' => array_values((array)($data['felder'] ?? [])),
            'termine' => $this->sanitizeTermine((array)($data['termine'] ?? [])),
            'updated_at' => gmdate('c'),
        ];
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
     * Alle Anmeldungen über alle Fortbildungen (flache Liste inkl. Fortbildungs-Titel
     * und wp_post_id), optional gefiltert. Für die Gesamtübersicht und den Endpoint
     * GET /api/ibf/anmeldungen. Archivierte (historische) Fortbildungen bleiben
     * hier erhalten (Archiv-Modus).
     *
     * @return list<array<string, mixed>>
     */
    public function listAnmeldungen(?int $wpPostId = null, ?string $status = null): array {
        if ($status !== null && $status !== '' && !isset(self::STATUS_MAP[$status])) {
            $errorCode = 'invalid_status';
            throw new \InvalidArgumentException($errorCode);
        }
        $out = [];
        foreach ($this->repository->fortbildungen(true) as $fb) {
            if ($wpPostId !== null && (int)$fb['wpPostId'] !== $wpPostId) {
                continue;
            }
            foreach ($this->repository->anmeldungen((int)$fb['id']) as $an) {
                if ($status !== null && $status !== '' && (string)$an['status'] !== $status) {
                    continue;
                }
                $an['wpPostId'] = (int)$fb['wpPostId'];
                $an['fortbildungTitle'] = (string)$fb['title'];
                $an['fortbildungWpPostId'] = (int)$fb['wpPostId'];
                $an['fortbildungArchived'] = !empty($fb['deletedAt']);
                $out[] = $an;
            }
        }
        return $out;
    }

    /**
     * Fortbildung löschen mit Modus-Unterscheidung (Vertrag: Konsequenzen im
     * Lösch-Dialog). Historisch (alle Terminblöcke + Anmeldeschluss in der
     * Vergangenheit) -> Soft-Delete (deleted_at), Anmeldungen bleiben als Archiv.
     * Aktuell/zukünftig -> Hart-Löschung von Fortbildung, Terminen und allen
     * Anmeldungen (personenbezogene Daten). Idempotent über bereits_deleted.
     *
     * @return array{ok: bool, error?: string, mode?: string, wp_post_id?: int}
     */
    public function deleteFortbildung(int $wpPostId): array {
        $fb = $this->repository->findFortbildungByWpId($wpPostId);
        if ($fb === null) {
            return ['ok' => false, 'error' => 'unknown_reference'];
        }
        if (!empty($fb['deletedAt'])) {
            return ['ok' => false, 'error' => 'already_deleted'];
        }
        $fb['termine'] = $this->repository->termine((int)$fb['id']);
        if ($this->isHistoricalFortbildung($fb)) {
            // DATETIME-Spalte: MySQL-kompatibles Format (gmdate('c') wäre ISO-8601 und würde abgelehnt).
            $this->repository->markFortbildungDeleted($wpPostId, gmdate('Y-m-d H:i:s'));
            return ['ok' => true, 'mode' => 'archived', 'wp_post_id' => $wpPostId];
        }
        $this->repository->deleteAnmeldungenByFortbildungId((int)$fb['id']);
        $this->repository->deleteTermineByFortbildungId((int)$fb['id']);
        $this->repository->deleteFortbildungByWpId($wpPostId);
        return ['ok' => true, 'mode' => 'deleted', 'wp_post_id' => $wpPostId];
    }

    /**
     * Historisch = alle Terminblöcke UND der Anmeldeschluss liegen in der
     * Vergangenheit (vs. heute, UTC wie serverseitig). Ohne Datumswerte ->
     * nicht historisch (Vorsicht: totale Löschung).
     *
     * @param array<string, mixed> $fb
     */
    public function isHistoricalFortbildung(array $fb): bool {
        $dates = [];
        foreach ((array)($fb['termine'] ?? []) as $t) {
            if (!empty($t['datum']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$t['datum']) === 1) {
                $dates[] = (string)$t['datum'];
            }
        }
        if (!empty($fb['anmeldeschluss']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$fb['anmeldeschluss']) === 1) {
            $dates[] = (string)$fb['anmeldeschluss'];
        }
        if ($dates === []) {
            return false;
        }
        $today = gmdate('Y-m-d');
        foreach ($dates as $date) {
            if ($date >= $today) {
                return false;
            }
        }
        return true;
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
