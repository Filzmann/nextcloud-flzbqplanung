<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Service;

use DateTimeImmutable;
use DomainException;
use OCA\FlzBqPlanning\Contract\RunStore;
use OCA\FlzBqPlanning\Contract\TeachingStore;
use OCA\FlzBqPlanning\Domain\Scheduling\PlanningRules;
use OCA\FlzBqPlanning\Exception\ConflictException;

final class RunService {
    public const MAX_CAPACITY = 10;
    public const MAX_ADDITIONAL_CAPACITY = 10;

    public function __construct(private readonly ?TeachingStore $teaching = null) {
    }

    public function createRun(
        RunStore $store,
        string $label,
        string $startsOn,
        string $endsOn,
        int $capacity,
        PlanningRules $rules,
        string $actorUid,
        ?array $template = null,
        bool $templateEmpty = false,
    ): int {
        $actorUid = trim($actorUid);
        if ($actorUid === '') {
            throw new DomainException('Ein BQ-Durchlauf benötigt eine handelnde Person.');
        }
        // Kanonisch serverseitig: Die Bezeichnung wird immer aus dem Startdatum
        // generiert (Schema "BQ JJJJ-MM", Kollision -> hochzaehlen). Ein ggf.
        // übergebenes $label wird beim Anlegen ignoriert; bestehende Runs behalten
        // ihre Label (updateRun bleibt unveraendert).
        $values = $this->validatedRunSpan($startsOn, $endsOn, $capacity, $rules);
        $values['label'] = $this->generateLabel($store, $startsOn);
        // Z48: optionale Vorlagen-Wahl direkt beim Anlegen — Snapshot sofort ziehen
        // (Z43-Logik) bzw. "Leere Vorlage" (templateAssigned=1 ohne Module).
        if ($template !== null || $templateEmpty) {
            // Marker: Repository darf nicht die Legacy-Autozuweisung (zentrale
            // Vorlage) vornehmen; der Snapshot kommt danach via assignTemplate().
            $values['templateSkipAutoAssign'] = true;
        }
        $id = $store->createRun([...$values, 'createdBy' => $actorUid]);
        if ($template !== null || $templateEmpty) {
            $run = $store->run($id);
            $this->assignTemplate($store, $id, $template, (int)($run['version'] ?? 0), $actorUid);
        }
        return $id;
    }

    /**
     * Automatische BQ-Bezeichnung nach Schema "BQ JJJJ-MM" aus dem Startdatum.
     * Kollision mit vorhandenem Label -> "-2", "-3", ... (eindeutig pro Run).
     */
    public function generateLabel(RunStore $store, string $startsOn): string {
        $date = $this->date($startsOn);
        $base = 'BQ ' . $date->format('Y') . '-' . $date->format('m');
        $labels = [];
        foreach ($store->runs() as $run) {
            $labels[] = (string)($run['label'] ?? '');
        }
        if (!in_array($base, $labels, true)) {
            return $base;
        }
        $suffix = 2;
        while (in_array($base . '-' . $suffix, $labels, true)) {
            $suffix++;
        }
        return $base . '-' . $suffix;
    }

    /**
     * Terminvorschlag uebernehmen: legt einen BQ-Durchlauf mit dem
     * vorgeschlagenen Zeitraum an (Kapazitaet aus den Settings, Curriculum-
     * Snapshot wie beim manuellen Anlegen ueber den Store). Idempotent: existiert
     * bereits ein Entwurf mit demselben Startdatum, wird dieser zurueckgegeben
     * (kein Doppel-Anlegen bei Doppelklick).
     *
     * @param array<string,mixed> $proposal
     * @return array{run:array<string,mixed>,created:bool}
     */
    public function acceptProposal(
        RunStore $store,
        array $proposal,
        int $capacity,
        PlanningRules $rules,
        string $actorUid,
        ?array $template = null,
        bool $templateEmpty = false,
    ): array {
        $startsOn = (string)($proposal['startsOn'] ?? '');
        $endsOn = (string)($proposal['endsOn'] ?? '');
        foreach ($store->runs() as $existing) {
            if ((string)($existing['startsOn'] ?? '') === $startsOn && (string)($existing['status'] ?? '') === 'draft') {
                return ['run' => $existing, 'created' => false];
            }
        }
        // Ein Monat darf nur einen BQ-Durchlauf erhalten: existiert fuer das
        // Startmonat des Vorschlags bereits ein Run (anderer Start), ist die
        // Uebernahme ein fachlicher Konflikt (HTTP 409 im Controller).
        if ($this->runExistsForMonth($store, $startsOn)) {
            throw new ConflictException('month-already-has-run');
        }
        $id = $this->createRun($store, '', $startsOn, $endsOn, $capacity, $rules, $actorUid, $template, $templateEmpty);
        return ['run' => $store->run($id), 'created' => true];
    }

