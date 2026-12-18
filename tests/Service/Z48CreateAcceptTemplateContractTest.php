<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use DomainException;
use OCA\FlzBqPlanning\Domain\Scheduling\PlanningRules;
use OCA\FlzBqPlanning\Service\RunService;
use OCA\FlzBqPlanning\Service\TemplateChoiceResolver;

// Z48: Vorlagen-Wahl beim ERSTELLEN eines Durchlaufs (Anlageformular + Vorschlag
// uebernehmen/accept) — Snapshot sofort beim Anlegen (Z43-Logik), "leer" ohne Module.

$templateFixture = static function (): array {
    return [
        'id' => 5,
        'key' => 'central',
        'title' => 'Zentrale Vorlage',
        'version' => 3,
        'modules' => [
            ['moduleId' => 11, 'moduleKey' => 'm1', 'title' => 'Modul 1', 'minutes' => 60, 'color' => '#aabbcc', 'dayIndex' => 1, 'startsAt' => '08:00', 'endsAt' => '09:00', 'lecturerMode' => 'none', 'lecturerId' => null, 'lecturerExternal' => null],
            ['moduleId' => 12, 'moduleKey' => 'm2', 'title' => 'Modul 2', 'minutes' => 90, 'color' => '', 'dayIndex' => null, 'startsAt' => null, 'endsAt' => null, 'lecturerMode' => 'lead', 'lecturerId' => null, 'lecturerExternal' => null],
        ],
    ];
};

TestRunner::test('Z48.1a: createRun mit Vorlage zieht sofort den Snapshot (Z43-assignTemplate-Logik)', static function () use ($templateFixture): void {
    $store = new MemoryRunStore();
    $service = new RunService();
    $runId = $service->createRun($store, '', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'hr-user', $templateFixture(), false);
    $run = $store->run($runId);
    assertSame(1, (int)$run['templateAssigned'], 'Z48: templateAssigned=1 direkt beim Anlegen');
    assertSame(5, (int)($run['templateId'] ?? 0), 'Z48: templateId gesetzt');
    $modules = $store->modules($runId);
    assertSame(2, count($modules), 'Z48: Snapshot-Module direkt nach create vorhanden');
    assertSame('Modul 1', (string)$modules[0]['title']);
    assertSame(1, (int)$modules[0]['dayIndex'], 'Z48: Platzierung (dayIndex) im Snapshot uebernommen');
    assertSame('08:00', (string)$modules[0]['startsAt']);
});

TestRunner::test('Z48.1b: createRun mit "Leere Vorlage" (templateEmpty) — assigned=1 ohne Module', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService();
    $runId = $service->createRun($store, '', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'hr-user', null, true);
    $run = $store->run($runId);
    assertSame(1, (int)$run['templateAssigned'], 'Z48: leer -> templateAssigned=1');
    assertTrue(!isset($run['templateId']) || (int)$run['templateId'] === 0, 'Z48: leer -> templateId null/0');
    assertSame(0, count($store->modules($runId)), 'Z48: leer -> keine Snapshot-Module');
});

TestRunner::test('Z48.1c: createRun ohne Vorlagen-Angabe bleibt Legacy (assigned=0, Z43-Fallback)', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService();
    $runId = $service->createRun($store, '', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'hr-user');
    assertSame(0, (int)$store->run($runId)['templateAssigned'], 'Z48: Service-Default ohne template bleibt unassigned (Z43-Fallback)');
});

TestRunner::test('Z48.2a: acceptProposal mit Vorlage — Run wird inkl. Snapshot angelegt', static function () use ($templateFixture): void {
    $store = new MemoryRunStore();
    $service = new RunService();
    $result = $service->acceptProposal(
        $store,
        ['startsOn' => '2026-09-11', 'endsOn' => '2026-09-18'],
        10,
        new PlanningRules(),
        'hr-user',
        $templateFixture(),
        false,
    );
    assertTrue($result['created']);
    $run = $result['run'];
    assertSame(1, (int)$run['templateAssigned'], 'Z48: accept mit Vorlage -> assigned=1');
    assertSame(2, count($store->modules((int)$run['id'])), 'Z48: accept zieht Snapshot sofort');
});

TestRunner::test('Z48.2b: acceptProposal "leer" — Run ohne Module, assigned=1', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService();
    $result = $service->acceptProposal($store, ['startsOn' => '2026-09-11', 'endsOn' => '2026-09-18'], 10, new PlanningRules(), 'hr-user', null, true);
    assertTrue($result['created']);
    assertSame(1, (int)$result['run']['templateAssigned']);
    assertSame(0, count($store->modules((int)$result['run']['id'])));
});

TestRunner::test('Z48.3a: TemplateChoiceResolver — null/leer -> leer, key -> Vorlage, ungueltig -> DomainException', static function () use ($templateFixture): void {
    $store = new MemoryCurriculumTemplateStore();
    $store->value = $templateFixture();
    [$tpl, $empty] = TemplateChoiceResolver::resolve($store, null);
    assertTrue(!$empty && $tpl === null, 'Z48: null (nicht mitgeschickt) = Legacy, keine Zuweisung (Z43-Fallback)');
    [$tpl, $empty] = TemplateChoiceResolver::resolve($store, '');
    assertTrue($empty && $tpl === null, 'Z48: leerer String = leer');
    [$tpl, $empty] = TemplateChoiceResolver::resolve($store, 'central');
    assertTrue(!$empty && $tpl !== null && (string)$tpl['key'] === 'central', 'Z48: gueltiger key loest Vorlage auf');
    assertThrows(static fn () => TemplateChoiceResolver::resolve($store, 'gibts-nicht'), DomainException::class, 'Z48: ungueltiger key -> DomainException (Controller -> 4xx)');
});

TestRunner::test('Z48.3b: Controller verdrahten templateKey (create + accept) ueber TemplateChoiceResolver', static function (): void {
    $runController = (string)file_get_contents(dirname(__DIR__, 2) . '/lib/Controller/RunController.php');
    assertTrue((bool)preg_match('/function create\([^)]*\?string \$templateKey = null/s', $runController), 'Z48: RunController::create akzeptiert optionalen templateKey');
    assertTrue(str_contains($runController, 'TemplateChoiceResolver::resolve'), 'Z48: RunController::create nutzt TemplateChoiceResolver');
    $proposalController = (string)file_get_contents(dirname(__DIR__, 2) . '/lib/Controller/ProposalController.php');
    assertTrue((bool)preg_match('/function accept\(int \$year, int \$month, \?string \$templateKey = null\)/', $proposalController), 'Z48: ProposalController::accept akzeptiert optionalen templateKey');
    assertTrue(str_contains($proposalController, 'TemplateChoiceResolver::resolve'), 'Z48: ProposalController::accept nutzt TemplateChoiceResolver');
});
