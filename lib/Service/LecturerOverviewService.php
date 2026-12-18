<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Service;

/**
 * Z53: Übersicht für den Tab „Dozentinnen“ — pro Dozentin/PFK die BQ-Durchläufe,
 * für die sie angefragt (Teaching-Request „requested“) oder bestätigt
 * (Teaching-Request „confirmed“) ist. Jeweils als Liste der BQ-Labels.
 * Z55: „Geplant“ wird nicht mehr als eigene Spalte geführt — der Status
 * (geplant/angefragt/eingebucht) läuft über die Zuordnungs-Spalte (Z54).
 */
final class LecturerOverviewService {
    /**
     * @param list<array<string,mixed>> $lecturers
     * @param list<array<string,mixed>> $runs Runs inkl. modules[]
     * @param list<array<string,mixed>> $requests Teaching-Requests
     * @return list<array{lecturer:array<string,mixed>,requested:list<string>,confirmed:list<string>,assignments:list<array{runId:int,moduleId:?int,runLevel:bool,label:string,moduleTitle:?string,moduleDate:?string,startsAt:?string,endsAt:?string,status:string,comment:?string}>,hausintern:bool}>
     */
    public function build(array $lecturers, array $runs, array $requests): array {
        // Modul-ID -> Modul-Infos (für Z59: Anfragen auf Modul-Ebene mit konkretem Termin)
        $moduleInfo = [];
        $runLabel = [];
        foreach ($runs as $run) {
            $runLabel[(int)($run['id'] ?? 0)] = (string)($run['label'] ?? '');
            foreach (($run['modules'] ?? []) as $module) {
                $moduleInfo[(int)($module['id'] ?? 0)] = [
                    'runId' => (int)($run['id'] ?? 0),
                    'runLabel' => (string)($run['label'] ?? ''),
                    'title' => (string)($module['title'] ?? ''),
                    'date' => (string)($module['date'] ?? ''),
                    'startsAt' => (string)($module['startsAt'] ?? ''),
                    'endsAt' => (string)($module['endsAt'] ?? ''),
                ];
            }
        }
        $overview = [];
        foreach ($lecturers as $lecturer) {
            $id = (int)($lecturer['id'] ?? 0);
            // Z55: kein planned-Feld mehr (keine toten Daten) — Modul-Zuordnungen
            // sind über die Zuordnungs-Spalte (Z54/Z59) bzw. den Run-Planer sichtbar.
            $requested = [];
            $confirmed = [];
            // Z59: Zuordnungen pro Modul mit Datum; Legacy-Run-Level als runLevel=true
            $assignments = [];
            foreach ($requests as $request) {
                if ((int)($request['lecturerId'] ?? 0) !== $id) {
                    continue;
                }
                $status = (string)($request['status'] ?? '');
                $runId = ($request['runId'] ?? null) === null ? null : (int)$request['runId'];
                $moduleId = ($request['moduleId'] ?? null) === null ? null : (int)$request['moduleId'];
                $moduleDate = ($request['moduleDate'] ?? null) === null ? '' : (string)$request['moduleDate'];
                if ($moduleId !== null && isset($moduleInfo[$moduleId])) {
                    // Z59: Modul-Level — Label mit Modul + Datum (de-DE) + Uhrzeit
                    $info = $moduleInfo[$moduleId];
                    $runId = $runId ?? $info['runId'];
                    $label = $info['runLabel'];
                    $moduleTitle = $info['title'];
                    $moduleDate = $moduleDate !== '' ? $moduleDate : $info['date'];
                    $startsAt = $info['startsAt'];
                    $endsAt = $info['endsAt'];
                    $entryLabel = $moduleTitle !== '' && $moduleDate !== ''
                        ? $label . ' · ' . $moduleTitle . ' — ' . $this->formatDateDe($moduleDate) . ', ' . substr($startsAt, 0, 5) . '–' . substr($endsAt, 0, 5)
                        : $label;
                    $assignments[] = [
                        'runId' => (int)$runId,
                        'moduleId' => $moduleId,
                        'runLevel' => false,
                        'label' => $label,
                        'moduleTitle' => $moduleTitle,
                        'moduleDate' => $moduleDate !== '' ? $moduleDate : null,
                        'startsAt' => $startsAt,
                        'endsAt' => $endsAt,
                        'status' => $status,
                        'comment' => ($request['comment'] ?? null) === null ? null : (string)$request['comment'],
                    ];
                    if ($status === 'requested' && !in_array($entryLabel, $requested, true)) {
                        $requested[] = $entryLabel;
                    }
                    if ($status === 'confirmed' && !in_array($entryLabel, $confirmed, true)) {
                        $confirmed[] = $entryLabel;
                    }
                    continue;
                }
                if ($runId !== null) {
                    // Z54-Legacy: Run-Level-Zeile (moduleId null) bleibt als solche kennzeichnet
                    $label = $runLabel[$runId] ?? null;
                    if ($label !== null && $label !== '') {
                        $assignments[] = [
                            'runId' => $runId,
                            'moduleId' => null,
                            'runLevel' => true,
                            'label' => $label,
                            'moduleTitle' => null,
                            'moduleDate' => $moduleDate !== '' ? $moduleDate : null,
                            'startsAt' => null,
                            'endsAt' => null,
                            'status' => $status,
                            'comment' => ($request['comment'] ?? null) === null ? null : (string)$request['comment'],
                        ];
                        if ($status === 'requested' && !in_array($label, $requested, true)) {
                            $requested[] = $label;
                        }
                        if ($status === 'confirmed' && !in_array($label, $confirmed, true)) {
                            $confirmed[] = $label;
                        }
                    }
                    continue;
                }
                $info = $moduleInfo[(int)($request['moduleId'] ?? 0)] ?? null;
                if ($info === null) {
                    continue;
                }
                $target = match ($status) {
                    'requested' => 'requested',
                    'confirmed' => 'confirmed',
                    default => null,
                };
                if ($target === null) {
                    continue;
                }
                if ($target === 'requested' && !in_array($info['runLabel'], $requested, true)) {
                    $requested[] = $info['runLabel'];
                }
                if ($target === 'confirmed' && !in_array($info['runLabel'], $confirmed, true)) {
                    $confirmed[] = $info['runLabel'];
                }
            }
            usort($assignments, static fn (array $a, array $b): int => [$a['runId'], $a['moduleId'] ?? 0] <=> [$b['runId'], $b['moduleId'] ?? 0]);
            $overview[] = [
                'lecturer' => $lecturer,
                'requested' => $requested,
                'confirmed' => $confirmed,
                // Z54: Run-Level-Zuordnungen für die umschaltbare Tabelle
                'assignments' => $assignments,
                // hausintern: externe Dozentin mit Nextcloud-Konto (z. B. Datenschutzbeauftragte, Betriebsrat)
                'hausintern' => (string)($lecturer['kind'] ?? '') === 'external' && trim((string)($lecturer['nextcloudUid'] ?? '')) !== '',
            ];
        }
        return $overview;
    }

    /** Z59: de-DE-Datumsformat (d.m.Y) für sichtbare Modul-Termine. */
    private function formatDateDe(string $isoDate): string {
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', substr($isoDate, 0, 10));
        return $dt === false ? $isoDate : $dt->format('d.m.Y');
    }
}
