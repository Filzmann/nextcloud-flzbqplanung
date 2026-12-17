<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Controller;

use DomainException;
use OCA\FlzBqPlanning\AppInfo\Application;
use OCA\FlzBqPlanning\Contract\RunStore;
use OCA\FlzBqPlanning\Exception\AccessDeniedException;
use OCA\FlzBqPlanning\Exception\ConflictException;
use OCA\FlzBqPlanning\Service\AuthorizationService;
use OCA\FlzBqPlanning\Service\CalendarProposalService;
use OCA\FlzBqPlanning\Service\PlanningSettingsService;
use OCA\FlzBqPlanning\Service\RunService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http;
use OCP\IRequest;
use OCP\IL10N;
use Psr\Log\LoggerInterface;
use Throwable;

final class ProposalController extends Controller {
    public function __construct(
        IRequest $request,
        private CalendarProposalService $proposals,
        private PlanningSettingsService $settings,
        private AuthorizationService $authorization,
        private LoggerInterface $logger,
        private RunService $runService,
        private RunStore $runStore,
        private ?IL10N $l10n = null
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }

    #[NoAdminRequired, NoCSRFRequired]
    public function suggest(int $year, int $month): JSONResponse {
        try {
            return new JSONResponse(['data' => $this->authorization->execute(AuthorizationService::PLANNING, function () use ($year, $month): array {
                $settings = $this->settings->current();
                return $this->proposals->suggest(
                $year,
                $month,
                $this->settings->rules(),
                $settings['bridgeDays'],
                );
            })]);
        } catch (AccessDeniedException $error) {
            return new JSONResponse(['error' => $this->t($error->getMessage())], Http::STATUS_FORBIDDEN);
        } catch (DomainException $error) {
            return new JSONResponse(['error' => $this->t($error->getMessage())], 422);
        } catch (Throwable $error) {
            $this->logger->error('Unexpected BQ proposal failure.', [
                'app' => Application::APP_ID,
                'exceptionClass' => $error::class,
            ]);
            return new JSONResponse(['error' => $this->t('Der BQ-Terminvorschlag konnte nicht erstellt werden.')], 500);
        }
    }

    /**
     * POST /api/proposals/{year}/{month}/accept — konfliktfreien Vorschlag
     * uebernehmen: legt einen BQ-Durchlauf mit dem vorgeschlagenen Startdatum an
     * (Kapazitaet aus den Settings, Curriculum-Snapshot wie beim manuellen
     * Anlegen). CSRF-geschuetzt (kein NoCSRFRequired), deny by default via
     * Planungs-Capability. Idempotent: Doppelklick legt keinen zweiten Run an,
     * Antwort enthaelt den (neuen oder vorhandenen) Run.
     */
    #[NoAdminRequired]
    public function accept(int $year, int $month): JSONResponse {
        try {
            $data = $this->authorization->execute(AuthorizationService::PLANNING, function () use ($year, $month): array {
                $settings = $this->settings->current();
                $rules = $this->settings->rules();
                $result = $this->proposals->suggest($year, $month, $rules, $settings['bridgeDays']);
                $proposal = $result['proposal'] ?? null;
                if ($proposal === null) {
                    throw new DomainException((string)($result['calendar']['message'] ?? 'Es ist kein automatischer Vorschlag verfügbar.'));
                }
                $accepted = $this->runService->acceptProposal(
                    $this->runStore,
                    $proposal,
                    (int)$settings['defaultCapacity'],
                    $rules,
                    $this->authorization->actorUid(),
                );
                return [
                    'run' => $accepted['run'],
                    'created' => $accepted['created'],
                    'proposal' => $proposal,
                ];
            });
            return new JSONResponse(['data' => $data], !empty($data['created']) ? Http::STATUS_CREATED : Http::STATUS_OK);
        } catch (AccessDeniedException $error) {
            return new JSONResponse(['error' => $this->t($error->getMessage())], Http::STATUS_FORBIDDEN);
        } catch (ConflictException $error) {
            // Monat bereits mit einem BQ-Durchlauf belegt -> 409 mit klarem fachlichem Fehler.
            return new JSONResponse(['error' => $this->t('Für diesen Monat existiert bereits ein BQ-Durchlauf.')], Http::STATUS_CONFLICT);
        } catch (DomainException $error) {
            return new JSONResponse(['error' => $this->t($error->getMessage())], 422);
        } catch (Throwable $error) {
            $this->logger->error('Unexpected BQ proposal accept failure.', [
                'app' => Application::APP_ID,
                'exceptionClass' => $error::class,
            ]);
            return new JSONResponse(['error' => $this->t('Der BQ-Terminvorschlag konnte nicht übernommen werden.')], 500);
        }
    }

    #[NoAdminRequired, NoCSRFRequired]
    public function suggestYear(int $year): JSONResponse {
        try {
            return new JSONResponse(['data' => $this->authorization->execute(AuthorizationService::PLANNING, function () use ($year): array {
                $settings = $this->settings->current();
                $months = $this->proposals->suggestYear(
                $year,
                $this->settings->rules(),
                $settings['bridgeDays'],
                );
                // UI-Markierung: Monate, fuer die bereits ein BQ-Durchlauf
                // existiert, duerfen keinen Uebernehmen-Button erhalten (409 serverseitig).
                $monthsWithRuns = $this->runService->monthsWithRuns($this->runStore);
                foreach ($months as $index => $month) {
                    $key = sprintf('%04d-%02d', $year, (int)$month['month']);
                    $months[$index]['runExists'] = isset($monthsWithRuns[$key]);
                }
                return $months;
            })]);
        } catch (AccessDeniedException $error) {
            return new JSONResponse(['error' => $this->t($error->getMessage())], Http::STATUS_FORBIDDEN);
        } catch (DomainException $error) {
            return new JSONResponse(['error' => $this->t($error->getMessage())], 422);
        } catch (Throwable $error) {
            $this->logger->error('Unexpected BQ annual proposal failure.', [
                'app' => Application::APP_ID,
                'exceptionClass' => $error::class,
            ]);
            return new JSONResponse(['error' => $this->t('Die BQ-Jahresvorschau konnte nicht erstellt werden.')], 500);
        }
    }
}
