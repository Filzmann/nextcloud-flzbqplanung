<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Controller;

use DomainException;
use OCA\FlzBqPlanning\AppInfo\Application;
use OCA\FlzBqPlanning\Exception\AccessDeniedException;
use OCA\FlzBqPlanning\Exception\ConflictException;
use OCA\FlzBqPlanning\Repository\CurriculumTemplateRepository;
use OCA\FlzBqPlanning\Service\AuthorizationService;
use OCA\FlzBqPlanning\Service\CurriculumTemplateService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IL10N;
use Psr\Log\LoggerInterface;
use Throwable;

final class CurriculumTemplateController extends Controller {
    public function __construct(
        IRequest $request,
        private CurriculumTemplateRepository $templates,
        private CurriculumTemplateService $service,
        private AuthorizationService $authorization,
        private LoggerInterface $logger,
        private ?IL10N $l10n = null
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    /**
     * Z30: Ziel-Vorlage aus dem Request (?template=<key> bzw. Body-Feld),
     * Default zentrale Vorlage.
     */
    private function templateKeyFromRequest(): ?string {
        $key = $this->request->getParam('template', null);
        if (is_string($key) && trim($key) !== '') {
            return trim($key);
        }
        return null;
    }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }

    #[NoAdminRequired, NoCSRFRequired]
    public function current(): JSONResponse {
        return $this->respond(fn (): ?array => $this->templates->current());
    }

    /**
     * @param list<array<string,mixed>>|null $modules
     *
     * Fehlende Parameter duerfen nicht zu NCs leerer 400-Antwort fuehren
     * (clientseitiges response.json() wuerde sonst eine V8-SyntaxError werfen):
     * unvollstaendige Anfragen werden hier als sauberes JSON mit 400 beantwortet.
     */
    #[NoAdminRequired]
    public function save(?string $title = null, ?array $modules = null, ?int $expectedVersion = null): JSONResponse {
        if ($title !== null && $modules === null && $expectedVersion !== null) {
            // Titel-only-Update (Titelfeld oben im Vorlagen-Tab): Module bleiben unveraendert.
            return $this->respond(fn (): array => $this->service->rename(
                $this->templates,
                $title,
                $expectedVersion,
                $this->authorization->actorUid(),
                $this->templateKeyFromRequest(),
            ));
        }
        if ($title === null || $modules === null || $expectedVersion === null) {
            // Literal 400: Der Test-Stub von OCP\AppFramework\Http kennt STATUS_BAD_REQUEST nicht.
            return new JSONResponse(
                ['error' => $this->t('Die Anfrage ist unvollständig: Titel, Module und erwartete Version fehlen.')],
                400,
            );
        }
        return $this->respond(fn (): array => $this->service->save(
            $this->templates,
            $title,
            $modules,
            $expectedVersion,
            $this->authorization->actorUid(),
        ));
    }

    /**
     * POST /api/curriculum-template/modules — Modul im Vorlagen-Planer anlegen
     * (Titel, Minuten, Farbe, optionaler Kurstag dayIndex 1..workdayCount).
     * CSRF-geschützt, planning.
     *
     * @param array<string,mixed>|null $module
     */
    #[NoAdminRequired]
    public function addModule(?array $module = null): JSONResponse {
        if ($module === null) {
            return new JSONResponse(
                ['error' => $this->t('Die Anfrage ist unvollständig: Moduldaten fehlen.')],
                400,
            );
        }
        return $this->respond(fn (): array => $this->service->addModule(
            $this->templates,
            $module,
            $this->authorization->actorUid(),
            $this->templateKeyFromRequest(),
        ));
    }

    /**
     * POST /api/curriculum-template/modules/{moduleId}/move — Modul im
     * Vorlagen-Planer verschieben (Kurstag dayIndex 1..workdayCount + Position
     * + Startzeit in der Tages-Spalte). CSRF-geschützt, planning.
     */
    #[NoAdminRequired]
    public function moveModule(int $moduleId, ?int $dayIndex = null, ?int $beforeModuleId = null, ?string $startsAt = null): JSONResponse {
        return $this->respond(fn (): array => $this->service->moveModule(
            $this->templates,
            $moduleId,
            $dayIndex ?? $this->request->getParam('weekday'),
            $beforeModuleId,
            $this->authorization->actorUid(),
            $startsAt,
            $this->templateKeyFromRequest(),
        ));
    }

    /**
     * PUT /api/curriculum-template/modules/{moduleId} — Modultitel/-dauer/-farbe
     * aktualisieren. CSRF-geschützt, planning.
     *
     * @param array<string,mixed>|null $module
     */
    #[NoAdminRequired]
    public function updateModule(int $moduleId, ?array $module = null, ?int $expectedVersion = null): JSONResponse {
        if ($module === null) {
            return new JSONResponse(
                ['error' => $this->t('Die Anfrage ist unvollständig: Moduldaten fehlen.')],
                400,
            );
        }
        if ($expectedVersion !== null) {
            $module['expectedVersion'] = $expectedVersion;
        }
        return $this->respond(fn (): array => $this->service->updateModule(
            $this->templates,
            $moduleId,
            $module,
            $this->authorization->actorUid(),
            $this->templateKeyFromRequest(),
        ));
    }

