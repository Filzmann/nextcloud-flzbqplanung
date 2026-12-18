<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Service;

use DomainException;
use OCA\FlzBqPlanning\Contract\BlockedPeriodProvider;
use OCA\FlzBqPlanning\Domain\Scheduling\DateProposalService;
use OCA\FlzBqPlanning\Domain\Scheduling\PlanningRules;

final class CalendarProposalService {
    public function __construct(
        private BlockedPeriodProvider $periods,
        private DateProposalService $proposals,
    ) {
    }

    /** @param list<string> $bridgeDays */
    public function suggest(int $year, int $month, PlanningRules $rules, array $bridgeDays): array {
        return $this->suggestMonth($year, $month, $rules, $bridgeDays, false);
    }

    /** @param list<string> $bridgeDays */
    private function suggestMonth(
        int $year,
        int $month,
        PlanningRules $rules,
        array $bridgeDays,
        bool $allowMissingProposal,
    ): array {
        if ($year < 2000 || $year > 2200 || $month < 1 || $month > 12) {
            throw new DomainException('Planungsjahr oder -monat liegt außerhalb des zulässigen Bereichs.');
        }
        $coverage = $this->periods->forProposalMonth($year, $month, $bridgeDays);
        $message = match ($coverage->status) {
            'current' => 'Ferien, Feiertage und konfigurierte Brückentage wurden vollständig geprüft.',
            'stale' => 'Der letzte verfügbare Kalenderstand wurde geprüft; seine Aktualität ist eingeschränkt.',
            'incompatible' => 'Die Kalenderdatenversion ist nicht kompatibel; es wird kein automatischer Vorschlag erstellt.',
            default => 'Die Ferien- und Feiertagsquelle ist nicht vollständig verfügbar; es wird kein automatischer Vorschlag erstellt.',
        };
        $calendar = [
            'status' => $coverage->status,
            'usable' => $coverage->usable,
            'complete' => $coverage->complete,
            'message' => $message,
            'sources' => [
                [
                    'key' => 'schoolHolidays',
                    'label' => 'Schulferien',
                    'status' => $coverage->status,
                    'complete' => $coverage->complete,
                ],
                [
                    'key' => 'publicHolidays',
                    'label' => 'Gesetzliche Feiertage',
                    'status' => $coverage->status,
                    'complete' => $coverage->complete,
                ],
                [
                    'key' => 'bqBlockedDays',
                    'label' => 'BQ-eigene Sperrtage',
                    'status' => 'current',
                    'complete' => true,
                ],
            ],
        ];
        if (!$coverage->usable) {
            return ['proposal' => null, 'calendar' => $calendar];
        }

        $fallback = null;
        try {
            $proposal = $this->proposals->suggestMonthly($year, $month, $rules, $coverage->calendar);
        } catch (DomainException $error) {
            // Z36.3: dokumentierter Fallback — Ferienkriterium (school_holiday) entfernen und
            // erneut suchen; der Fallback wird im Ergebnis sichtbar gemeldet.
            try {
                $proposal = $this->proposals->suggestMonthly(
                    $year,
                    $month,
                    $rules,
                    $coverage->calendar->withoutType('school_holiday'),
                );
                $fallback = 'school_holidays_ignored';
                $calendar['fallback'] = $fallback;
                $calendar['message'] .= ' Ferienkriterium entfernt, da sonst kein konfliktfreier Termin gefunden wurde.';
            } catch (DomainException) {
                if (!$allowMissingProposal) {
                    throw $error;
                }
                return ['proposal' => null, 'calendar' => $calendar, 'error' => $error->getMessage()];
            }
        }
        return [
            'proposal' => [
                'startsOn' => $proposal->startsOn,
                'endsOn' => $proposal->endsOn,
                'courseDays' => $proposal->courseDays,
                'rejectedCandidates' => $proposal->rejectedCandidates,
            ],
            'calendar' => $calendar,
            'fallback' => $fallback,
        ];
    }

    /**
     * @param list<string> $bridgeDays
     * @return list<array{month:int,proposal:?array,calendar:array,error?:string}>
     */
    public function suggestYear(int $year, PlanningRules $rules, array $bridgeDays): array {
        if ($year < 2000 || $year > 2200) {
            throw new DomainException('Das Planungsjahr liegt außerhalb des zulässigen Bereichs.');
        }

        $months = [];
        for ($month = 1; $month <= 12; $month++) {
            $result = $this->suggestMonth($year, $month, $rules, $bridgeDays, true);
            $months[] = ['month' => $month, ...$result];
        }

        return $months;
    }
}
