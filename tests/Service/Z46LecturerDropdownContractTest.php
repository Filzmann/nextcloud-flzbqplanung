<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use DomainException;
use OCA\FlzBqPlanning\Contract\CurriculumTemplateStore;
use OCA\FlzBqPlanning\Contract\TeachingStore;
use OCA\FlzBqPlanning\Domain\Scheduling\PlanningRules;
use OCA\FlzBqPlanning\Service\CurriculumTemplateService;
use OCA\FlzBqPlanning\Service\RunService;
use OCA\FlzBqPlanning\Service\TeachingService;

/**
 * Z46: In-Memory TeachingStore mit einer internen PFK (id 7) und zwei
 * externen Dozentinnen (id 42 aktiv, id 43 inaktiv).
 */
final class Z46StubTeachingStore implements TeachingStore {
    /** @var array<int,array<string,mixed>> */
    public array $rows = [
        7 => ['id' => 7, 'kind' => 'internal', 'active' => true, 'nextcloudUid' => 'pfk-a', 'displayName' => null],
        42 => ['id' => 42, 'kind' => 'external', 'active' => true, 'displayName' => 'Dr. Extern Aktiv'],
        43 => ['id' => 43, 'kind' => 'external', 'active' => false, 'displayName' => 'Dr. Extern Inaktiv'],
    ];
    /** @var list<array{0:int,1:int}> */
    public array $leadOnModulesCalls = [];

    public function createLecturer(array $lecturer): int { return 0; }
    public function lecturers(?string $kind = null): array {
        return array_values(array_filter($this->rows, static fn (array $row): bool => $kind === null || $row['kind'] === $kind));
    }
    public function lecturer(int $lecturerId): array {
        if (!isset($this->rows[$lecturerId])) {
            throw new DomainException('Die Dozentin wurde nicht gefunden.');
        }
        return $this->rows[$lecturerId];
    }
    public function updateLecturerStatus(int $lecturerId, bool $fromActive, bool $toActive, int $expectedVersion, string $actorUid): array { return []; }
    public function run(int $runId): array { return []; }
    public function module(int $moduleId): array { return []; }
    public function setLead(int $runId, int $lecturerId, int $expectedVersion, string $actorUid): array { return []; }
    public function setLeadOnModules(int $runId, int $lecturerId): int {
        $this->leadOnModulesCalls[] = [$runId, $lecturerId];
        return 0;
    }
    public function activeRequestForModule(int $moduleId): ?array { return null; }
    public function createRequest(array $request, int $expectedRunVersion, int $expectedModuleVersion, string $actorUid): int { return 0; }
    public function request(int $requestId): array { return []; }
    public function requests(): array { return []; }
    public function transitionRequest(int $requestId, string $from, string $to, int $expectedVersion, string $actorUid, string $assignmentAction): array { return []; }
    public function setRunAssignment(int $runId, int $lecturerId, string $status, ?string $comment, string $actorUid): array { return ['id' => 1, 'moduleId' => null, 'runId' => $runId, 'lecturerId' => $lecturerId, 'status' => $status, 'comment' => $comment, 'version' => 1]; }
    public function setModuleAssignment(int $moduleId, int $lecturerId, string $status, ?string $comment, string $actorUid): array { return ['id' => 1, 'moduleId' => $moduleId, 'moduleDate' => null, 'runId' => 1, 'lecturerId' => $lecturerId, 'status' => $status, 'comment' => $comment, 'version' => 1]; }
    public function updateLecturer(int $lecturerId, array $fields, int $expectedVersion, string $actorUid): array { return ['id' => $lecturerId, 'version' => $expectedVersion + 1] + $fields; }
}

/**
 * Z46: Capture-Store fuer die Vorlagen-Seite (Dozent-Argumente am Store).
 */
final class Z46TemplateCaptureStore implements CurriculumTemplateStore {
    /** @var array<string,mixed> */
    public array $value;
    /** @var list<array<string,mixed>> */
    public array $addCalls = [];
    /** @var list<array<string,mixed>> */
    public array $updateCalls = [];

    public function __construct() {
        $this->value = [
            'id' => 1,
            'key' => 'central',
            'title' => 'Zentrale Vorlage',
            'version' => 1,
            'dayTimes' => ['start' => '08:00', 'end' => '16:00'],
            'modules' => [
                ['id' => 11, 'moduleId' => 21, 'moduleKey' => 'pflege-1', 'title' => 'Pflege 1', 'minutes' => 300, 'color' => '#4a90d9', 'dayIndex' => 1, 'startsAt' => '08:00', 'endsAt' => '13:00'],
            ],
        ];
    }

