<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Service;

use OCA\FlzBqPlanning\Sync\IbfSyncConfig;
use OCA\FlzBqPlanning\Sync\IbfSyncSignature;
use OCP\Http\Client\IClientService;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Rückkanal NC→WP (Vertrag ibf-wp-sync-v1, §6.2): signierte Events an den
 * WP-REST-Endpunkt /wp-json/flz-ibf/v1/sync/event. Best effort; Fehlversuche
 * werden nur geloggt (Event-Typ + Fehlercode, keine personenbezogenen Daten,
 * keine Secrets).
 */
final class IbfOutboundSyncService {
    public function __construct(
        private IbfSyncConfig $config,
        private IClientService $clientService,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * Event signiert an WP senden.
     *
     * @return array{ok: bool, code: string, http: int}
     */
    public function sendEvent(string $event, array $payload): array {
        if (!$this->config->isEnabled()) {
            return ['ok' => false, 'code' => 'sync_disabled', 'http' => 0];
        }
        $body = (string)json_encode([
            'contract' => IbfSyncService::CONTRACT,
            'event' => $event,
            'event_id' => $this->uuid(),
            'occurred_at' => gmdate('c'),
            'source' => 'nc',
            'payload' => $payload,
        ], JSON_UNESCAPED_UNICODE);
        $headers = IbfSyncSignature::signedHeaders($this->config->secret(), $body);
        try {
            $response = $this->clientService->newClient()->post(
                $this->config->wpUrl() . '/wp-json/flz-ibf/v1/sync/event',
                ['headers' => $headers, 'body' => $body, 'timeout' => 10],
            );
            $code = $response->getStatusCode();
            $ok = $code >= 200 && $code < 300;
            if (!$ok) {
                $this->logger->warning('IBF-Sync: Rückkanal an WP abgelehnt: HTTP {code} für {event}', ['code' => $code, 'event' => $event, 'app' => 'flzbqplanung']);
            }
            $data = json_decode((string)$response->getBody(), true);
            $result = ['ok' => $ok, 'code' => $ok ? 'ok' : 'http_' . $code, 'http' => $code];
            // WP liefert {"status":200,"body":{"ok":true,"wp_post_id":N}} (REST-Adapter).
            $payload = is_array($data) ? ((array)($data['body'] ?? [])) + $data : [];
            if ($ok && !empty($payload['wp_post_id'])) {
                // WP meldet die echte Post-ID für NC-erzeugte Fortbildungen (Vertrag §11).
                $result['wp_post_id'] = (int)$payload['wp_post_id'];
            }
            return $result;
        } catch (Throwable $e) {
            $this->logger->warning('IBF-Sync: Rückkanal an WP fehlgeschlagen: {event} ({class})', ['event' => $event, 'class' => $e::class, 'app' => 'flzbqplanung']);
            return ['ok' => false, 'code' => 'http_error', 'http' => 0];
        }
    }

    /**
     * sync.ack an WP senden: NC quittiert die Übernahme der PB-Daten.
     */
    public function sendAck(int $wpAnmeldungId): array {
        return $this->sendEvent('sync.ack', ['wp_anmeldung_id' => $wpAnmeldungId, 'received_at' => gmdate('c')]);
    }

    private function uuid(): string {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);
        return sprintf('%s-%s-%s-%s-%s', substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4), substr($hex, 16, 4), substr($hex, 20, 12));
    }
}