    /**
     * Belegte Monate: map "JJJJ-MM" (aus dem Run-Startdatum) => Run.
     * Dient der UI-Markierung und der Jahresvorschau (runExists je Monat).
     *
     * @return array<string,array<string,mixed>>
     */
    public function monthsWithRuns(RunStore $store): array {
        $months = [];
        foreach ($store->runs() as $run) {
            $startsOn = (string)($run['startsOn'] ?? '');
            $key = strlen($startsOn) >= 7 ? substr($startsOn, 0, 7) : '';
            if ($key !== '' && !isset($months[$key])) {
                $months[$key] = $run;
            }
        }
        ksort($months);
        return $months;
    }

    /**
     * Z38: Vorhandener BQ-Durchlauf eines Monats (Jahrestabelle), null wenn keiner.
     * @return array<string,mixed>|null
     */
    public function runForMonth(RunStore $store, int $year, int $month): ?array {
        $key = sprintf('%04d-%02d', $year, $month);
        $months = $this->monthsWithRuns($store);
        return $months[$key] ?? null;
    }

    /** True, wenn fuer den Monat des uebergebenen Datums bereits ein Run existiert. */
    public function runExistsForMonth(RunStore $store, string $date): bool {
        $key = strlen($date) >= 7 ? substr($date, 0, 7) : '';
        return $key !== '' && isset($this->monthsWithRuns($store)[$key]);
    }

    /** @return array<string,mixed> */
    public function updateRun(
        RunStore $store,
        int $runId,
        string $label,
        string $startsOn,
        string $endsOn,
        int $capacity,
        int $expectedVersion,
        PlanningRules $rules,
        string $actorUid,
    ): array {
        $current = $store->run($runId);
        if (($current['status'] ?? '') !== 'draft') {
            throw new DomainException('Nur ein BQ-Entwurf kann bearbeitet werden.');
        }
        if ((int)($current['version'] ?? 0) !== $expectedVersion) {
            throw new DomainException('Der BQ-Durchlauf wurde zwischenzeitlich geändert.');
        }
        $actorUid = trim($actorUid);
        if ($actorUid === '') {
            throw new DomainException('Die Durchlaufbearbeitung benötigt eine handelnde Person.');
        }
        $values = $this->validatedRunValues($label, $startsOn, $endsOn, $capacity, $rules);
        foreach ($store->modules($runId) as $module) {
            if (trim((string)($module['date'] ?? '')) === '') {
                continue;
            }
            if ((string)$module['date'] < $startsOn || (string)$module['date'] > $endsOn) {
                throw new DomainException('Der neue BQ-Zeitraum würde bereits terminierte Module ausschließen.');
            }
        }
        return $store->updateRun($runId, $values, $expectedVersion, $actorUid);
    }