    public function current(): ?array { return $this->value; }
    public function findByKey(string $key): ?array { return (string)$this->value['key'] === $key ? $this->value : null; }
    public function list(): array { return [ ['id' => 1, 'key' => 'central', 'title' => 'Zentrale Vorlage', 'version' => 1, 'moduleCount' => 1] ]; }
    public function save(string $title, array $modules, int $expectedVersion, string $actorUid): array { return $this->value; }
    public function addModule(string $moduleKey, string $title, int $minutes, string $color, ?int $dayIndex, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null, ?int $lecturerId = null, ?string $lecturerExternal = null, ?string $lecturerMode = null): array {
        $this->addCalls[] = compact('moduleKey', 'title', 'lecturerId', 'lecturerExternal', 'lecturerMode');
        return $this->value;
    }
    public function moveModule(int $moduleId, ?int $dayIndex, ?int $beforeModuleId, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null): array { return $this->value; }
    public function updateModule(int $moduleId, string $title, int $minutes, string $color, ?int $dayIndex, ?int $expectedVersion, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null, ?int $lecturerId = null, ?string $lecturerExternal = null, ?string $lecturerMode = null): array {
        $this->updateCalls[] = compact('moduleId', 'title', 'lecturerId', 'lecturerExternal', 'lecturerMode');
        return $this->value;
    }
    public function saveTitle(string $title, int $expectedVersion, string $actorUid, ?string $templateKey = null): array { return $this->value; }
    public function saveDayTimes(array $dayTimes, ?int $expectedVersion, string $actorUid, ?string $templateKey = null): array { return $this->value; }
    public function poolModules(int $templateId): array { return []; }
    public function deleteModule(int $moduleId, string $actorUid): bool { return true; }
    public function create(string $key, string $title, string $actorUid): array { return $this->value; }
    public function delete(string $key, string $actorUid): bool { return true; }
}

// ------------------------------------------------- CurriculumTemplateService (Marker)

TestRunner::test('Z46.3a: Vorlagen addModule mit "lead" speichert den Marker lecturer_mode=lead (keine konkrete Person)', static function (): void {
    $store = new Z46TemplateCaptureStore();
    $service = new CurriculumTemplateService(null, new Z46StubTeachingStore());
    $service->addModule($store, ['title' => 'Hygiene', 'minutes' => 90, 'color' => '', 'lecturerId' => 'lead'], 'planner');
    assertSame(1, count($store->addCalls));
    assertSame('lead', $store->addCalls[0]['lecturerMode']);
    assertSame(null, $store->addCalls[0]['lecturerId']);
    assertSame(null, $store->addCalls[0]['lecturerExternal']);
});

TestRunner::test('Z46.3b: Vorlagen addModule mit externer Dozentin speichert lecturer_mode=external + id', static function (): void {
    $store = new Z46TemplateCaptureStore();
    $service = new CurriculumTemplateService(null, new Z46StubTeachingStore());
    $service->addModule($store, ['title' => 'Hygiene', 'minutes' => 90, 'color' => '', 'lecturerId' => '42'], 'planner');
    assertSame('external', $store->addCalls[0]['lecturerMode']);
    assertSame(42, $store->addCalls[0]['lecturerId']);
    assertSame(null, $store->addCalls[0]['lecturerExternal']);
});

TestRunner::test('Z46.3c: Vorlagen lehnt interne PFK per id, inaktive/unbekannte id und Freitext ab', static function (): void {
    $store = new Z46TemplateCaptureStore();
    $service = new CurriculumTemplateService(null, new Z46StubTeachingStore());
    foreach (['7', '43', '999', 'Dr. Frei'] as $bad) {
        assertThrows(static function () use ($service, $store, $bad): void {
            $service->addModule($store, ['title' => 'Hygiene', 'minutes' => 90, 'color' => '', 'lecturerId' => $bad], 'planner');
        }, DomainException::class);
    }
    assertSame(0, count($store->addCalls));
});

TestRunner::test('Z46.3d: Vorlagen addModule mit leerer Auswahl speichert lecturer_mode=none', static function (): void {
    $store = new Z46TemplateCaptureStore();
    $service = new CurriculumTemplateService(null, new Z46StubTeachingStore());
    $service->addModule($store, ['title' => 'Hygiene', 'minutes' => 90, 'color' => '', 'lecturerId' => ''], 'planner');
    assertSame('none', $store->addCalls[0]['lecturerMode']);
    assertSame(null, $store->addCalls[0]['lecturerId']);
});

