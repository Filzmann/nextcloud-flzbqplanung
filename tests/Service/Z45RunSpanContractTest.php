<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use DomainException;
    use OCA\FlzBqPlanning\Domain\Scheduling\PlanningRules;
    use OCA\FlzBqPlanning\Service\RunService;

    /**
     * Z45.1 (Run-Ebene): Run-Spanne und Modul-Termine folgen derselben Regel wie der
     * Vorlagen-Planer — workdayCount buchbare Tage, Sonntage ausgenommen, Samstage inklusive.
     */
    final class Z45RunSpanContractTest {
        public static function register(): void {
            TestRunner::test('Z45.1d RunService: Run-Spanne mit Samstagen akzeptiert (10 Kurstage Fr 02.10.–Di 13.10.2026)', static function (): void {
                $rules = new PlanningRules(workdayCount: 10, startWeekday: 5);
                $service = new RunService();
                $store = new MemoryRunStore();
                $id = $service->createRun($store, '', '2026-10-02', '2026-10-13', 10, $rules, 'tester');
                $run = $store->run($id);
                assertSame('2026-10-02', $run['startsOn']);
                assertSame('2026-10-13', $run['endsOn']);
                // Nur 9 Kurstage (bis Mo 12.10.) -> ablehnen
                assertThrows(static function () use ($service, $rules): void {
                    $service->createRun(new MemoryRunStore(), '', '2026-10-02', '2026-10-12', 10, $rules, 'tester');
                }, DomainException::class);
            });

            TestRunner::test('Z45.1e RunService: Modul-Termin am Samstag zulässig, am Sonntag abgelehnt', static function (): void {
                $rules = new PlanningRules(workdayCount: 10, startWeekday: 5);
                $service = new RunService();
                $store = new MemoryRunStore();
                $id = $service->createRun($store, '', '2026-10-02', '2026-10-13', 10, $rules, 'tester');
                $run = $store->run($id);
                // Samstag 03.10.2026 liegt im Run-Zeitraum -> Modul anlegen ok
                $moduleId = $service->addModule($store, $id, 'samstag-modul', 'Samstagsmodul', 60, '2026-10-03', '08:00', '09:00', 0, (int)$run['version'], 'tester', []);
                assertTrue($moduleId > 0, 'Z45: Samstags-Modul muss anlegbar sein');
                // Sonntag 04.10.2026 -> ablehnen
                assertThrows(static function () use ($service, $store, $id, $run): void {
                    $service->addModule($store, $id, 'sonntag-modul', 'Sonntagsmodul', 60, '2026-10-04', '08:00', '09:00', 0, (int)$run['version'] + 1, 'tester', []);
                }, DomainException::class);
            });
        }
    }
}

namespace {
    \FlzBqPlanning\Tests\Z45RunSpanContractTest::register();
}