    public function addModule(
        RunStore $store,
        int $runId,
        string $moduleKey,
        string $title,
        int $minutes,
        string $date,
        string $startsAt,
        string $endsAt,
        int $additionalCapacity,
        int $expectedRunVersion,
        string $actorUid,
        array $dayTimes = [],
        mixed $lecturerId = null,
    ): int {
        $run = $store->run($runId);
        if (($run['status'] ?? '') !== 'draft') {
            throw new DomainException('Curriculum-Module können nur im Entwurf ergänzt werden.');
        }
        if ((int)($run['version'] ?? 0) !== $expectedRunVersion) {
            throw new DomainException('Der BQ-Durchlauf wurde zwischenzeitlich geändert.');
        }
        $moduleKey = trim($moduleKey);
        if (!preg_match('/^[a-z0-9][a-z0-9-]{0,63}$/', $moduleKey)) {
            throw new DomainException('Das Curriculum-Modul benötigt einen stabilen Schlüssel.');
        }
        $values = $this->validatedModuleValues($run, $title, $minutes, $date, $startsAt, $endsAt, $additionalCapacity, $dayTimes);
        // Z46: Dozent pro Run-Modul als einzelnes Dropdown: 'lead' (Marker, auf
        // Haupt-PFK des Runs aufgeloest) oder externe Dozentinnen-id; Freitext unzulaessig.
        [$lecturerMode, $lecturerId, $lecturerExternal] = $this->normalizeModuleLecturer($lecturerId, $this->leadLecturerIdOf($run));
        $values['lecturerMode'] = $lecturerMode;
        $values['lecturerId'] = $lecturerId;
        $values['lecturerExternal'] = $lecturerExternal;

        return $store->addModule($runId, ['moduleKey' => $moduleKey, ...$values], $expectedRunVersion, trim($actorUid));
    }

    /** @return array<string,mixed> */
    public function updateModule(
        RunStore $store,
        int $runId,
        int $moduleId,
        string $title,
        int $minutes,
        string $date,
        string $startsAt,
        string $endsAt,
        int $additionalCapacity,
        int $expectedRunVersion,
        int $expectedModuleVersion,
        string $actorUid,
        array $dayTimes = [],
        mixed $lecturerId = null,
    ): array {
        $run = $store->run($runId);
        if (($run['status'] ?? '') !== 'draft') {
            throw new DomainException('Curriculum-Module können nur im Entwurf bearbeitet werden.');
        }
        if ((int)($run['version'] ?? 0) !== $expectedRunVersion) {
            throw new DomainException('Der BQ-Durchlauf wurde zwischenzeitlich geändert.');
        }
        $module = null;
        foreach ($store->modules($runId) as $candidate) {
            if ((int)($candidate['id'] ?? 0) === $moduleId) {
                $module = $candidate;
                break;
            }
        }
        if ($module === null) {
            throw new DomainException('Das Curriculum-Modul gehört nicht zu diesem BQ-Durchlauf.');
        }
        if ((int)($module['version'] ?? 0) !== $expectedModuleVersion) {
            throw new DomainException('Das Curriculum-Modul wurde zwischenzeitlich geändert.');
        }
        $actorUid = trim($actorUid);
        if ($actorUid === '') {
            throw new DomainException('Die Modulbearbeitung benötigt eine handelnde Person.');
        }

        $values = $this->validatedModuleValues($run, $title, $minutes, $date, $startsAt, $endsAt, $additionalCapacity, $dayTimes);
        // Z46: Dozent pro Run-Modul als einzelnes Dropdown: 'lead' (Marker, auf
        // Haupt-PFK des Runs aufgeloest) oder externe Dozentinnen-id; Freitext unzulaessig.
        [$lecturerMode, $lecturerId, $lecturerExternal] = $this->normalizeModuleLecturer($lecturerId, $this->leadLecturerIdOf($run));
        $values['lecturerMode'] = $lecturerMode;
        $values['lecturerId'] = $lecturerId;
        $values['lecturerExternal'] = $lecturerExternal;
        return $store->updateModule(
            $runId,
            $moduleId,
            $values,
            $expectedRunVersion,
            $expectedModuleVersion,
            $actorUid,
        );
    }

