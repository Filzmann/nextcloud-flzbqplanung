<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use FlzBqPlanning\Tests\Support\InMemoryDatabase;
    use OCA\FlzBqPlanning\Repository\CurriculumTemplateRepository;
    use OCA\FlzBqPlanning\Service\CurriculumTemplateService;

    /** IAppConfig-Stub mit konfigurierbaren Werten (workday_count/start_weekday). */
    final class Z14AppConfig implements \OCP\IAppConfig {
        public function __construct(private array $values = []) {}
        public function getValueInt(string $appId, string $key, int $default): int { return (int)($this->values[$key] ?? $default); }
        public function getValueString(string $appId, string $key, string $default): string { return (string)($this->values[$key] ?? $default); }
        public function setValueInt(string $appId, string $key, int $value): void { $this->values[$key] = $value; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$key] = $value; }
    }

    final class Z14SundaySkippingCourseDaysContractTest {
        public static function register(): void {
            TestRunner::test('Z14.1 Kurstag-Folge ab Freitag mit workdayCount=10: 10 buchbare Tage, Sonntage uebersprungen', static function (): void {
                // Algorithmus wie im Template (templates/index.php) nachgebildet:
                $startWeekday = 5; // Freitag
                $workdayCount = 10;
                $columns = [];
                $wd = $startWeekday;
                $idx = 0;
                while ($idx < $workdayCount) {
                    if ($wd === 7) {
                        $columns[] = ['weekday' => 7, 'dayIndex' => null];
                    } else {
                        $idx++;
                        $columns[] = ['weekday' => $wd, 'dayIndex' => $idx];
                    }
                    $wd = $wd % 7 + 1;
                }
                $dayColumns = array_values(array_filter($columns, static fn($c) => $c['dayIndex'] !== null));
                $markers = array_values(array_filter($columns, static fn($c) => $c['dayIndex'] === null));
                assertSame(10, count($dayColumns), '10 buchbare Kurstag-Spalten erwartet');
                assertSame([1, 2, 3, 4, 5, 6, 7, 8, 9, 10], array_map(static fn($c) => $c['dayIndex'], $dayColumns), 'day_index 1..10');
                assertSame([5, 6, 1, 2, 3, 4, 5, 6, 1, 2], array_map(static fn($c) => $c['weekday'], $dayColumns), 'Folge Fr,Sa,Mo,Di,Mi,Do,Fr,Sa,Mo,Di');
                assertSame(2, count($markers), '2 Sonntags-Marker im Zeitraum');
                assertTrue(array_reduce($dayColumns, static fn($carry, $c) => $carry && $c['weekday'] !== 7, true), 'kein Sonntag unter den Kurstagen');
            });

            TestRunner::test('Z14.2 Template baut die Folge algorithmisch ab startWeekday (Sonntag-Skip, Marker ohne day_index)', static function (): void {
                $tpl = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
                // Z43: Wochenzeilen-Assertion gilt fuer den Vorlagen-Planer (Tab templates);
                // Run-Planer (bq-panel-runs) duerfen eine zusaetzliche Woche rendern
                $tplTemplates = substr($tpl, (int)strpos($tpl, 'id="bq-panel-templates"'));
                assertTrue(str_contains($tpl, 'while ($planerIdx < $planerWorkdayCount)'), 'Folgen-Algorithmus fehlt');
                assertTrue(str_contains($tpl, 'if ($planerWd === 7)'), 'Sonntag-Skip fehlt');
                assertTrue(str_contains($tpl, "['weekday' => 7, 'dayIndex' => null]"), 'Sonntag-Marker ohne day_index fehlt');
                assertTrue(str_contains($tpl, '$planerIdx++;'), 'day_index zaehlt nur buchbare Tage');
                assertTrue(!str_contains($tpl, 'Kurstage 1-%s ab %s (Sonntage ausgeschlossen)'), 'Z35: Hinweistext mit Sonntag-Hinweis muss entfallen sein');
                assertTrue(str_contains($tpl, '$disabled = !$inSpan || $isSunday;'), 'Sonntag-Marker disabled');
                assertTrue(substr_count($tplTemplates, 'data-planer-week ') === 1, 'genau eine Tabellenzeile im Vorlagen-Planer (keine Wochenzeilen mehr)');
            });

            TestRunner::test('Z14.3 Repository: courseDaySequence + weekday<->day_index inkl. Sonntag-Skip (workdayCount=10, startWeekday=5)', static function (): void {
                $repo = new CurriculumTemplateRepository(new InMemoryDatabase(), new RepositoryClock(), new Z14AppConfig(['start_weekday' => 5, 'workday_count' => 10]));
                $ref = new \ReflectionClass($repo);
                $seqM = $ref->getMethod('courseDaySequence');
                $seqM->setAccessible(true);
                $seq = $seqM->invoke($repo);
                assertSame([1 => 5, 2 => 6, 3 => 1, 4 => 2, 5 => 3, 6 => 4, 7 => 5, 8 => 6, 9 => 1, 10 => 2], $seq, 'Folge dayIndex => weekday ohne Sonntag');

                $diM = $ref->getMethod('dayIndexFromWeekday');
                $diM->setAccessible(true);
                assertSame(3, $diM->invoke($repo, 1), 'Montag -> day_index 3 (Fr=1, Sa=2, So uebersprungen)');
                assertSame(null, $diM->invoke($repo, 7), 'Sonntag hat keinen day_index');
                assertSame(null, $diM->invoke($repo, 0), 'ungueltig -> null');

                $wdM = $ref->getMethod('weekdayFromDayIndex');
                $wdM->setAccessible(true);
                assertSame(5, $wdM->invoke($repo, 1), 'day_index 1 -> Freitag');
                assertSame(1, $wdM->invoke($repo, 3), 'day_index 3 -> Montag (Sonntag-Skip)');
                assertSame(2, $wdM->invoke($repo, 10), 'day_index 10 -> Dienstag');
            });

            TestRunner::test('Z14.4 Service: normalizeDayIndex bleibt 1..workdayCount (10 erlaubt, 11 abgelehnt)', static function (): void {
                $service = new CurriculumTemplateService(new \OCA\FlzBqPlanning\Service\PlanningSettingsService(
                    new Z14AppConfig(['workday_count' => 10, 'start_weekday' => 5, 'default_capacity' => 10])
                ));
                assertSame(10, $service->normalizeDayIndex(10));
                assertSame(1, $service->normalizeDayIndex(1));
                $thrown = false;
                try { $service->normalizeDayIndex(11); } catch (\DomainException $e) { $thrown = true; }
                assertTrue($thrown, 'day_index > workdayCount -> DomainException');
            });
        }
    }

    Z14SundaySkippingCourseDaysContractTest::register();
}