    /**
     * PUT /api/curriculum-template/day-times — zentrale Tages-Uhrzeiten der
     * Vorlage speichern (ein Paar start/end gilt fuer alle BQ-Tage Mo-Sa).
     * CSRF-geschützt, planning, deny by default.
     *
     * @param array{start?:string,end?:string}|null $dayTimes
     */
    #[NoAdminRequired]
    public function saveDayTimes(?array $dayTimes = null, ?int $expectedVersion = null): JSONResponse {
        if ($dayTimes === null) {
            return new JSONResponse(
                ['error' => $this->t('Die Anfrage ist unvollständig: Tageszeiten fehlen.')],
                400,
            );
        }
        return $this->respond(fn (): array => $this->service->saveDayTimes(
            $this->templates,
            $dayTimes,
            $expectedVersion,
            $this->authorization->actorUid(),
            $this->templateKeyFromRequest(),
        ));
    }

    /**
     * Z28: POST /api/curriculum-template/create — neue leere Curriculum-Vorlage
     * anlegen (Titel optional, Default "Neue Vorlage", Kollision wird
     * hochgezaehlt). Liefert die neue Vorlage inkl. eindeutigem key; der Client
     * navigiert auf ?template=<key>. CSRF-geschützt, planning.
     */
    #[NoAdminRequired]
    public function create(?string $title = null): JSONResponse {
        return $this->respond(fn (): array => $this->service->createTemplate(
            $this->templates,
            $title ?? '',
            $this->authorization->actorUid(),
        ));
    }

    /**
     * Z28: DELETE /api/curriculum-template/{key} — Curriculum-Vorlage loeschen.
     * Die zentrale Default-Vorlage ("central") ist nicht loeschbar (422).
     * Unbekannter key -> 404. Bereits angelegte Durchlaeufe behalten ihren
     * Snapshot. CSRF-geschützt, planning.
     */
    #[NoAdminRequired]
    public function delete(string $key): JSONResponse {
        if ($this->templates->findByKey($key) === null) {
            return new JSONResponse(['error' => $this->t('Die Curriculum-Vorlage wurde nicht gefunden.')], 404);
        }
        return $this->respond(fn (): array => $this->service->deleteTemplate(
            $this->templates,
            $key,
            $this->authorization->actorUid(),
        ));
    }

    /**
     * Z30: GET /api/curriculum-template/pool?template=<key> — Pool der
     * Vorlage: alle globalen Module, die in dieser Vorlage noch nicht
     * platziert sind. CSRF nicht noetig (GET, read-only), planning.
     */
    #[NoAdminRequired, NoCSRFRequired]
    public function pool(): JSONResponse {
        return $this->respond(fn (): array => ['pool' => $this->service->poolModules(
            $this->templates,
            $this->templateKeyFromRequest(),
            $this->authorization->actorUid(),
        )]);
    }

    /**
     * Z30: DELETE /api/curriculum-template/modules/{moduleId}?template=<key> —
     * globales Modul loeschen (inkl. aller Platzierungen in allen Vorlagen).
     * CSRF-geschützt, planning.
     */
    #[NoAdminRequired]
    public function deleteModule(int $moduleId): JSONResponse {
        return $this->respond(fn (): array => $this->service->deleteModule(
            $this->templates,
            $moduleId,
            $this->authorization->actorUid(),
        ));
    }

    private function respond(callable $callback): JSONResponse {
        try {
            return new JSONResponse([
                'data' => $this->authorization->execute(AuthorizationService::PLANNING, $callback),
            ]);
        } catch (AccessDeniedException $error) {
            return new JSONResponse(['error' => $this->t($error->getMessage())], Http::STATUS_FORBIDDEN);
        } catch (ConflictException $error) {
            return new JSONResponse(['error' => $this->t('Die Curriculum-Vorlage wurde zwischenzeitlich geändert — bitte neu laden.'), 'code' => 'version_conflict'], Http::STATUS_CONFLICT);
        } catch (DomainException $error) {
            return new JSONResponse(['error' => $this->t($error->getMessage())], 422);
        } catch (Throwable $error) {
            $this->logger->error('Unexpected BQ curriculum-template failure.', [
                'app' => Application::APP_ID,
                'exceptionClass' => $error::class,
                'exception' => $error,
            ]);
            return new JSONResponse(['error' => $this->t('Die Curriculum-Vorlage konnte nicht verarbeitet werden.')], 500);
        }
    }
}