    /**
     * Z36.2: Platzierung eines Run-Moduls im Curriculum-Editor des Durchlaufs.
     * dayIndex zaehlt Kurstage ab Run-Beginn (Sonntage zaehlen nicht), 1..workdayCount;
     * dayIndex null = zurueck in den Pool (ungeplant). module_date wird serverseitig
     * aus dem dayIndex abgeleitet. Snapshot-Trennung: nur der Run wird geaendert,
     * weder Curriculum-Vorlage noch globale Modul-Bibliothek.
     */
    public function placeModule(
        RunStore $store,
        int $runId,
        int $moduleId,
        ?int $dayIndex,
        string $startsAt,
        int $expectedRunVersion,
        int $expectedModuleVersion,
        string $actorUid,
    ): array {
        $run = $store->run($runId);
        if (($run['status'] ?? '') !== 'draft') {
            throw new DomainException('Curriculum-Module können nur im Entwurf bearbeitet werden.');
        }
        if ((int)($run['version'] ?? 0) !== $expectedRunVersion) {
            throw new DomainException('Der BQ-Durchlauf wurde zwischenzeitlich geändert.');
        }
        $module = null;
        foreach ($store->modules($runId) as $candidate) {
            if ((int)($candidate['id'] ?? 0) === $moduleId) {
                $module = $candidate;
                break;
            }
        }
        if ($module === null) {
            throw new DomainException('Das Curriculum-Modul gehört nicht zu diesem BQ-Durchlauf.');
        }
        if ((int)($module['version'] ?? 0) !== $expectedModuleVersion) {
            throw new DomainException('Das Curriculum-Modul wurde zwischenzeitlich geändert.');
        }
        $actorUid = trim($actorUid);
        if ($actorUid === '') {
            throw new DomainException('Die Modulbearbeitung benötigt eine handelnde Person.');
        }

        $count = $this->courseDayCount($run);
        if ($dayIndex !== null && ($dayIndex < 1 || $dayIndex > $count)) {
            throw new DomainException(strtr('Der Kurstag muss zwischen 1 und {count} liegen.', ['{count}' => (string)$count]));
        }
        $date = $dayIndex === null ? (string)($module['date'] ?? '') : $this->courseDate($run, $dayIndex);
        if ($dayIndex === null) {
            $startsAt = (string)($module['startsAt'] ?? '');
            $endsAt = (string)($module['endsAt'] ?? '');
        } else {
            [$startHour, $startMinute] = $this->time($startsAt);
            $minutes = (int)($module['minutes'] ?? 0);
            if ($minutes < 1) {
                throw new DomainException('Ein terminiertes Modul benötigt eine Dauer.');
            }
            $endTotal = $startHour * 60 + $startMinute + $minutes;
            $endsAt = sprintf('%02d:%02d', intdiv($endTotal, 60) % 24, $endTotal % 60);
            $startsAt = sprintf('%02d:%02d', $startHour, $startMinute);
        }
        return $store->placeModule(
            $runId,
            $moduleId,
            $dayIndex,
            $date,
            $startsAt,
            $endsAt,
            $expectedRunVersion,
            $expectedModuleVersion,
            $actorUid,
        );
    }

    /** Z36.2: Anzahl Kurstage (buchbare Tage, Sonntage zaehlen nicht) ab Run-Beginn. */
    private function courseDayCount(array $run): int {
        $count = 0;
        $start = $this->date((string)$run['startsOn']);
        $end = $this->date((string)$run['endsOn']);
        for ($date = $start; $date <= $end; $date = $date->modify('+1 day')) {
            if ((int)$date->format('N') !== 7) {
                $count++;
            }
        }
        return $count;
    }

    /** Z36.2: Konkretes Datum des dayIndex-ten Kurstags (Sonntage werden uebersprungen). */
    private function courseDate(array $run, int $dayIndex): string {
        $start = $this->date((string)$run['startsOn']);
        $end = $this->date((string)$run['endsOn']);
        $count = 0;
        for ($date = $start; $date <= $end; $date = $date->modify('+1 day')) {
            if ((int)$date->format('N') === 7) {
                continue;
            }
            $count++;
            if ($count === $dayIndex) {
                return $date->format('Y-m-d');
            }
        }
        throw new DomainException('Der Kurstag liegt außerhalb des BQ-Zeitraums.');
    }

    /**
     * @param list<array<string,mixed>> $modules
     * @return list<array{firstModuleId:int,secondModuleId:int}>
     */
    public function moduleConflicts(array $modules): array {
        $conflicts = [];
        foreach ($modules as $firstIndex => $first) {
            foreach (array_slice($modules, $firstIndex + 1) as $second) {
                if (($first['date'] ?? null) !== ($second['date'] ?? null)) {
                    continue;
                }
                if ((string)($first['startsAt'] ?? '') < (string)($second['endsAt'] ?? '')
                    && (string)($second['startsAt'] ?? '') < (string)($first['endsAt'] ?? '')) {
                    $conflicts[] = [
                        'firstModuleId' => (int)$first['id'],
                        'secondModuleId' => (int)$second['id'],
                    ];
                }
            }
        }
        return $conflicts;
    }

