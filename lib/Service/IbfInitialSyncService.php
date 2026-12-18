<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Service;

use OCA\FlzBqPlanning\Sync\IbfSyncConfig;
use OCA\FlzBqPlanning\Sync\IbfSyncSignature;
use OCP\Http\Client\IClientService;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Initialer Vollabgleich (Vertrag ibf-wp-sync-v1, §4.3/§6.2): NC zieht den
 * signierten Vollabzug vom WP-Endpunkt /wp-json/flz-ibf/v1/sync/full und
 * wendet ihn idempotent an.
 */
final class IbfInitialSyncService {
    public function __construct(
        private IbfSyncConfig $config,
        private IClientService $clientService,
        private IbfSyncService $syncService,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * Vollabzug von WP abrufen und anwenden.
     *
     * @return array{ok: bool, code: string, fortbildungen: int, anmeldungen: int}
     */
    public function pullFromWordPress(): array {
        $fail = static fn (string $code): array => ['ok' => false, 'code' => $code, 'fortbildungen' => 0, 'anmeldungen' => 0];
        if (!$this->config->isEnabled()) {
            return $fail('sync_disabled');
        }
        $body = '';
        $headers = IbfSyncSignature::signedHeaders($this->config->secret(), $body);
        try {
            $response = $this->clientService->newClient()->get(
                $this->config->wpUrl() . '/wp-json/flz-ibf/v1/sync/full',
                ['headers' => $headers, 'timeout' => 30],
            );
        } catch (Throwable $e) {
            $this->logger->warning('IBF-Sync: initialer Vollabzug fehlgeschlagen ({class})', ['class' => $e::class, 'app' => 'flzbqplanung']);
            return $fail('http_error');
        }
        if ($response->getStatusCode() !== 200) {
            return $fail('http_' . $response->getStatusCode());
        }
        $data = json_decode((string)$response->getBody(), true);
        if (!is_array($data)) {
            return $fail('invalid_payload');
        }
        // WP-REST-Adapter liefert {"status":200,"body":{...}} — beide Ebenen abbilden.
        if (isset($data['body']) && is_array($data['body'])) {
            $data = array_merge($data, $data['body']);
        }
        if (($data['contract'] ?? '') !== IbfSyncService::CONTRACT || !is_array($data['payload'] ?? null)) {
            return $fail('invalid_payload');
        }
        $error = $this->syncService->applyEvent('sync.initial', $data['payload']);
        if ($error !== null) {
            return $fail($error);
        }
        $fortbildungen = $this->syncService->listFortbildungen();
        return [
            'ok' => true,
            'code' => 'ok',
            'fortbildungen' => count($fortbildungen),
            'anmeldungen' => array_sum(array_map(static fn (array $fb): int => count($fb['anmeldungen']), $fortbildungen)),
        ];
    }
}
