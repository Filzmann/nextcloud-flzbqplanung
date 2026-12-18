<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use OCA\FlzBqPlanning\Contract\BlockedPeriodProvider;
    use OCA\FlzBqPlanning\Domain\Scheduling\BlockedCalendar;
    use OCA\FlzBqPlanning\Domain\Scheduling\BlockedPeriod;
    use OCA\FlzBqPlanning\Domain\Scheduling\CalendarCoverage;
    use OCA\FlzBqPlanning\Domain\Scheduling\DateProposalService;
    use OCA\FlzBqPlanning\Domain\Scheduling\PlanningRules;
    use OCA\FlzBqPlanning\Service\CalendarProposalService;

    /** Provider mit festem Coverage je Monat. */
    final class Z36CoverageProvider implements BlockedPeriodProvider {
        /** @param array<int,CalendarCoverage> $byMonth */
        public function __construct(private array $byMonth) {
        }

        public function forProposalMonth(int $year, int $month, array $bridgeDays): CalendarCoverage {
            return $this->byMonth[$month] ?? new CalendarCoverage('current', true, true, new BlockedCalendar([]));
        }
    }

    final class Z36ProposalHolidayFallbackContractTest {
        public static function register(): void {
            TestRunner::test('Z36.3a BlockedCalendar::withoutType entfernt nur den gewuenschten Typ', static function (): void {
                $calendar = new BlockedCalendar([
                    new BlockedPeriod('2026-08-01', '2026-08-31', 'school_holiday', 'Sommerferien'),
                    new BlockedPeriod('2026-08-15', '2026-08-15', 'holiday', 'Feiertag'),
                    new BlockedPeriod('2026-08-20', '2026-08-20', 'bridge_day', 'Brückentag'),
                    new BlockedPeriod('2026-08-25', '2026-08-25', 'blocked', 'Sperrtag'),
                ]);
                $without = $calendar->withoutType('school_holiday');
                $day = new \DateTimeImmutable('2026-08-10');
                assertSame([], $without->conflictsOn($day), 'school_holiday muss entfernt sein');
                $holiday = new \DateTimeImmutable('2026-08-15');
                assertSame('holiday', $without->conflictsOn($holiday)[0]['type'], 'holiday bleibt erhalten');
                $bridge = new \DateTimeImmutable('2026-08-20');
                assertSame('bridge_day', $without->conflictsOn($bridge)[0]['type'], 'bridge_day bleibt erhalten');
                $blocked = new \DateTimeImmutable('2026-08-25');
                assertSame('blocked', $without->conflictsOn($blocked)[0]['type'], 'blocked bleibt erhalten');
                // Original unveraendert
                assertSame('school_holiday', $calendar->conflictsOn($day)[0]['type'], 'Originalkalender bleibt unveraendert');
            });

            TestRunner::test('Z36.3b Fallback: Monat nur per Ferien blockiert -> Vorschlag mit fallback= school_holidays_ignored + sichtbarem Hinweis', static function (): void {
                // Ganzer August 2026 als Schulferien blockiert: Primaersuche schlaegt fehl,
                // Fallback ohne Ferienkriterium findet Freitag 2026-08-07.
                $coverage = new CalendarCoverage('current', true, true, new BlockedCalendar([
                    new BlockedPeriod('2026-08-01', '2026-08-31', 'school_holiday', 'Sommerferien'),
                ]));
                $service = new CalendarProposalService(new Z36CoverageProvider([8 => $coverage]), new DateProposalService());
                $result = $service->suggest(2026, 8, new PlanningRules(), []);
                assertSame('2026-08-07', $result['proposal']['startsOn'], 'Fallback-Vorschlag startet am ersten Freitag ohne Ferienblock');
                assertSame('school_holidays_ignored', $result['fallback'] ?? null, 'Top-Level fallback-Flag fehlt');
                assertSame('school_holidays_ignored', $result['calendar']['fallback'] ?? null, 'calendar.fallback fehlt');
                assertTrue(str_contains($result['calendar']['message'], 'Ferienkriterium entfernt'), 'sichtbarer Hinweis im Kalender-Status fehlt');
            });

            TestRunner::test('Z36.3c Negativ: auch ohne Ferien kein Slot -> suggest() wirft, suggestYear meldet error ohne proposal', static function (): void {
                // Ganzer August 2026 als gesetzlicher Feiertag (nicht school_holiday): Fallback aendert nichts.
                $coverage = new CalendarCoverage('current', true, true, new BlockedCalendar([
                    new BlockedPeriod('2026-08-01', '2026-08-31', 'holiday', 'Feiertage'),
                ]));
                $service = new CalendarProposalService(new Z36CoverageProvider([8 => $coverage]), new DateProposalService());
                assertThrows(static fn () => $service->suggest(2026, 8, new PlanningRules(), []), \DomainException::class);
                $year = $service->suggestYear(2026, new PlanningRules(), []);
                $august = null;
                foreach ($year as $m) { if ($m['month'] === 8) { $august = $m; } }
                assertSame(null, $august['proposal'], 'Negativfall: kein Vorschlag auch mit Fallback');
                assertTrue(isset($august['error']) && str_contains($august['error'], 'kein konfliktfreier'), 'Negativfall: Fehlertext fehlt');
                assertTrue(!isset($august['fallback']), 'Negativfall: kein fallback-Flag ohne Erfolg');
            });

            TestRunner::test('Z36.3d kein Fallback noetig -> kein fallback-Flag, normale Suche', static function (): void {
                $coverage = new CalendarCoverage('current', true, true, new BlockedCalendar([]));
                $result = (new CalendarProposalService(new Z36CoverageProvider([9 => $coverage]), new DateProposalService()))
                    ->suggest(2026, 9, new PlanningRules(), []);
                assertSame('2026-09-04', $result['proposal']['startsOn']);
                assertTrue(!isset($result['fallback']), 'ohne Ferienkonflikt darf kein fallback-Flag gesetzt sein');
                assertTrue(!isset($result['calendar']['fallback']), 'calendar.fallback darf nicht gesetzt sein');
            });
        }
    }

    Z36ProposalHolidayFallbackContractTest::register();
}