    /** @return list<array<string,mixed>> */
    public function moveModule(
        RunStore $store,
        int $runId,
        int $moduleId,
        string $direction,
        int $expectedVersion,
        string $actorUid,
    ): array {
        $run = $store->run($runId);
        if (($run['status'] ?? '') !== 'draft') {
            throw new DomainException('Die Modulreihenfolge kann nur im Entwurf geändert werden.');
        }
        if ((int)($run['version'] ?? 0) !== $expectedVersion) {
            throw new DomainException('Der BQ-Durchlauf wurde zwischenzeitlich geändert.');
        }
        if (!in_array($direction, ['up', 'down'], true)) {
            throw new DomainException('Die gewünschte Verschieberichtung ist ungültig.');
        }
        $modules = $store->modules($runId);
        $currentIndex = null;
        foreach ($modules as $index => $module) {
            if ((int)($module['id'] ?? 0) === $moduleId) {
                $currentIndex = $index;
                break;
            }
        }
        if ($currentIndex === null) {
            throw new DomainException('Das Curriculum-Modul gehört nicht zu diesem BQ-Durchlauf.');
        }
        $targetIndex = $direction === 'up' ? $currentIndex - 1 : $currentIndex + 1;
        if (!isset($modules[$targetIndex])) {
            throw new DomainException('Das Curriculum-Modul kann nicht weiter verschoben werden.');
        }
        [$modules[$currentIndex], $modules[$targetIndex]] = [$modules[$targetIndex], $modules[$currentIndex]];
        $actorUid = trim($actorUid);
        if ($actorUid === '') {
            throw new DomainException('Die Reihenfolgeänderung benötigt eine handelnde Person.');
        }
        return $store->reorderModules(
            $runId,
            array_map(static fn (array $module): int => (int)$module['id'], $modules),
            $expectedVersion,
            $actorUid,
        );
    }

    /** @return array<string,mixed> */
    public function publish(RunStore $store, int $runId, int $expectedVersion, string $actorUid): array {
        $run = $store->run($runId);
        if (($run['status'] ?? '') !== 'draft' || (int)($run['version'] ?? 0) !== $expectedVersion) {
            throw new DomainException('Nur der aktuelle Entwurf kann veröffentlicht werden.');
        }
        $modules = $store->modules($runId);
        if ($modules === []) {
            throw new DomainException('Vor der Veröffentlichung muss mindestens ein Curriculum-Modul terminiert sein.');
        }
        foreach ($modules as $module) {
            foreach (['date', 'startsAt', 'endsAt'] as $field) {
                if (trim((string)($module[$field] ?? '')) === '') {
                    throw new DomainException('Vor der Veröffentlichung müssen alle Curriculum-Module terminiert sein.');
                }
            }
        }
        return $store->changeStatus($runId, 'draft', 'published', $expectedVersion, trim($actorUid));
    }

    /**
     * Z50: BQ-Durchlauf löschen. Entscheidungsregel anhand des Enddatums:
     * - endsOn < heute (vergangener/historischer Run) => Archiv: nur deleted_at
     *   setzen — Datensatz, Modul-Platzierungen und Anmeldungen bleiben erhalten.
     * - endsOn >= heute (zukünftiger/aktueller Run) => totale Löschung:
     *   Run + Modul-Platzierungen werden entfernt.
     * Unbekannter Run => DomainException (Controller mappt auf 404). Idempotent:
     * erneutes Löschen eines bereits archivierten Runs liefert changed=false.
     *
     * @return array{mode:'archived'|'deleted',changed:bool,run?:array<string,mixed>}
     */
    public function deleteRun(RunStore $store, int $runId, string $actorUid, ?string $today = null): array {
        $actorUid = trim($actorUid);
        if ($actorUid === '') {
            throw new DomainException('Das Löschen eines BQ-Durchlaufs benötigt eine handelnde Person.');
        }
        $run = $store->runIncludingArchived($runId);
        if ($run === null) {
            throw new DomainException('Der BQ-Durchlauf wurde nicht gefunden.');
        }
        $today ??= (new DateTimeImmutable('today'))->format('Y-m-d');
        $archive = $this->date((string)($run['endsOn'] ?? ''))->format('Y-m-d') < $today;
        $result = $store->deleteRun($runId, $archive, $actorUid);
        return [
            'mode' => $result['mode'],
            'changed' => (bool)$result['changed'],
            'run' => $archive ? $store->runIncludingArchived($runId) : null,
        ];
    }

