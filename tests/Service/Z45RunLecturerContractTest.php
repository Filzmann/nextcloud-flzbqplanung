<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use DomainException;
use OCA\FlzBqPlanning\Domain\Scheduling\PlanningRules;
use OCA\FlzBqPlanning\Service\RunService;

TestRunner::test('Z45.2g: Run addModule speichert Dozent pro Run (PFK)', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService();
    $runId = $service->createRun($store, 'BQ 09/26', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'planner');
    $moduleId = $service->addModule($store, $runId, 'pflege-1', 'Pflege 1', 300, '2026-09-11', '08:00', '13:00', 0, 1, 'planner', [], 7, null);
    $module = $store->moduleRows[$moduleId];
    assertSame(7, $module['lecturerId']);
    assertSame(null, $module['lecturerExternal'] ?? null);
});

TestRunner::test('Z45.2h/Z46: Run updateModule ohne Dozent-Auswahl cleart lecturerId/lecturerExternal', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService();
    $runId = $service->createRun($store, 'BQ 09/26', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'planner');
    $moduleId = $service->addModule($store, $runId, 'pflege-1', 'Pflege 1', 300, '2026-09-11', '08:00', '13:00', 0, 1, 'planner', [], 7);
    $updated = $service->updateModule($store, $runId, $moduleId, 'Pflege 1', 300, '2026-09-11', '08:00', '13:00', 0, 2, 1, 'planner', [], '');
    assertSame(null, $updated['lecturerId'] ?? null);
    assertSame(null, $updated['lecturerExternal'] ?? null);
});

TestRunner::test('Z45.2i/Z46: Run addModule lehnt Freitext als Dozentin ab (> 128 Zeichen)', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService();
    $runId = $service->createRun($store, 'BQ 09/26', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'planner');
    assertThrows(static function () use ($service, $store, $runId): void {
        $service->addModule($store, $runId, 'hyg-1', 'Hygiene', 90, '2026-09-12', '08:00', '09:30', 0, 1, 'planner', [], str_repeat('x', 129));
    }, DomainException::class);
});

TestRunner::test('Z45.2j: assignTemplate kopiert Dozent-Felder in den Run-Snapshot', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService();
    $runId = $service->createRun($store, 'BQ 09/26', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'planner');
    $template = [
        'id' => 5,
        'version' => 3,
        'modules' => [
            ['moduleKey' => 'pflege-1', 'title' => 'Pflege 1', 'minutes' => 300, 'color' => '#4a90d9', 'dayIndex' => 1, 'startsAt' => '08:00', 'endsAt' => '13:00', 'moduleId' => 21, 'lecturerId' => 7, 'lecturerExternal' => null],
            ['moduleKey' => 'hyg-1', 'title' => 'Hygiene', 'minutes' => 90, 'color' => '', 'dayIndex' => null, 'startsAt' => null, 'endsAt' => null, 'moduleId' => 22, 'lecturerId' => null, 'lecturerExternal' => 'Dr. Extern'],
        ],
    ];
    $service->assignTemplate($store, $runId, $template, 1, 'planner');
    $snapshot = array_values($store->moduleRows);
    assertSame(2, count($snapshot));
    // Z46: Legacy lecturerId (interne PFK, ohne expliziten Modus) wird als lead-Marker uebernommen;
    // ohne Haupt-PFK am Run bleibt die Aufloesung null.
    assertSame('lead', $snapshot[0]['lecturerMode']);
    assertSame(null, $snapshot[0]['lecturerId'] ?? null);
    assertSame(null, $snapshot[0]['lecturerExternal'] ?? null);
    assertSame('external', $snapshot[1]['lecturerMode']);
    assertSame(null, $snapshot[1]['lecturerId'] ?? null);
    assertSame('Dr. Extern', $snapshot[1]['lecturerExternal']);
});
