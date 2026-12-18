<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Controller;

use DomainException;
use OCA\FlzBqPlanning\AppInfo\Application;
use OCA\FlzBqPlanning\Exception\AccessDeniedException;
use OCA\FlzBqPlanning\Repository\CurriculumTemplateRepository;
use OCA\FlzBqPlanning\Repository\RunRepository;
use OCA\FlzBqPlanning\Service\PlanningSettingsService;
use OCA\FlzBqPlanning\Service\RunService;
use OCA\FlzBqPlanning\Service\AuthorizationService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http;
use OCP\IRequest;
use OCP\IL10N;
use Psr\Log\LoggerInterface;
use Throwable;

final class RunController extends Controller {
    public function __construct(
        IRequest $request,
        private RunRepository $runs,
        private RunService $service,
        private PlanningSettingsService $settingsService,
        private AuthorizationService $authorization,
        private LoggerInterface $logger,
        private ?IL10N $l10n = null,
        private ?CurriculumTemplateRepository $curriculumTemplates = null,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    /** Tageszeiten der zentralen Curriculum-Vorlage (Default-Uhrzeiten beim Terminieren). @return array<int,array{start:string,end:string}> */
    private function dayTimes(): array {
        $current = $this->curriculumTemplates?->current();
        $times = is_array($current['dayTimes'] ?? null) ? $current['dayTimes'] : [];
        return $times;
    }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }

    #[NoAdminRequired, NoCSRFRequired]
    public function list(): JSONResponse {
        return $this->respond(null, function (): array {
            $this->authorization->requireRunAccess();
            return array_map(function (array $run): array {
                $run['modules'] = $this->runs->modules((int)$run['id']);
                return $run;
            }, $this->runs->runs());
        });
    }

    #[NoAdminRequired]
    public function create(string $label = '', string $startsOn = '', string $endsOn = '', int $capacity = 0): JSONResponse {
        return $this->respond(AuthorizationService::PLANNING, fn (): array => [
            'id' => $this->service->createRun(
                $this->runs,
                $label,
                $startsOn,
                $endsOn,
                $capacity,
                $this->settingsService->rules(),
                $this->actorUid(),
            ),
        ]);
    }

    #[NoAdminRequired]
    public function update(
        int $id,
        string $label,
        string $startsOn,
        string $endsOn,
        int $capacity,
        int $version,
    ): JSONResponse {
        return $this->respond(AuthorizationService::PLANNING, fn (): array => $this->service->updateRun(
            $this->runs,
            $id,
            $label,
            $startsOn,
            $endsOn,
            $capacity,
            $version,
            $this->settingsService->rules(),
            $this->actorUid(),
        ));
    }

    #[NoAdminRequired]
    public function addModule(
        int $id,
        string $moduleKey,
        string $title,
        int $minutes,
        string $date,
        string $startsAt,
        string $endsAt,
        int $additionalCapacity,
        int $version,
    ): JSONResponse {
        return $this->respond(AuthorizationService::PLANNING, fn (): array => [
            'id' => $this->service->addModule(
                $this->runs,
                $id,
                $moduleKey,
                $title,
                $minutes,
                $date,
                $startsAt,
                $endsAt,
                $additionalCapacity,
                $version,
                $this->actorUid(),
                $this->dayTimes(),
            ),
        ]);
    }

    #[NoAdminRequired]
    public function updateModule(
        int $id,
        int $moduleId,
        string $title,
        int $minutes,
        string $date,
        string $startsAt,
        string $endsAt,
        int $additionalCapacity,
        int $runVersion,
        int $moduleVersion,
    ): JSONResponse {
        return $this->respond(AuthorizationService::PLANNING, fn (): array => $this->service->updateModule(
            $this->runs,
            $id,
            $moduleId,
            $title,
            $minutes,
            $date,
            $startsAt,
            $endsAt,
            $additionalCapacity,
            $runVersion,
            $moduleVersion,
            $this->actorUid(),
            $this->dayTimes(),
        ));
    }

    #[NoAdminRequired]
    public function moveModule(int $id, int $moduleId, string $direction, int $version): JSONResponse {
        return $this->respond(AuthorizationService::PLANNING, fn (): array => $this->service->moveModule(
            $this->runs,
            $id,
            $moduleId,
            $direction,
            $version,
            $this->actorUid(),
        ));
    }

    /**
     * Z36.2: Platzierung eines Run-Moduls im Curriculum-Editor (dayIndex + startsAt).
     * dayIndex leer/fehlend mit dayIndexProvided=false = unveraendert; leer mit
     * dayIndexProvided=true = Pool (null); sonst 1..workdayCount.
     */
    #[NoAdminRequired]
    public function placeModule(
        int $id,
        int $moduleId,
        string $dayIndex = '',
        string $startsAt = '',
        int $runVersion = 0,
        int $moduleVersion = 0,
    ): JSONResponse {
        return $this->respond(AuthorizationService::PLANNING, function () use ($id, $moduleId, $dayIndex, $startsAt, $runVersion, $moduleVersion): array {
            $raw = trim($dayIndex);
            $parsed = null;
            if ($raw !== '') {
                if (!preg_match('/^\\d+$/', $raw)) {
                    throw new DomainException($this->t('Der Kurstag muss eine Zahl sein.'));
                }
                $parsed = (int)$raw;
            }
            return $this->service->placeModule(
                $this->runs,
                $id,
                $moduleId,
                $parsed,
                $startsAt,
                $runVersion,
                $moduleVersion,
                $this->actorUid(),
            );
        });
    }

    #[NoAdminRequired]
    public function publish(int $id, int $version): JSONResponse {
        return $this->respond(AuthorizationService::PUBLISHING, fn (): array => $this->service->publish(
            $this->runs,
            $id,
            $version,
            $this->actorUid(),
        ));
    }

    #[NoAdminRequired, NoCSRFRequired]
    public function settings(): JSONResponse {
        return $this->respond(AuthorizationService::ADMIN, fn (): array => $this->settingsService->current());
    }

    /** @param list<int> $reflectionMonthOffsets */
    #[NoAdminRequired]
    public function updateSettings(
        int $workdayCount,
        int $startWeekday,
        int $defaultCapacity,
        array $reflectionMonthOffsets,
        array $bridgeDays = [],
    ): JSONResponse {
        return $this->respond(AuthorizationService::ADMIN, fn (): array => $this->settingsService->update(
            $workdayCount,
            $startWeekday,
            $defaultCapacity,
            $reflectionMonthOffsets,
            $bridgeDays,
        ));
    }

    private function actorUid(): string {
        return $this->authorization->actorUid();
    }

    private function respond(?string $capability, callable $callback): JSONResponse {
        try {
            return new JSONResponse(['data' => $this->authorization->execute($capability, $callback)]);
        } catch (AccessDeniedException $error) {
            return new JSONResponse(['error' => $this->t($error->getMessage())], Http::STATUS_FORBIDDEN);
        } catch (DomainException $error) {
            return new JSONResponse(['error' => $this->t($error->getMessage())], 422);
        } catch (Throwable $error) {
            $this->logger->error('Unexpected BQ planning failure.', [
                'app' => Application::APP_ID,
                'exceptionClass' => $error::class,
            ]);
            return new JSONResponse(['error' => $this->t('Die BQ-Planung konnte nicht verarbeitet werden.')], 500);
        }
    }
}