TestRunner::test('Z46.3e: Vorlagen updateModule mit "lead" speichert Marker', static function (): void {
    $store = new Z46TemplateCaptureStore();
    $service = new CurriculumTemplateService(null, new Z46StubTeachingStore());
    $service->updateModule($store, 11, ['title' => 'Pflege 1', 'minutes' => 300, 'color' => '#4a90d9', 'dayIndex' => 1, 'lecturerId' => 'lead'], 'planner');
    assertSame(1, count($store->updateCalls));
    assertSame('lead', $store->updateCalls[0]['lecturerMode']);
    assertSame(null, $store->updateCalls[0]['lecturerId']);
});

// ---------------------------------------------------------------- RunService

TestRunner::test('Z46.2a: Run addModule mit "lead" speichert Marker + loest auf die Haupt-PFK des Runs auf', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService(new Z46StubTeachingStore());
    $runId = $service->createRun($store, 'BQ 09/26', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'planner');
    $store->runRows[$runId]['leadLecturerId'] = 7;
    $moduleId = $service->addModule($store, $runId, 'pflege-1', 'Pflege 1', 300, '2026-09-11', '08:00', '13:00', 0, 1, 'planner', [], 'lead');
    $module = $store->moduleRows[$moduleId];
    assertSame('lead', $module['lecturerMode']);
    assertSame(7, $module['lecturerId']);
    assertSame(null, $module['lecturerExternal'] ?? null);
});

TestRunner::test('Z46.2b: Run addModule mit "lead" ohne Haupt-PFK wird abgelehnt', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService(new Z46StubTeachingStore());
    $runId = $service->createRun($store, 'BQ 09/26', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'planner');
    assertThrows(static function () use ($service, $store, $runId): void {
        $service->addModule($store, $runId, 'hyg-1', 'Hygiene', 90, '2026-09-12', '08:00', '09:30', 0, 1, 'planner', [], 'lead');
    }, DomainException::class);
});

TestRunner::test('Z46.2c: Run addModule mit externer Dozentin speichert lecturer_mode=external + id', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService(new Z46StubTeachingStore());
    $runId = $service->createRun($store, 'BQ 09/26', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'planner');
    $moduleId = $service->addModule($store, $runId, 'pflege-1', 'Pflege 1', 300, '2026-09-11', '08:00', '13:00', 0, 1, 'planner', [], '42');
    $module = $store->moduleRows[$moduleId];
    assertSame('external', $module['lecturerMode']);
    assertSame(42, $module['lecturerId']);
    assertSame(null, $module['lecturerExternal'] ?? null);
});

TestRunner::test('Z46.2d: Run lehnt interne id, inaktive/unbekannte id und Freitext ab', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService(new Z46StubTeachingStore());
    $runId = $service->createRun($store, 'BQ 09/26', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'planner');
    foreach (['7', '43', '999', 'Dr. Irgendwer'] as $bad) {
        assertThrows(static function () use ($service, $store, $runId, $bad): void {
            $service->addModule($store, $runId, 'pflege-1', 'Pflege 1', 300, '2026-09-11', '08:00', '13:00', 0, 1, 'planner', [], $bad);
        }, DomainException::class);
    }
});

TestRunner::test('Z46.2e: Run addModule mit leerer Auswahl speichert lecturer_mode=none', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService(new Z46StubTeachingStore());
    $runId = $service->createRun($store, 'BQ 09/26', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'planner');
    $moduleId = $service->addModule($store, $runId, 'pflege-1', 'Pflege 1', 300, '2026-09-11', '08:00', '13:00', 0, 1, 'planner', [], '');
    assertSame('none', $store->moduleRows[$moduleId]['lecturerMode']);
    assertSame(null, $store->moduleRows[$moduleId]['lecturerId'] ?? null);
});

TestRunner::test('Z46.2f: Run updateModule mit "lead" loest auf und frischt lecturer_external auf', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService(new Z46StubTeachingStore());
    $runId = $service->createRun($store, 'BQ 09/26', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'planner');
    $store->runRows[$runId]['leadLecturerId'] = 7;
    $moduleId = $service->addModule($store, $runId, 'pflege-1', 'Pflege 1', 300, '2026-09-11', '08:00', '13:00', 0, 1, 'planner', [], '42');
    $updated = $service->updateModule($store, $runId, $moduleId, 'Pflege 1', 300, '2026-09-11', '08:00', '13:00', 0, 2, 1, 'planner', [], 'lead');
    assertSame('lead', $updated['lecturerMode']);
    assertSame(7, $updated['lecturerId']);
    assertSame(null, $updated['lecturerExternal'] ?? null);
});

