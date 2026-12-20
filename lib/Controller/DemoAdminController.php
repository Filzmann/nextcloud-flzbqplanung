<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Controller;

use OCA\FlzBqPlanning\AppInfo\Application;
use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IGroupManager;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;

/**
 * Zweck: Startet den BQ-Demo-Pack (DC-01) ausschließlich mit serverseitigem
 * Admin-Check und CSRF-Schutz (schreibende Route, CSRF-Ausnahme wird nicht gesetzt).
 * Deny by default: ohne bestätigtes confirmed === true wird HTTP 400 geliefert,
 * ohne Nextcloud-Admin-Recht HTTP 403 — jeweils ohne Mutation.
 */
final class DemoAdminController extends Controller {
    public function __construct(
        IRequest $request,
        private IUserSession $session,
        private IGroupManager $groups,
        private DemoContentPackInterface $demoPack,
        private LoggerInterface $logger,
        private ?IL10N $l10n = null,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string {
        return $this->l10n?->t($text) ?? $text;
    }

    public function install(mixed $confirmed = false): JSONResponse {
        if (!$this->isAdmin()) {
            return new JSONResponse(['error' => $this->t('Keine Berechtigung.')], Http::STATUS_FORBIDDEN);
        }
        if ($confirmed !== true) {
            return new JSONResponse(['error' => $this->t('Die Installation muss ausdrücklich bestätigt werden.')], Http::STATUS_BAD_REQUEST);
        }
        try {
            return new JSONResponse(['result' => $this->demoPack->install()]);
        } catch (\Throwable $error) {
            $this->logger->error('BQ-Demo-Pack konnte nicht installiert werden.', ['exception' => $error]);
            return new JSONResponse(['error' => $this->t('Demo-Daten konnten nicht installiert werden.')], Http::STATUS_INTERNAL_SERVER_ERROR);
        }
    }

    public function cleanup(mixed $confirmed = false): JSONResponse {
        if (!$this->isAdmin()) {
            return new JSONResponse(['error' => $this->t('Keine Berechtigung.')], Http::STATUS_FORBIDDEN);
        }
        if ($confirmed !== true) {
            return new JSONResponse(['error' => $this->t('Die Bereinigung muss ausdrücklich bestätigt werden.')], Http::STATUS_BAD_REQUEST);
        }
        try {
            return new JSONResponse(['result' => $this->demoPack->cleanup()]);
        } catch (\Throwable $error) {
            $this->logger->error('BQ-Demo-Pack konnte nicht bereinigt werden.', ['exception' => $error]);
            return new JSONResponse(['error' => $this->t('Demo-Daten konnten nicht entfernt werden.')], Http::STATUS_INTERNAL_SERVER_ERROR);
        }
    }

    private function isAdmin(): bool {
        $user = $this->session->getUser();
        return $user !== null && $this->groups->isAdmin($user->getUID());
    }
}
