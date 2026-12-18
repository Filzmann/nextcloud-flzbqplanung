<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use DateTimeImmutable;
    use OCA\FlzBqPlanning\Domain\Scheduling\BlockedCalendar;
    use OCA\FlzBqPlanning\Domain\Scheduling\DateProposalService;
    use OCA\FlzBqPlanning\Domain\Scheduling\PlanningRules;

    /**
     * Z45.1: Terminvorschläge liefern workdayCount BUCHBARE Kurstage — Sonntage werden
     * übersprungen, Samstage zählen voll (konsistent mit Vorlagen-Planer Z11/Z12/Z14).
     */
    final class Z45ProposalSpanContractTest {
        public static function register(): void {
            TestRunner::test('Z45.1a DateProposalService: 10 Kurstage ab Freitag inkl. Samstage, exkl. Sonntage, über 2 Wochen', static function (): void {
                $rules = new PlanningRules(workdayCount: 10, startWeekday: 5);
                // Oktober 2026: erster Freitag ist der 02.10.
                $result = (new DateProposalService())->suggestMonthly(2026, 10, $rules, new BlockedCalendar([]));
                assertSame('2026-10-02', $result->startsOn);
                assertSame(10, count($result->courseDays));
                assertSame(
                    ['2026-10-02', '2026-10-03', '2026-10-05', '2026-10-06', '2026-10-07', '2026-10-08', '2026-10-09', '2026-10-10', '2026-10-12', '2026-10-13'],
                    $result->courseDays,
                    'Z45: Kurstage müssen Samstage (03./10.10.) enthalten und Sonntage (04./11.10.) auslassen',
                );
                assertSame('2026-10-13', $result->endsOn);
                foreach ($result->courseDays as $day) {
                    assertTrue((int)(new DateTimeImmutable($day))->format('N') !== 7, 'Z45: Sonntag im Kurstag: ' . $day);
                }
            });

            TestRunner::test('Z45.1b DateProposalService: Spanne über Jahreswechsel (Fr 25.12.2026 -> Di 05.01.2027)', static function (): void {
                $ref = new \ReflectionMethod(DateProposalService::class, 'workdaysFrom');
                $days = $ref->invoke(new DateProposalService(), new DateTimeImmutable('2026-12-25'), 10);
                $dates = array_map(static fn (DateTimeImmutable $d): string => $d->format('Y-m-d'), $days);
                assertSame(
                    ['2026-12-25', '2026-12-26', '2026-12-28', '2026-12-29', '2026-12-30', '2026-12-31', '2027-01-01', '2027-01-02', '2027-01-04', '2027-01-05'],
                    $dates,
                    'Z45: Jahreswechsel-Spanne falsch (So 27.12. und So 03.01. müssen fehlen, Sa 26.12./02.01. zählen)',
                );
            });

            TestRunner::test('Z45.1c Default-Regel (7 Tage ab Freitag) zählt Samstag mit aus', static function (): void {
                $result = (new DateProposalService())->suggestMonthly(2026, 9, new PlanningRules(), new BlockedCalendar([
                    new \OCA\FlzBqPlanning\Domain\Scheduling\BlockedPeriod('2026-09-07', '2026-09-07', 'holiday', 'Feiertag'),
                ]));
                // Fr 11.09. + Sa 12.09. + Mo 14. - Fr 18.09. = 7 Kurstage (So 13.09. raus)
                assertSame('2026-09-11', $result->startsOn);
                assertSame('2026-09-18', $result->endsOn);
                assertSame(7, count($result->courseDays));
                assertTrue(in_array('2026-09-12', $result->courseDays, true), 'Z45: Samstag 12.09. fehlt in der Default-Spanne');
            });
        }
    }
}

namespace {
    \FlzBqPlanning\Tests\Z45ProposalSpanContractTest::register();
}
