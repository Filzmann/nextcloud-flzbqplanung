<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use OCA\FlzBqPlanning\Service\CurriculumTemplateService;

    final class Z9DefaultDayStart0800ContractTest {
        public static function register(): void {
            TestRunner::test('Z9.1 Default-Tagesbeginn ist 08:00 (Service-Konstante + defaultWeekdayTimes)', static function (): void {
                assertSame('08:00', CurriculumTemplateService::DEFAULT_DAY_START, 'DEFAULT_DAY_START muss 08:00 sein');
                assertSame('16:00', CurriculumTemplateService::DEFAULT_DAY_END, 'DEFAULT_DAY_END bleibt 16:00');
                $defaults = (new CurriculumTemplateService())->defaultDayTimes();
                assertSame('08:00', $defaults['start'], 'Default-Start (zentral, alle Tage) muss 08:00 sein');
                assertSame('16:00', $defaults['end'], 'Default-Ende (zentral, alle Tage) muss 16:00 sein');
            });

            TestRunner::test('Z9.2 Zeitachse des Planers startet default um 08:00 (Template-Range + JS-Fallback)', static function (): void {
                $template = file_get_contents(dirname(__DIR__) . '/templates/index.php');
                assertTrue(str_contains($template, '$planerRangeStart = 8 * 60'), 'Template: Default-Bereich der Zeitachse muss 08:00 (480 Min.) sein');
                assertTrue(str_contains($template, 'max(6 * 60, intdiv($planerDayStartMin, 60) * 60)'), 'Clamp der Achse erlaubt 08:00 als Beginn');
                assertTrue(str_contains($template, 'DEFAULT_DAY_START'), 'Template-Fallbacks nutzen die Service-Konstante (konfigurierbar)');
                $js = file_get_contents(dirname(__DIR__) . '/js/main.js');
                assertTrue(str_contains($js, "planerWeek?.dataset.rangeStart ?? 480"), 'JS-Fallback rangeStart muss 480 (08:00) sein');
                $repo = file_get_contents(dirname(__DIR__) . '/lib/Repository/CurriculumTemplateRepository.php');
                assertTrue(str_contains($repo, 'CurriculumTemplateService::DEFAULT_DAY_START'), 'Repository-Fallback nutzt die Service-Konstante');
            });

            TestRunner::test('Z9.3 Bestandsschutz: weekday_times-Altbestand wird nur lesend als Fallback genutzt, nie implizit ueberschrieben', static function (): void {
                $repo = file_get_contents(dirname(__DIR__) . '/lib/Repository/CurriculumTemplateRepository.php');
                // decodeWeekdayTimes liest nur; Schreibzugriffe gehen ausschliesslich ueber saveDayTimes (day_start/day_end).
                assertTrue(str_contains($repo, 'function decodeWeekdayTimes'), 'decodeWeekdayTimes vorhanden (lesender Fallback)');
                assertTrue(str_contains($repo, "->set('day_start'"), 'saveDayTimes schreibt day_start');
                assertTrue(!str_contains($repo, "->set('weekday_times'"), 'kein Schreibzugriff auf weekday_times mehr (Altbestand bleibt unangetastet)');
            });
        }
    }

    Z9DefaultDayStart0800ContractTest::register();
}