    private function date(string $value): DateTimeImmutable {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if ($date === false || $date->format('Y-m-d') !== $value
            || (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            throw new DomainException('Es wird ein gültiges Datum im Format JJJJ-MM-TT benötigt.');
        }
        return $date;
    }

    /** @return array{0:int,1:int} */
    private function time(string $value): array {
        if (!preg_match('/^(?<hour>[01][0-9]|2[0-3]):(?<minute>[0-5][0-9])$/', $value, $matches)) {
            throw new DomainException('Es wird eine gültige Uhrzeit im Format HH:MM benötigt.');
        }
        return [(int)$matches['hour'], (int)$matches['minute']];
    }

    /** @param array<string,mixed> $run
     * @return array<string,mixed>
     */
    /**
     * Z45.2: Dozent-Zuordnung eines Run-Moduls normalisieren — entweder interne
     * PFK (lecturerId > 0, externer Name wird verworfen) ODER externer Freitext
     * (max. 128 Zeichen).
     *
     * @return array{0:?int,1:?string} [lecturerId, lecturerExternal]
     */
    /** Z46: Haupt-PFK des Runs als Aufloesungsziel fuer 'lead'. */
    private function leadLecturerIdOf(array $run): ?int {
        $lead = (int)($run['leadLecturerId'] ?? 0);
        return $lead > 0 ? $lead : null;
    }

    /**
     * Z46: Dozentinnen-Auswahl als einzelnes Dropdown. Zulaessig: '' (keine,
     * lecturer_mode='none'), 'lead' (Marker, wird auf die Haupt-PFK des Runs
     * aufgeloest) oder die id einer AKTIVEN EXTERNEN Dozentin
     * (lecturer_mode='external'). Freitext und interne PFK-ids werden abgelehnt.
     *
     * @return array{0:string,1:?int,2:?string} [lecturerMode, lecturerId, lecturerExternal]
     */
    private function normalizeModuleLecturer(mixed $lecturerId, ?int $leadLecturerId): array {
        $raw = is_scalar($lecturerId) ? trim((string)$lecturerId) : '';
        if ($raw === '') {
            return ['none', null, null];
        }
        if ($raw === 'lead') {
            if ($leadLecturerId === null) {
                throw new DomainException('Es ist noch keine verantwortliche PFK festgelegt.');
            }
            return ['lead', $leadLecturerId, null];
        }
        $id = filter_var($raw, FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            throw new DomainException('Die Dozentinnen-Auswahl ist ungültig.');
        }
        $id = (int)$id;
        if ($this->teaching !== null) {
            $lecturer = $this->teaching->lecturer($id);
            if (($lecturer['kind'] ?? '') !== 'external' || !($lecturer['active'] ?? false)) {
                throw new DomainException('Nur externe Dozentinnen oder die verantwortliche PFK sind wählbar.');
            }
        }
        return ['external', $id, null];
    }

    private function validatedModuleValues(
        array $run,
        string $title,
        int $minutes,
        string $date,
        string $startsAt,
        string $endsAt,
        int $additionalCapacity,
        array $dayTimes = [],
    ): array {
        $title = trim($title);
        if ($title === '' || strlen($title) > 128) {
            throw new DomainException('Das Curriculum-Modul benötigt einen kurzen Titel.');
        }
        if ($minutes < 1 || $minutes > 600) {
            throw new DomainException('Ein Curriculum-Modul muss zwischen 1 und 600 Minuten dauern.');
        }
        if ($additionalCapacity < 0 || $additionalCapacity > self::MAX_ADDITIONAL_CAPACITY) {
            throw new DomainException('Die modulbezogene Zusatzkapazität muss zwischen 0 und 10 liegen.');
        }
        $moduleDate = $this->date($date);
        if ($date < (string)$run['startsOn'] || $date > (string)$run['endsOn']) {
            throw new DomainException('Das Curriculum-Modul muss innerhalb des BQ-Zeitraums liegen.');
        }
        // Z45.1: Samstags-Termine sind zulässig, Sonntage nicht.
        if ((int)$moduleDate->format('N') === 7) {
            throw new DomainException('Curriculum-Module dürfen nicht an einem Sonntag stattfinden.');
        }
        if (trim($startsAt) === '' && trim($endsAt) === '') {
            // Tageszeiten der Curriculum-Vorlage uebernehmen (starts_at/ends_at).
            $slot = CurriculumTemplateService::timesForDay($dayTimes, $minutes);
            $startsAt = $slot['start'];
            $endsAt = $slot['end'];
        }
        [$startHour, $startMinute] = $this->time($startsAt);
        [$endHour, $endMinute] = $this->time($endsAt);
        if (($endHour * 60 + $endMinute) - ($startHour * 60 + $startMinute) !== $minutes) {
            throw new DomainException('Zeitspanne und Moduldauer stimmen nicht überein.');
        }
        return [
            'title' => $title,
            'minutes' => $minutes,
            'date' => $date,
            'startsAt' => $startsAt,
            'endsAt' => $endsAt,
            'additionalCapacity' => $additionalCapacity,
        ];
    }

    private function workdayCount(DateTimeImmutable $start, DateTimeImmutable $end): int {
        $count = 0;
        for ($date = $start; $date <= $end; $date = $date->modify('+1 day')) {
            // Z45.1: Samstage zählen, nur Sonntage nicht (konsistent mit workdaysFrom).
            if ((int)$date->format('N') !== 7) {
                $count++;
            }
        }
        return $count;
    }

    /** @return array{label:string,startsOn:string,endsOn:string,capacity:int} */
    private function validatedRunValues(
        string $label,
        string $startsOn,
        string $endsOn,
        int $capacity,
        PlanningRules $rules,
    ): array {
        $label = trim($label);
        if ($label === '' || strlen($label) > 128) {
            throw new DomainException('Ein BQ-Durchlauf benötigt eine Bezeichnung mit höchstens 128 Zeichen.');
        }
        return ['label' => $label, ...$this->validatedRunSpan($startsOn, $endsOn, $capacity, $rules)];
    }

    /** @return array{startsOn:string,endsOn:string,capacity:int} */
    private function validatedRunSpan(
        string $startsOn,
        string $endsOn,
        int $capacity,
        PlanningRules $rules,
    ): array {
        if ($capacity < 1 || $capacity > self::MAX_CAPACITY) {
            throw new DomainException('Die reguläre BQ-Kapazität muss zwischen 1 und 10 liegen.');
        }
        $start = $this->date($startsOn);
        $end = $this->date($endsOn);
        if ($end < $start) {
            throw new DomainException('Das BQ-Ende darf nicht vor dem Beginn liegen.');
        }
        if ((int)$start->format('N') !== $rules->startWeekday) {
            throw new DomainException('Der BQ-Beginn entspricht nicht dem konfigurierten Startwochentag.');
        }
        if ($this->workdayCount($start, $end) !== $rules->workdayCount) {
            throw new DomainException('Der BQ-Zeitraum entspricht nicht der konfigurierten Anzahl an Arbeitstagen.');
        }
        return ['startsOn' => $startsOn, 'endsOn' => $endsOn, 'capacity' => $capacity];
    }

    /**
     * Z43: Curriculum-Vorlage einem Run zuweisen (Template-Picker im Run-Editor).
     * $template null = „Leere Vorlage“ (Snapshot mit 0 Modulen). Idempotenz über
     * templateAssigned: bereits zugewiesene Runs lehnen eine erneute Wahl ab (422).
     * Der Snapshot wird aus den Modulen der Vorlage gebildet (inkl. Platzierung
     * dayIndex/startsAt/endsAt und Farbe); Platzierungen bleiben Run-eigen.
     *
     * @param array<string,mixed>|null $template Vorlage inkl. modules[] (findByKey)
     * @return array<string,mixed> aktualisierter Run
     */
    public function assignTemplate(
        RunStore $store,
        int $runId,
        ?array $template,
        int $expectedVersion,
        string $actorUid,
    ): array {
        $actorUid = trim($actorUid);
        if ($actorUid === '') {
            throw new DomainException('Die Vorlagen-Zuordnung benötigt eine handelnde Person.');
        }
        $run = null;
        foreach ($store->runs() as $candidate) {
            if ((int)($candidate['id'] ?? 0) === $runId) {
                $run = $candidate;
                break;
            }
        }
        if ($run === null) {
            throw new DomainException('Der BQ-Durchlauf wurde nicht gefunden.');
        }
        if (($run['status'] ?? '') !== 'draft') {
            throw new DomainException('Die Vorlage kann nur im Entwurf zugewiesen werden.');
        }
        if ((int)($run['version'] ?? 0) !== $expectedVersion) {
            throw new DomainException('Der BQ-Durchlauf wurde zwischenzeitlich geändert.');
        }
        if ((int)($run['templateAssigned'] ?? 0) === 1) {
            throw new DomainException('Diesem BQ-Durchlauf ist bereits eine Curriculum-Vorlage zugewiesen.');
        }

        $templateId = $template === null ? null : (int)($template['id'] ?? 0);
        $templateVersion = $template === null ? 0 : (int)($template['version'] ?? 0);
        $snapshot = [];
        foreach ((array)($template['modules'] ?? []) as $module) {
            $dayIndex = isset($module['dayIndex']) ? (int)$module['dayIndex'] : null;
            $snapshot[] = [
                'moduleKey' => (string)($module['moduleKey'] ?? $module['key'] ?? ''),
                'title' => (string)($module['title'] ?? ''),
                'minutes' => (int)($module['minutes'] ?? 0),
                'color' => (string)($module['color'] ?? ''),
                'dayIndex' => $dayIndex,
                'startsAt' => $dayIndex === null ? null : (string)($module['startsAt'] ?? ''),
                'endsAt' => $dayIndex === null ? null : (string)($module['endsAt'] ?? ''),
                'libraryModuleId' => isset($module['moduleId']) ? (int)$module['moduleId'] : null,
                // Z45.2/Z46: Dozent-Zuordnung aus der globalen Bibliothek in den Run-Snapshot kopieren.
                // lead-Marker wird hier auf die Haupt-PFK des Runs aufgeloest (null, wenn noch keine gesetzt).
                'lecturerMode' => $this->snapshotLecturerMode($module),
                'lecturerId' => $this->snapshotLecturerId($module, $run),
                'lecturerExternal' => isset($module['lecturerExternal']) && $module['lecturerExternal'] !== '' ? (string)$module['lecturerExternal'] : null,
            ];
        }
        return $store->assignTemplate($runId, $templateId, $templateVersion, $snapshot, $expectedVersion, $actorUid);
    }

    /**
     * Z46: lecturer_mode der Snapshot-Zeile — expliziter Marker aus der
     * Bibliothek, sonst Legacy-Ableitung (lecturerExternal -> external,
     * lecturerId -> lead, sonst none).
     *
     * @param array<string,mixed> $module
     */
    private function snapshotLecturerMode(array $module): string {
        $mode = trim((string)($module['lecturerMode'] ?? ''));
        if (in_array($mode, ['none', 'lead', 'external'], true)) {
            return $mode;
        }
        if (trim((string)($module['lecturerExternal'] ?? '')) !== '') {
            return 'external';
        }
        return isset($module['lecturerId']) && $module['lecturerId'] !== null && (int)$module['lecturerId'] > 0 ? 'lead' : 'none';
    }

    /**
     * Z46: lecturer_id der Snapshot-Zeile — bei lead-Marker die Haupt-PFK des
     * Runs (null, wenn noch keine zugewiesen), sonst die externe id bzw. null.
     *
     * @param array<string,mixed> $module
     * @param array<string,mixed> $run
     */
    private function snapshotLecturerId(array $module, array $run): ?int {
        if ($this->snapshotLecturerMode($module) === 'lead') {
            return $this->leadLecturerIdOf($run);
        }
        return isset($module['lecturerId']) && $module['lecturerId'] !== null ? (int)$module['lecturerId'] : null;
    }
}
