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
use OCA\FlzBqPlanning\Service\LecturerOverviewService;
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
        private LecturerOverviewService $lecturerOverview,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    /**
     * Z17: Per GET-Param ?template=<key> gewaehlte Vorlage (validiert gegen die Liste,
     * Fallback: zentrale Vorlage).
     */
    private function selectedTemplateKey(): string {
        $requested = (string)$this->request->getParam('template', CurriculumTemplateRepository::CENTRAL_KEY);
        $keys = array_map(static fn (array $template): string => (string)($template['key'] ?? ''), $this->curriculumTemplates->list());
        if (in_array($requested, $keys, true)) {
            return $requested;
        }
        return CurriculumTemplateRepository::CENTRAL_KEY;
    }

    private function selectedTemplate(): ?array {
        return $this->curriculumTemplates->findByKey($this->selectedTemplateKey())
            ?? $this->curriculumTemplates->current();
    }

    /**
     * Z29: Aktiver Sekundär-Tab per GET-Param ?tab=<name> (runs|vorlagen|
     * lecturers|ibf|settings), gegen die Berechtigungen validiert. Default:
     * erster verfügbarer Tab (mit Run-Zugriff "runs", sonst z. B. "vorlagen").
     */
    private function activeTab(array $capabilities, bool $hasRunAccess): string {
        $allowed = [];
        if ($hasRunAccess) {
            $allowed[] = 'runs';
        }
        if ($capabilities['planning']) {
            $allowed[] = 'vorlagen';
        }
        if ($capabilities['teaching'] || $capabilities['pfkPool']) {
            $allowed[] = 'lecturers';
        }
        if ($capabilities['planning']) {
            $allowed[] = 'ibf';
        }
        if ($capabilities['admin']) {
            $allowed[] = 'settings';
            // Z63: eigener Tab „Mailvorlagen“ (RTE für das Anfrage-Mail-Template)
            $allowed[] = 'mailtemplates';
        }
        $requested = (string)$this->request->getParam('tab', '');
        if (in_array($requested, $allowed, true)) {
            return $requested;
        }
        // Z40: Default-Tab ist immer „Durchläufe“, sobald Run-Zugriff besteht —
        // auch wenn weitere Tabs verfügbar wären. ?tab= bleibt für Direktlinks.
        if (in_array('runs', $allowed, true)) {
            return 'runs';
        }
        return $allowed[0] ?? 'runs';
    }

    /**
     * Z41: Planungsjahr aus ?year=<jjjj> (validiert 2000-2200), Default aktuelles
     * Jahr. Wird als currentYear an das Template gegeben, damit die Jahrestabelle
     * nach einem Reload im gewählten Jahr bleibt.
     */
    private function requestedYear(): int {
        $year = (int)$this->request->getParam('year', 0);
        if ($year >= 2000 && $year <= 2200) {
            return $year;
        }
        return (int)gmdate('Y');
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
        $lecturers = $capabilities['teaching']
            ? $this->teaching->lecturers()
            : ($capabilities['pfkPool'] ? $this->teaching->lecturers('internal') : []);
        $teachingRequests = $capabilities['teaching'] ? $this->teaching->requests() : [];
        $runs = $hasRunAccess ? array_map(function (array $run): array {
                $run['modules'] = $this->runs->modules((int)$run['id']);
                $run['moduleConflicts'] = $this->runService->moduleConflicts($run['modules']);
                // Z43: Run ohne Vorlagen-Wahl -> Template-Picker im Run-Editor anzeigen
                $run['needsTemplate'] = (int)($run['templateAssigned'] ?? 0) !== 1;
                return $run;
            }, $this->runs->runs()) : [];
        return new TemplateResponse(Application::APP_ID, 'index', [
            'runs' => $runs,
            // Z43: Vorlagen-Picker im Run-Editor — verfügbare Curriculum-Vorlagen
            'templateChoices' => $capabilities['planning'] ? $this->curriculumTemplates->list() : [],
            // Z17: Vorlagen-Dropdown — angezeigte Vorlage per GET-Param ?template=<key>
            // (gegen die Liste validiert, Fallback zentrale Vorlage).
            'curriculumTemplate' => $capabilities['planning'] ? $this->selectedTemplate() : null,
            'curriculumTemplates' => $capabilities['planning'] ? $this->curriculumTemplates->list() : [],
            'selectedTemplateKey' => $capabilities['planning'] ? $this->selectedTemplateKey() : CurriculumTemplateRepository::CENTRAL_KEY,
            // Z30: Pool der gewaehlten Vorlage = globale Module ohne Platzierung in dieser Vorlage
            'poolModules' => $capabilities['planning']
                ? $this->curriculumTemplates->poolModules((int)($this->selectedTemplate()['id'] ?? 0))
                : [],
            'settings' => $capabilities['admin'] || $capabilities['planning'] ? $this->settingsService->current() : [],
            'lecturers' => $lecturers,
            'teachingRequests' => $teachingRequests,
            // Z53: Übersicht pro Dozentin/PFK mit BQ-Status (geplant/angefragt/bestätigt)
            'lecturerOverview' => $this->lecturerOverview->build($lecturers, $runs, $teachingRequests),
            'capabilities' => $capabilities,
            'canManageAdminAccess' => $canManageAdminAccess,
            'showMissingAdminGrant' => $showMissingAdminGrant,
            'showAdminAccessLink' => $canManageAdminAccess && $showMissingAdminGrant,
            'hasBqAccess' => $hasBqAccess,
            // Z29: aktiver Tab per ?tab=<name> steuerbar
            'activeTab' => $this->activeTab($capabilities, $hasRunAccess),
            // Z37: Default-Planungsjahr = aktuelles Jahr (serverseitig aus Datum)
            // Z41: explizites ?year=<jjjj> (validiert 2000-2200) wird als Planungsjahr
            // uebernommen, damit Reloads (z. B. nach „Vorschlag uebernehmen“) im
            // gewaehlten Jahr bleiben und die Jahrestabelle nicht zurueckspringt.
            'currentYear' => $this->requestedYear(),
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
