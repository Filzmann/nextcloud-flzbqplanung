<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Controller;

use OCA\FlzBqPlanning\AppInfo\Application;
use OCA\FlzBqPlanning\Exception\AccessDeniedException;
use OCA\FlzBqPlanning\Service\AuthorizationService;
use OCA\FlzBqPlanning\Service\IbfInitialSyncService;
use OCA\FlzBqPlanning\Service\IbfOutboundSyncService;
use OCA\FlzBqPlanning\Service\IbfSyncService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

/**
 * IBF-Planungs-API für den IBF-Tab der App (CSRF-geschützt, deny by default:
 * nur mit Planungs-Berechtigung; serverseitige Prüfung, UI-Sichtbarkeit
 * erteilt keine Rechte).
 */
final class IbfController extends Controller {
    public function __construct(
        IRequest $request,
        private IbfSyncService $syncService,
        private AuthorizationService $authorization,
        private IbfOutboundSyncService $outbound,
        private IbfInitialSyncService $initialSync,
        private IUserSession $userSession,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    /**
     * GET /api/ibf/fortbildungen — alle sync'ed Fortbildungen inkl. Termine + Anmeldungen.
     */
    #[NoAdminRequired]
    public function fortbildungen(): JSONResponse {
        $this->requirePlanning();
        return new JSONResponse(['fortbildungen' => $this->syncService->listFortbildungen()]);
    }

    /**
     * POST /api/ibf/anmeldungen/{wpAnmeldungId}/status — Status in NC ändern
     * und signiert an WP zurückmelden (Rückkanal NC→WP).
     */
    #[NoAdminRequired]
    public function updateAnmeldungStatus(int $wpAnmeldungId, string $status): JSONResponse {
        $this->requirePlanning();
        if (!isset(IbfSyncService::STATUS_MAP[$status])) {
            return new JSONResponse(['ok' => false, 'error' => 'invalid_status'], 422);
        }
        $anmeldung = null;
        foreach ($this->syncService->listFortbildungen() as $fb) {
            foreach ($fb['anmeldungen'] as $an) {
                if ((int)$an['wpAnmeldungId'] === $wpAnmeldungId) {
                    $anmeldung = $an;
                    break 2;
                }
            }
        }
        if ($anmeldung === null) {
            return new JSONResponse(['ok' => false, 'error' => 'unknown_reference'], 404);
        }
        $sourceUpdatedAt = gmdate('c');
        $this->syncService->updateStatus($wpAnmeldungId, $status, $sourceUpdatedAt);
        $this->outbound->sendEvent('anmeldung.updated', [
            'wp_anmeldung_id' => $wpAnmeldungId,
            'wp_post_id' => (int)$anmeldung['wpPostId'],
            'status' => $status,
            'notiz' => $anmeldung['notiz'] ?? '',
            'updated_at' => $sourceUpdatedAt,
        ]);
        return new JSONResponse(['ok' => true, 'status' => $status]);
    }

    /**
     * POST /api/ibf/fortbildungen — Fortbildung NC-seitig anlegen (Vertrag §11).
     * Persistenz in flz_bq_ibf_* + signierter Rückkanal fortbildung.created an WP.
     */
    #[NoAdminRequired]
    public function createFortbildung(
        string $title = '',
        string $kurzbeschreibung = '',
        string $ort = '',
        string $zielgruppe = '',
        int $kapazitaet = 0,
        string $anmeldeschluss = '',
        bool $sichtbar = true,
        array $termine = [],
    ): JSONResponse {
        $this->requirePlanning();
        $result = $this->syncService->createFortbildung([
            'title' => $title,
            'kurzbeschreibung' => $kurzbeschreibung,
            'ort' => $ort,
            'zielgruppe' => $zielgruppe,
            'kapazitaet' => $kapazitaet,
            'anmeldeschluss' => $anmeldeschluss,
            'sichtbar' => $sichtbar,
            'termine' => $termine,
        ]);
        if (!$result['ok']) {
            return new JSONResponse(['ok' => false, 'error' => $result['error']], 422);
        }
        $sync = $this->outbound->sendEvent('fortbildung.created', $result['payload']);
        $wpPostId = (int)$result['wp_post_id'];
        if (!empty($sync['wp_post_id']) && $wpPostId < 0) {
            // WP hat den Post angelegt und die echte ID gemeldet (Vertrag §11).
            if ($this->syncService->migrateFortbildungWpId($wpPostId, (int)$sync['wp_post_id'])) {
                $wpPostId = (int)$sync['wp_post_id'];
            }
        }
        return new JSONResponse([
            'ok' => true,
            'wp_post_id' => $wpPostId,
            'fortbildung' => $this->syncService->getFortbildung($wpPostId) ?? $result['fortbildung'],
            'sync' => $sync,
        ]);
    }

    /**
     * PUT /api/ibf/fortbildungen/{wpPostId} — Fortbildung NC-seitig bearbeiten
     * (Vertrag §11) + signierter Rückkanal fortbildung.updated an WP.
     */
    #[NoAdminRequired]
    public function updateFortbildung(
        int $wpPostId,
        string $title = '',
        string $kurzbeschreibung = '',
        string $ort = '',
        string $zielgruppe = '',
        int $kapazitaet = 0,
        string $anmeldeschluss = '',
        bool $sichtbar = true,
        array $termine = [],
    ): JSONResponse {
        $this->requirePlanning();
        $result = $this->syncService->updateFortbildung($wpPostId, [
            'title' => $title,
            'kurzbeschreibung' => $kurzbeschreibung,
            'ort' => $ort,
            'zielgruppe' => $zielgruppe,
            'kapazitaet' => $kapazitaet,
            'anmeldeschluss' => $anmeldeschluss,
            'sichtbar' => $sichtbar,
            'termine' => $termine,
        ]);
        if (!$result['ok']) {
            $status = 'unknown_reference' === $result['error'] ? 404 : 422;
            return new JSONResponse(['ok' => false, 'error' => $result['error']], $status);
        }
        $sync = $this->outbound->sendEvent('fortbildung.updated', $result['payload']);
        return new JSONResponse([
            'ok' => true,
            'wp_post_id' => $result['wp_post_id'],
            'fortbildung' => $result['fortbildung'],
            'sync' => $sync,
        ]);
    }

    /**
     * POST /api/ibf/sync/pull — initialen Vollabgleich von WP abrufen (signiert, idempotent).
     */
    #[NoAdminRequired]
    public function pullInitial(): JSONResponse {
        $this->requirePlanning();
        $result = $this->initialSync->pullFromWordPress();
        if (!$result['ok']) {
            return new JSONResponse(['ok' => false, 'error' => $result['code']], 502);
        }
        return new JSONResponse($result);
    }

    private function requirePlanning(): void {
        $user = $this->userSession->getUser();
        if ($user === null || !$this->authorization->can(AuthorizationService::PLANNING)) {
            throw new AccessDeniedException('Planungs-Berechtigung erforderlich.');
        }
    }
}
