<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use DomainException;
use OCA\FlzBqPlanning\Service\TeachingService;

// Z67: Run-Level-Zuordnungen („gesamter Durchlauf“) nur für interne PFKs —
// externe Dozentinnen bekommen nur Modul-Level-Zuordnungen (Z59).
// (1) Template rendert data-assignment-runlevel nur für kind=internal,
// (2) TeachingService::setRunAssignment lehnt externe Dozentinnen ab (DomainException -> 422),
//     interne PFK darf run-level (planned).

TestRunner::test('Z67.1 Template: Run-Level-Zeile (data-assignment-runlevel) wird nur für interne PFKs gerendert', static function (): void {
    $template = (string)file_get_contents(__DIR__ . '/../templates/index.php');
    assertTrue(
        (bool)preg_match("/\\\$asgRun !== null && \\(\\\$lecturer\\['kind'\\] \\?\\? ''\\) === 'internal'/", $template),
        'Z67: Run-Level-Zeile muss an kind=internal gekoppelt sein (externe Dozentinnen: nur Modul-Zeilen)'
    );
});

TestRunner::test('Z67.2 Service: setRunAssignment lehnt externe Dozentin ab (422/DomainException), interne PFK planned ok', static function (): void {
    $store = new Z54MemoryTeachingStore();
    $store->lecturerRows = [
        1 => ['id' => 1, 'kind' => 'internal', 'active' => true, 'version' => 1],
        2 => ['id' => 2, 'kind' => 'external', 'active' => true, 'version' => 1],
    ];
    $store->runRows = [1 => ['id' => 1, 'status' => 'draft', 'version' => 1, 'leadLecturerId' => null]];
    $service = new TeachingService();

    assertThrows(static fn () => $service->setRunAssignment($store, 1, 2, 'planned', null, 'teacher-admin'), DomainException::class, 'Z67: externe Dozentin darf kein Run-Level (geplant) setzen');
    assertThrows(static fn () => $service->setRunAssignment($store, 1, 2, 'requested', null, 'teacher-admin'), DomainException::class, 'Z67: externe Dozentin darf kein Run-Level (angefragt) setzen');
    assertTrue(!in_array(true, array_map(static fn ($r) => ($r['moduleId'] ?? null) === null, $store->requestRows), true), 'Z67: kein Run-Level-Request für externe Dozentin persistiert');

    $planned = $service->setRunAssignment($store, 1, 1, 'planned', 'interne Planung', 'teacher-admin');
    assertSame('planned', $planned['status'], 'Z67: interne PFK darf Run-Level planned setzen');
    assertSame(null, $planned['moduleId'], 'Z67: Run-Level hat moduleId = null');
});