TestRunner::test('Z46.2g: Legacy-Aufruf ohne TeachingStore akzeptiert numerische id weiterhin', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService();
    $runId = $service->createRun($store, 'BQ 09/26', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'planner');
    $moduleId = $service->addModule($store, $runId, 'pflege-1', 'Pflege 1', 300, '2026-09-11', '08:00', '13:00', 0, 1, 'planner', [], 7);
    assertSame(7, $store->moduleRows[$moduleId]['lecturerId']);
});

// ------------------------------------------- assignTemplate: Snapshot-Aufloesung

TestRunner::test('Z46.4a: Snapshot uebernimmt lead-Marker und loest ihn auf die Run-Haupt-PFK auf', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService(new Z46StubTeachingStore());
    $runId = $service->createRun($store, 'BQ 09/26', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'planner');
    $store->runRows[$runId]['leadLecturerId'] = 7;
    $template = [
        'id' => 5,
        'version' => 3,
        'modules' => [
            ['moduleKey' => 'pflege-1', 'title' => 'Pflege 1', 'minutes' => 300, 'color' => '#4a90d9', 'dayIndex' => 1, 'startsAt' => '08:00', 'endsAt' => '13:00', 'moduleId' => 21, 'lecturerMode' => 'lead', 'lecturerId' => null, 'lecturerExternal' => null],
            ['moduleKey' => 'hyg-1', 'title' => 'Hygiene', 'minutes' => 90, 'color' => '', 'dayIndex' => null, 'startsAt' => null, 'endsAt' => null, 'moduleId' => 22, 'lecturerMode' => 'external', 'lecturerId' => 42, 'lecturerExternal' => null],
        ],
    ];
    $service->assignTemplate($store, $runId, $template, 1, 'planner');
    $snapshot = array_values($store->moduleRows);
    assertSame(2, count($snapshot));
    assertSame('lead', $snapshot[0]['lecturerMode']);
    assertSame(7, $snapshot[0]['lecturerId']);
    assertSame('external', $snapshot[1]['lecturerMode']);
    assertSame(42, $snapshot[1]['lecturerId']);
});

TestRunner::test('Z46.4b: Snapshot mit lead-Marker ohne Run-Haupt-PFK behaelt Marker mit lecturerId null', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService(new Z46StubTeachingStore());
    $runId = $service->createRun($store, 'BQ 09/26', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'planner');
    $template = [
        'id' => 5,
        'version' => 3,
        'modules' => [
            ['moduleKey' => 'pflege-1', 'title' => 'Pflege 1', 'minutes' => 300, 'color' => '', 'dayIndex' => 1, 'startsAt' => '08:00', 'endsAt' => '13:00', 'moduleId' => 21, 'lecturerMode' => 'lead', 'lecturerId' => null],
        ],
    ];
    $service->assignTemplate($store, $runId, $template, 1, 'planner');
    $snapshot = array_values($store->moduleRows);
    assertSame('lead', $snapshot[0]['lecturerMode']);
    assertSame(null, $snapshot[0]['lecturerId'] ?? null);
});

// ------------------------------------------- setLead loest lead-Marker im Run auf

TestRunner::test('Z46.5a: TeachingService::setLead schreibt die neue Haupt-PFK in alle Run-Module mit lead-Marker', static function (): void {
    $store = new MemoryTeachingStore();
    $store->lecturerRows = [
        7 => ['id' => 7, 'kind' => 'internal', 'active' => true, 'version' => 1, 'nextcloudUid' => 'pfk-a'],
        8 => ['id' => 8, 'kind' => 'internal', 'active' => true, 'version' => 1, 'nextcloudUid' => 'pfk-b'],
    ];
    $store->moduleRows = [
        4 => ['id' => 4, 'runId' => 1, 'version' => 1, 'lecturerMode' => 'lead', 'lecturerId' => null],
        5 => ['id' => 5, 'runId' => 1, 'version' => 1, 'lecturerMode' => 'external', 'lecturerId' => 42],
    ];
    $service = new TeachingService();
    $service->setLead($store, 1, 8, 1, 'admin');
    assertSame(8, $store->runRows[1]['leadLecturerId']);
    assertSame(8, $store->moduleRows[4]['lecturerId']);
    assertSame('lead', $store->moduleRows[4]['lecturerMode']);
    assertSame(42, $store->moduleRows[5]['lecturerId']);
});
