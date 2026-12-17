<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Controller;

use OCA\FlzBqPlanning\AppInfo\Application;
use OCA\FlzBqPlanning\Repository\RunRepository;
use OCA\FlzBqPlanning\Repository\CurriculumTemplateRepository;
use OCA\FlzBqPlanning\Repository\TeachingRepository;
use OCA\FlzBqPlanning\Service\PlanningSettingsService;
use OCA\FlzBqPlanning\Service\RunService;
use OCA\FlzBqPlanning\Service\AuthorizationService;
use OCA\FlzBqPlanning\Service\IbfSyncService;
use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManager;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Http;
use OCP\IRequest;
use OCP\IL10N;

final class PageController extends Controller {
    public function __construct(
        IRequest $request,
        private RunRepository $runs,
        private CurriculumTemplateRepository $curriculumTemplates,
        private PlanningSettingsService $settingsService,
        private TeachingRepository $teaching,
        private RunService $runService,
        private AuthorizationService $authorization,
        private TemporaryAdminAccessManager $temporaryAdminAccess,
        private IbfSyncService $ibfSync,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    #[NoCSRFRequired]
    #[NoAdminRequired]
    public function index(): TemplateResponse {
        $hasBqAccess = $this->authorization->hasAnyAccess();
        $canManageAdminAccess = $this->temporaryAdminAccess->canManageGrants();
        $showMissingAdminGrant = $this->temporaryAdminAccess->currentAdminNeedsGrant() && $this->privacyAppActive();
        if (!$hasBqAccess && !$canManageAdminAccess && !$showMissingAdminGrant) {
            return new TemplateResponse('core', '403', [], 'guest', Http::STATUS_FORBIDDEN);
        }
        $capabilities = $hasBqAccess ? $this->authorization->capabilities() : [
            'admin' => false,
            'planning' => false,
            'teaching' => false,
            'publishing' => false,
            'pfkPool' => false,
        ];
        $hasRunAccess = $hasBqAccess && $this->authorization->hasRunAccess();
        $runs = $hasRunAccess ? array_map(function (array $run): array {
                $run['modules'] = $this->runs->modules((int)$run['id']);
                $run['moduleConflicts'] = $this->runService->moduleConflicts($run['modules']);
                return $run;
            }, $this->runs->runs()) : [];
        return new TemplateResponse(Application::APP_ID, 'index', [
            'runs' => $runs,
            'curriculumTemplate' => $capabilities['planning'] ? $this->curriculumTemplates->current() : null,
            'curriculumTemplates' => $capabilities['planning'] ? $this->curriculumTemplates->list() : [],
            'settings' => $capabilities['admin'] || $capabilities['planning'] ? $this->settingsService->current() : [],
            'lecturers' => $capabilities['teaching']
                ? $this->teaching->lecturers()
                : ($capabilities['pfkPool'] ? $this->teaching->lecturers('internal') : []),
            'teachingRequests' => $capabilities['teaching'] ? $this->teaching->requests() : [],
            'capabilities' => $capabilities,
            'canManageAdminAccess' => $canManageAdminAccess,
            'showMissingAdminGrant' => $showMissingAdminGrant,
            'showAdminAccessLink' => $canManageAdminAccess && $showMissingAdminGrant,
            'hasBqAccess' => $hasBqAccess,
            'hasRunAccess' => $hasRunAccess,
            'ibfFortbildungen' => $capabilities['planning'] ? $this->ibfSync->listFortbildungen() : [],
            'ibfAnmeldungen' => $capabilities['planning'] ? $this->ibfSync->listAnmeldungen() : [],
        ]);
    }

    /**
     * The missing-admin-grant overlay may only be shown when the privacy app
     * flz_data_protection is available with a confirmed data protection role.
     * Deny by default: a missing capability or a failing capability lookup
     * disables the overlay.
     */
    private function privacyAppActive(): bool {
        try {
            $capabilities = \OCP\Server::get('\\OC\\CapabilitiesManager')->getCapabilities();
            $dataProtection = $capabilities['flz_data_protection'] ?? null;
            return is_array($dataProtection)
                && ($dataProtection['available'] ?? false) === true
                && ($dataProtection['dpo_configured'] ?? false) === true;
        } catch (\Throwable) {
            return false;
        }
    }
}
