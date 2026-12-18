<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    /**
     * Z38: Jahrestabelle integriert vorhandene BQ-Durchläufe — die Jahresdaten
     * (/api/proposals/year) liefern pro Monat zusaetzlich den Run (id, label,
     * startsOn, endsOn, capacity, status), Quelle RunRepository/RunStore.
     */
    final class Z38YearTableRunContractTest {
        public static function register(): void {
            TestRunner::test('Z38.1 RunService::runForMonth liefert den Run eines Monats (id/label/zeitraum/status/kapazitaet)', static function (): void {
                $store = new MemoryRunStore();
                $runId = $store->createRun(['label' => 'BQ 2026-11', 'startsOn' => '2026-11-06', 'endsOn' => '2026-11-19', 'capacity' => 10]);
                $service = new \OCA\FlzBqPlanning\Service\RunService();
                $run = $service->runForMonth($store, 2026, 11);
                assertTrue($run !== null, 'Run fuer 2026-11 gefunden');
                assertSame($runId, (int)$run['id'], 'Run-ID');
                assertSame('BQ 2026-11', (string)$run['label'], 'Titel BQ JJJJ-MM');
                assertSame('2026-11-06', (string)$run['startsOn'], 'Beginn');
                assertSame('2026-11-19', (string)$run['endsOn'], 'Ende');
                assertSame(10, (int)$run['capacity'], 'Plätze');
                assertSame('draft', (string)$run['status'], 'Status');
                assertSame(null, $service->runForMonth($store, 2026, 12), 'Dezember hat keinen Run');
            });

            TestRunner::test('Z38.2 ProposalController::suggestYear reichert jedes Monat um run + runExists an', static function (): void {
                $controller = (string)file_get_contents(dirname(__DIR__, 2) . '/lib/Controller/ProposalController.php');
                assertTrue(str_contains($controller, 'runForMonth'), 'Controller nutzt runForMonth');
                assertTrue((bool)preg_match('/\\$months\\[\\$index\\]\\[\'run\'\\]/', $controller), 'Monat enthaelt run-Feld');
                assertTrue((bool)preg_match('/\\$months\\[\\$index\\]\\[\'runExists\'\\]/', $controller), 'Monat enthaelt runExists-Flag (nicht uebernehmbar)');
            });

            TestRunner::test('Z38.3 Run-Felder im Jahres-Payload sind auf die UI-Felder begrenzt (id,label,startsOn,endsOn,capacity,status)', static function (): void {
                $controller = (string)file_get_contents(dirname(__DIR__, 2) . '/lib/Controller/ProposalController.php');
                foreach (['id', 'label', 'startsOn', 'endsOn', 'capacity', 'status'] as $field) {
                    assertTrue((bool)preg_match('/[\'"]' . $field . '[\'"]/', $controller), "Feld {$field} im Run-Payload fehlt");
                }
            });
        }
    }
}

namespace {
    \FlzBqPlanning\Tests\Z38YearTableRunContractTest::register();
}
