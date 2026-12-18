<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use DomainException;
use OCA\FlzBqPlanning\Domain\Scheduling\PlanningRules;
use OCA\FlzBqPlanning\Service\RunService;

// MemoryRunStore liegt in tests/Service (wird vom Runner evtl. erst nach diesem File geladen)
require_once __DIR__ . '/Service/RunServiceTest.php';

// Z50: Run löschen (DELETE /api/runs/{id}) — zukünftiger/aktueller Run = totale
// Löschung (Run + Modul-Platzierungen), vergangener/historischer Run = Archiv
// (deleted_at, Anmeldungen/Module bleiben erhalten). Idempotent, 404 bei unbekannt.

TestRunner::test('Z50.1a: zukünftiger Run wird total gelöscht (Run + Module weg, aus runs() verschwunden)', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService();
    $runId = $service->createRun($store, '', '2027-09-03', '2027-09-14', 10, new PlanningRules(10, 5, [1, 3, 4]), 'hr-user');
    $store->addModule($runId, ['title' => 'M1', 'minutes' => 60], 1, 'hr-user');
    $result = $service->deleteRun($store, $runId, 'hr-user', '2026-12-18');
    assertSame('deleted', $result['mode'], 'Z50: Zukunft -> mode=deleted');
    assertTrue($result['changed'], 'Z50: changed=true beim ersten Löschen');
    assertSame(0, count($store->runs()), 'Z50: Run aus runs() entfernt');
    assertSame(0, count($store->modules($runId)), 'Z50: Modul-Platzierungen mit gelöscht');
});

TestRunner::test('Z50.1b: vergangener Run wird archiviert (deleted_at gesetzt, Module erhalten, aus runs() verschwunden)', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService();
    $runId = $service->createRun($store, '', '2026-09-11', '2026-09-22', 10, new PlanningRules(10, 5, [1, 3, 4]), 'hr-user');
    $store->addModule($runId, ['title' => 'M1', 'minutes' => 60], 1, 'hr-user');
    $result = $service->deleteRun($store, $runId, 'hr-user', '2026-12-18');
    assertSame('archived', $result['mode'], 'Z50: Vergangenheit -> mode=archived');
    assertTrue($result['changed']);
    assertSame(0, count($store->runs()), 'Z50: archiviertes Run nicht mehr in runs() (Jahrestabelle)');
    $archived = $store->runIncludingArchived($runId);
    assertTrue($archived !== null && !empty($archived['deletedAt']), 'Z50: deletedAt gesetzt (Archiv)');
    assertSame(1, count($store->modules($runId)), 'Z50: Anmeldungen/Module bleiben beim Archiv erhalten');
});

TestRunner::test('Z50.1c: unbekannter Run -> DomainException (Controller -> 404)', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService();
    assertThrows(static fn () => $service->deleteRun($store, 999, 'hr-user', '2026-12-18'), DomainException::class, 'Z50: 404/DomainException bei unbekanntem Run');
});

TestRunner::test('Z50.1d: idempotent — erneutes Löschen eines archivierten Runs liefert changed=false ohne Fehler', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService();
    $runId = $service->createRun($store, '', '2026-09-11', '2026-09-22', 10, new PlanningRules(10, 5, [1, 3, 4]), 'hr-user');
    $first = $service->deleteRun($store, $runId, 'hr-user', '2026-12-18');
    $second = $service->deleteRun($store, $runId, 'hr-user', '2026-12-18');
    assertSame('archived', $second['mode']);
    assertTrue($first['changed'] && !$second['changed'], 'Z50: zweites Löschen idempotent (changed=false)');
});

TestRunner::test('Z50.2: Vertrag — Route DELETE /api/runs/{id} + Controller delete() mit PLANNING + CSRF (kein NoCSRFRequired)', static function (): void {
    $routes = (string)file_get_contents(dirname(__DIR__) . '/appinfo/routes.php');
    assertTrue((bool)preg_match("/\['name' => 'run#delete', 'url' => '\/api\/runs\/\{id\}', 'verb' => 'DELETE'\]/", $routes), 'Z50: Route run#delete (DELETE /api/runs/{id}) fehlt');
    $controller = (string)file_get_contents(dirname(__DIR__) . '/lib/Controller/RunController.php');
    assertTrue((bool)preg_match('/public function delete\(int \$id\)/', $controller), 'Z50: RunController::delete(int $id) fehlt');
    assertTrue(str_contains($controller, 'AuthorizationService::PLANNING'), 'Z50: delete braucht PLANNING-Capability (deny by default)');
    // CSRF: Methode ohne NoCSRFRequired-Attribut
    assertTrue((bool)preg_match('/#\[NoAdminRequired\]\s*\n\s*public function delete\(/', $controller), 'Z50: delete ohne NoCSRFRequired (CSRF aktiv)');
    assertTrue((bool)preg_match('/STATUS_NOT_FOUND|404/', $controller), 'Z50: 404-Mapping für unbekannten Run im Controller fehlt');
    assertTrue(str_contains($controller, 'deleteRun'), 'Z50: Controller ruft RunService::deleteRun');
});

TestRunner::test('Z50.3: Migration legt deleted_at an flz_bq_runs an (Archiv-Flag)', static function (): void {
    $found = false;
    foreach (glob(dirname(__DIR__) . '/lib/Migration/Version0000*.php') ?: [] as $file) {
        $src = (string)file_get_contents($file);
        if (str_contains($src, "'flz_bq_runs'") && str_contains($src, "'deleted_at'")) {
            $found = true;
            break;
        }
    }
    assertTrue($found, 'Z50: keine Migration mit deleted_at an flz_bq_runs gefunden');
    $repo = (string)file_get_contents(dirname(__DIR__) . '/lib/Repository/RunRepository.php');
    assertTrue((bool)preg_match('/function deleteRun\(/', $repo), 'Z50: RunRepository::deleteRun fehlt');
    assertTrue((bool)preg_match('/function runIncludingArchived\(/', $repo), 'Z50: RunRepository::runIncludingArchived fehlt');
    assertTrue(str_contains($repo, 'deleted_at'), 'Z50: Repository filtert/schreibt deleted_at');
});

TestRunner::test('Z50.4: RunStore-Vertrag um deleteRun + runIncludingArchived erweitert', static function (): void {
    $contract = (string)file_get_contents(dirname(__DIR__) . '/lib/Contract/RunStore.php');
    assertTrue((bool)preg_match('/function deleteRun\(int \$runId, bool \$archive, string \$actorUid\): array/', $contract), 'Z50: RunStore::deleteRun fehlt im Vertrag');
    assertTrue((bool)preg_match('/function runIncludingArchived\(int \$runId\): \?array/', $contract), 'Z50: RunStore::runIncludingArchived fehlt im Vertrag');
    $service = (string)file_get_contents(dirname(__DIR__) . '/lib/Service/RunService.php');
    assertTrue((bool)preg_match('/function deleteRun\(/', $service), 'Z50: RunService::deleteRun fehlt');
    assertTrue(str_contains($service, 'archived') && str_contains($service, 'deleted'), 'Z50: Service unterscheidet archived/deleted');
});
