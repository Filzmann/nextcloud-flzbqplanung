<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Controller;

use OCA\FlzBqPlanning\AppInfo\Application;
use OCA\FlzBqPlanning\Service\IbfSyncService;
use OCA\FlzBqPlanning\Sync\IbfSyncConfig;
use OCA\FlzBqPlanning\Sync\IbfSyncSignature;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * Webhook-Endpunkt WP→NC (Vertrag ibf-wp-sync-v1, §6.1).
 *
 * NoCSRFRequired-Ausnahme (dokumentiert und begründet): Maschinen-Endpunkt
 * ohne Session/Cookie; die Authentifizierung erfolgt ausschließlich über die
 * HMAC-SHA256-Signatur (Timestamp + Body, Replay-Fenster 300 s) mit Shared
 * Secret aus der AppConfig. Rechte bleiben serverseitig deny-by-default: ohne
 * gültige Signatur wird jeder Request mit 401 abgelehnt. Alle anderen
 * Schreibrouten der App bleiben CSRF-geschützt.
 */
final class IbfWebhookController extends Controller {
    public function __construct(
        IRequest $request,
        private IbfSyncConfig $config,
        private IbfSyncService $syncService,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    /**
     * POST /api/ibf-sync/webhook — signierte Events von WP.
     */
    #[PublicPage]
    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function webhook(): JSONResponse {
        $headers = $this->syncHeaders();
        $body = $this->rawBody();
        $result = $this->process($headers, $body);
        return new JSONResponse($result['body'], $result['status']);
    }

    /**
     * POST /api/ibf-sync/health — signierter Healthcheck (WP prüft NC-Erreichbarkeit).
     */
    #[PublicPage]
    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function health(): JSONResponse {
        $headers = $this->syncHeaders();
        $body = $this->rawBody();
        if (!$this->config->isEnabled() || !$this->syncService->verifyRequest($this->config->secret(), $headers, $body)) {
            $error = $this->syncService->signatureErrorCode($headers);
            return new JSONResponse(['ok' => false, 'error' => $error], 401);
        }
        return new JSONResponse(['ok' => true]);
    }

    /**
     * Kernlogik (testbar ohne HTTP-Request): Signatur prüfen, Envelope anwenden.
     *
     * @param array<string, string> $headers kleingeschriebene Header-Namen
     * @return array{status: int, body: array<string, mixed>}
     */
    public function process(array $headers, string $body): array {
        if (!$this->config->isEnabled()) {
            return ['status' => 404, 'body' => ['ok' => false, 'error' => 'sync_disabled']];
        }
        if (!$this->syncService->verifyRequest($this->config->secret(), $headers, $body)) {
            return [
                'status' => 401,
                'body' => ['ok' => false, 'error' => $this->syncService->signatureErrorCode($headers)],
            ];
        }
        $envelope = json_decode($body, true);
        if (!is_array($envelope)) {
            return ['status' => 400, 'body' => ['ok' => false, 'error' => 'invalid_payload']];
        }
        $result = $this->syncService->applyEnvelope($envelope);
        if (!$result['ok']) {
            $status = match ($result['error'] ?? '') {
                'unknown_reference' => 404,
                'invalid_contract', 'unknown_event' => 400,
                default => 422,
            };
            return ['status' => $status, 'body' => ['ok' => false, 'error' => $result['error']]];
        }
        $bodyOut = ['ok' => true];
        if (!empty($result['duplicate'])) {
            $bodyOut['duplicate'] = true;
        }
        return ['status' => 200, 'body' => $bodyOut];
    }

    /** @return array<string, string> */
    private function syncHeaders(): array {
        return [
            'x_flz_sync_timestamp' => $this->request->getHeader(IbfSyncSignature::HEADER_TIMESTAMP),
            'x_flz_sync_signature' => $this->request->getHeader(IbfSyncSignature::HEADER_SIGNATURE),
        ];
    }

    private function rawBody(): string {
        // Request::getContent() ist in NC 35 protected — Rohkörper direkt lesen.
        return (string)file_get_contents('php://input');
    }
}
