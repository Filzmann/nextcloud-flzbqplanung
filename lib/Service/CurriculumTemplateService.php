<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Service;

use DomainException;
use OCA\FlzBqPlanning\Contract\CurriculumTemplateStore;
use OCA\FlzBqPlanning\Contract\TeachingStore;

final class CurriculumTemplateService {
    public const DEFAULT_DAY_START = '08:00';
    public const DEFAULT_DAY_END = '16:00';
    public const DEFAULT_WORKDAY_COUNT = 7;

    public function __construct(
        private readonly ?PlanningSettingsService $settings = null,
        private readonly ?TeachingStore $teaching = null,
    ) {
    }

    /** Typische BQ-Kursdauer in Tagen (aus den Planungs-Settings, Default 7). */
    public function workdayCount(): int {
        $current = $this->settings?->current();
        $count = is_array($current) ? (int)($current['workdayCount'] ?? self::DEFAULT_WORKDAY_COUNT) : self::DEFAULT_WORKDAY_COUNT;
        return max(1, min(30, $count));
    }

    /**
     * Zentrale Default-Tageszeiten der Vorlage: ein Paar gilt fuer alle
     * BQ-Tage Montag (1) bis Samstag (6); Sonntag (7) hat keinen BQ-Tag.
     *
     * @return array{start:string,end:string}
     */
    public function defaultDayTimes(): array {
        return ['start' => self::DEFAULT_DAY_START, 'end' => self::DEFAULT_DAY_END];
    }

    /**
     * Zentrale Tageszeiten der Vorlage normalisieren: ein Paar {start, end}
     * im Format HH:MM mit Ende nach Beginn, gilt fuer alle Tage Mo-Sa.
     *
     * @param mixed $value
     * @return array{start:string,end:string}
     */
    public function normalizeDayTimes(mixed $value): array {
        $input = is_array($value) ? $value : [];
        $start = $this->normalizeTime($input['start'] ?? null);
        $end = $this->normalizeTime($input['end'] ?? null);
        if (self::minutesOfStatic($end) <= self::minutesOfStatic($start)) {
            throw new DomainException('Das Tagesende muss nach dem Tagesbeginn liegen.');
        }
        return ['start' => $start, 'end' => $end];
    }

    /**
     * Zeit-Slot fuer ein Modul an einem BQ-Tag: Beginn aus den zentralen
     * Tageszeiten der Vorlage (Fallback 08:00), Ende = Beginn + Moduldauer.
     * Wird beim Terminieren von Durchlauf-Modulen in starts_at/ends_at uebernommen.
     *
     * @param array{start:string,end:string} $dayTimes
     * @return array{start:string,end:string}
     */
    public static function timesForDay(array $dayTimes, int $minutes): array {
        $start = $dayTimes['start'] ?? self::DEFAULT_DAY_START;
        $startMinutes = self::minutesOfStatic($start);
        $endMinutes = $startMinutes + max(1, $minutes);
        return [
            'start' => $start,
            'end' => sprintf('%02d:%02d', intdiv($endMinutes, 60), $endMinutes % 60),
        ];
    }

    private function normalizeTime(mixed $value): string {
        $time = is_string($value) ? trim($value) : '';
        if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time) !== 1) {
            throw new DomainException('Die Tageszeiten benötigen das Format HH:MM (z. B. 09:00).');
        }
        return $time;
    }

    /**
     * Modul-Uhrzeit normalisieren: null/leer erlaubt (Pool bzw. Default),
     * sonst HH:MM. Wirft DomainException bei anderem Format.
     */
    public function normalizeClock(mixed $value): ?string {
        if ($value === null || trim((string)$value) === '') {
            return null;
        }
        return $this->normalizeTime($value);
    }

    /** Uhrzeit (HH:MM) auf das 15-Minuten-Raster snappen (abrunden). */
    public static function snapQuarterHour(string $time): string {
        $total = self::minutesOfStatic($time);
        $snapped = intdiv($total, 15) * 15;
        return sprintf('%02d:%02d', intdiv($snapped, 60), $snapped % 60);
    }

    /**
     * Slot eines Vorlagen-Moduls berechnen: startsAt auf 15-Minuten-Raster
     * snappen, endsAt = startsAt + minutes. Ohne Wochentag (Pool) sind keine
     * Zeiten erlaubt; ohne explizite Startzeit gilt der Tagesbeginn der
     * Vorlage (Fallback 08:00).
     *
     * @param array{start:string,end:string} $dayTimes
     * @return array{startsAt:?string,endsAt:?string}
     */
    public function moduleSlot(?int $dayIndex, mixed $startsAt, int $minutes, array $dayTimes): array {
        $start = $this->normalizeClock($startsAt);
        if ($dayIndex === null) {
            if ($start !== null) {
                throw new DomainException('Module ohne Wochentag (Pool) dürfen keine Startzeit haben.');
            }
            return ['startsAt' => null, 'endsAt' => null];
        }
        if ($start === null) {
            $start = $dayTimes['start'] ?? self::DEFAULT_DAY_START;
        }
        $start = self::snapQuarterHour($start);
        $endMinutes = self::minutesOfStatic($start) + max(1, $minutes);
        return [
            'startsAt' => $start,
            'endsAt' => sprintf('%02d:%02d', intdiv($endMinutes, 60), $endMinutes % 60),
        ];
    }

    private static function minutesOfStatic(string $time): int {
        [$hour, $minute] = array_map('intval', explode(':', $time));
        return $hour * 60 + $minute;
    }

    /**
     * @param list<array<string,mixed>> $modules
     * @return array<string,mixed>
     */
    public function save(
        CurriculumTemplateStore $store,
        string $title,
        array $modules,
        int $expectedVersion,
        string $actorUid,
    ): array {
        $title = trim($title);
        if ($title === '' || strlen($title) > 128) {
            throw new DomainException('Die Curriculum-Vorlage benötigt einen kurzen Titel.');
        }
        if ($expectedVersion < 0) {
            throw new DomainException('Die Vorlagenversion ist ungültig.');
        }
        $actorUid = trim($actorUid);
        if ($actorUid === '') {
            throw new DomainException('Die Vorlagenbearbeitung benötigt eine handelnde Person.');
        }
        if ($modules === []) {
            throw new DomainException('Die Curriculum-Vorlage benötigt mindestens ein Modul.');
        }

        $validated = [];
        $keys = [];
        foreach ($modules as $module) {
            $moduleKey = trim((string)($module['moduleKey'] ?? ''));
            $moduleTitle = trim((string)($module['title'] ?? ''));
            $minutes = filter_var($module['minutes'] ?? null, FILTER_VALIDATE_INT);
            if (!preg_match('/^[a-z0-9][a-z0-9-]{0,63}$/', $moduleKey)) {
                throw new DomainException('Jedes Vorlagenmodul benötigt einen stabilen Schlüssel.');
            }
            if (isset($keys[$moduleKey])) {
                throw new DomainException('Modulschlüssel müssen innerhalb der Vorlage eindeutig sein.');
            }
            if ($moduleTitle === '' || strlen($moduleTitle) > 128) {
                throw new DomainException('Jedes Vorlagenmodul benötigt einen kurzen Titel.');
            }
            if ($minutes === false || $minutes < 1 || $minutes > 600) {
                throw new DomainException('Ein Vorlagenmodul muss zwischen 1 und 600 Minuten dauern.');
            }
            $keys[$moduleKey] = true;
            $validated[] = ['moduleKey' => $moduleKey, 'title' => $moduleTitle, 'minutes' => $minutes];
        }

        return $store->save($title, $validated, $expectedVersion, $actorUid);
    }

    /**
     * Farbe normalisieren: nur #RRGGBB (case-insensitiv) wird zu #RRGGBB
     * (uppercase) normalisiert, leer bleibt leer. Alles andere -> DomainException.
     */
    public function normalizeColor(string $color): string {
        $color = trim($color);
        if ($color === '') {
            return '';
        }
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $color) !== 1) {
            throw new DomainException('Die Modulfarbe muss ein Hex-Wert #RRGGBB sein.');
        }
        return strtoupper($color);
    }

    /**
     * Konkreten Kurstag validieren: null (ungeplant/Pool) oder 1..workdayCount
     * (Tage ab dem konfigurierten Start-Wochentag). Alles andere wird
     * abgelehnt (DomainException).
     */
    public function normalizeDayIndex(mixed $dayIndex): ?int {
        if ($dayIndex === null || $dayIndex === '') {
            return null;
        }
        $value = filter_var($dayIndex, FILTER_VALIDATE_INT);
        $max = $this->workdayCount();
        if ($value === false || $value < 1 || $value > $max) {
            throw new DomainException(sprintf('Der Kurstag muss zwischen 1 und %s liegen (Kursdauer aus den Planungs-Einstellungen).', $max));
        }
        return $value;
    }

    /** Modulschlüssel aus dem Titel slugifizieren und gegen vorhandene Keys deduplizieren. */
    public function slugifyModuleKey(string $title, array $existingKeys): string {
        $slug = strtolower((string)preg_replace('/[^a-zA-Z0-9]+/', '-', trim($title)));
        $slug = trim((string)preg_replace('/-{2,}/', '-', $slug), '-');
        if ($slug === '' || !preg_match('/^[a-z0-9]/', $slug)) {
            $slug = 'modul-' . $slug;
        }
        $slug = substr($slug, 0, 64);
        if (!preg_match('/^[a-z0-9][a-z0-9-]{0,63}$/', $slug)) {
            $slug = 'modul';
        }
        if (!in_array($slug, $existingKeys, true)) {
            return $slug;
        }
        $suffix = 2;
        while (in_array($slug . '-' . $suffix, $existingKeys, true)) {
            $suffix++;
        }
        return substr($slug . '-' . $suffix, 0, 64);
    }

    /**
     * Z46: Dozentinnen-Auswahl als einzelnes Dropdown. Zulaessig: '' (keine,
     * lecturer_mode='none'), 'lead' (Sammel-Marker "Verantwortliche PFK",
     * lecturer_mode='lead' — keine konkrete Person auf Vorlagen-Ebene) oder die
     * id einer AKTIVEN EXTERNEN Dozentin (lecturer_mode='external'). Freitext und
     * interne PFK-ids werden abgelehnt.
     *
     * @return array{0:string,1:?int,2:?string} [lecturerMode, lecturerId, lecturerExternal]
     */
    private function normalizeLecturer(mixed $lecturerId): array {
        $raw = is_scalar($lecturerId) ? trim((string)$lecturerId) : '';
        if ($raw === '') {
            return ['none', null, null];
        }
        if ($raw === 'lead') {
            return ['lead', null, null];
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

    /**
     * Vorlagen-Planer "Neu": Modul anlegen (Titel, Dauer, Farbe, optionaler
     * Wochentag). Modulschlüssel wird aus dem Titel generiert, wenn leer.
     *
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function addModule(CurriculumTemplateStore $store, array $data, string $actorUid, ?string $templateKey = null): array {
        $actorUid = trim($actorUid);
        if ($actorUid === '') {
            throw new DomainException('Die Vorlagenbearbeitung benötigt eine handelnde Person.');
        }
        $current = $store->current();
        if ($current === null) {
            throw new DomainException('Die Curriculum-Vorlage wurde nicht gefunden.');
        }
        $title = trim((string)($data['title'] ?? ''));
        if ($title === '' || strlen($title) > 128) {
            throw new DomainException('Jedes Vorlagenmodul benötigt einen kurzen Titel.');
        }
        $minutes = filter_var($data['minutes'] ?? null, FILTER_VALIDATE_INT);
        if ($minutes === false || $minutes < 1 || $minutes > 600) {
            throw new DomainException('Ein Vorlagenmodul muss zwischen 1 und 600 Minuten dauern.');
        }
        $color = $this->normalizeColor((string)($data['color'] ?? ''));
        $dayIndex = $this->normalizeDayIndex($data['dayIndex'] ?? ($data['weekday'] ?? null));
        $dayTimes = $this->normalizeDayTimes($current['dayTimes'] ?? $this->defaultDayTimes());
        $slot = $this->moduleSlot($dayIndex, $data['startsAt'] ?? null, $minutes, $dayTimes);
        $existingKeys = array_map(static fn (array $m): string => (string)$m['moduleKey'], $current['modules'] ?? []);
        $moduleKey = trim((string)($data['moduleKey'] ?? ''));
        if ($moduleKey === '') {
            $moduleKey = $this->slugifyModuleKey($title, $existingKeys);
        } elseif (preg_match('/^[a-z0-9][a-z0-9-]{0,63}$/', $moduleKey) !== 1 || in_array($moduleKey, $existingKeys, true)) {
            throw new DomainException('Der Modulschlüssel ist ungültig oder bereits vergeben.');
        }
        [$lecturerMode, $lecturerId, $lecturerExternal] = $this->normalizeLecturer($data['lecturerId'] ?? null);
        return $store->addModule($moduleKey, $title, $minutes, $color, $dayIndex, $actorUid, $slot['startsAt'], $slot['endsAt'], $templateKey, $lecturerId, $lecturerExternal, $lecturerMode);
    }

    /**
     * Modul im Wochenplaner verschieben (Wochentag zuordnen, innerhalb des
     * Tages positionieren).
     *
     * @return array<string,mixed>
     */
    public function moveModule(CurriculumTemplateStore $store, int $moduleId, mixed $dayIndex, ?int $beforeModuleId, string $actorUid, mixed $startsAt = null, ?string $templateKey = null): array {
        $actorUid = trim($actorUid);
        if ($actorUid === '') {
            throw new DomainException('Die Vorlagenbearbeitung benötigt eine handelnde Person.');
        }
        if ($moduleId <= 0) {
            throw new DomainException('Das Vorlagenmodul wurde nicht gefunden.');
        }
        $dayIndex = $this->normalizeDayIndex($dayIndex);
        // Z31: Lookup in der ZIEL-Vorlage (templateKey) — Pool-Chips tragen die
        // globale Modul-ID, die in central als Platzierungs-ID nicht vorkommt.
        $key = trim((string)$templateKey);
        $current = $key === '' ? $store->current() : $store->findByKey($key);
        if ($current === null) {
            throw new DomainException('Die Curriculum-Vorlage wurde nicht gefunden.');
        }
        $existing = null;
        foreach (is_array($current['modules'] ?? null) ? $current['modules'] : [] as $row) {
            if ((int)($row['id'] ?? 0) === $moduleId || (int)($row['moduleId'] ?? 0) === $moduleId) {
                $existing = $row;
                break;
            }
        }
        if ($existing === null) {
            throw new DomainException('Das Vorlagenmodul wurde nicht gefunden.');
        }
        $dayTimes = $this->normalizeDayTimes($current['dayTimes'] ?? $this->defaultDayTimes());
        // Ohne explizite Startzeit bleibt die bisherige Startzeit erhalten;
        // beim Wechsel in einen Tag ohne bisherige Zeit gilt der Tagesbeginn;
        // in den Pool (kein Wochentag) wandert das Modul ohne Zeit.
        $rawStart = $dayIndex === null ? null : ($startsAt !== null ? $startsAt : ($existing['startsAt'] ?? null));
        $slot = $this->moduleSlot($dayIndex, $rawStart, (int)($existing['minutes'] ?? 60), $dayTimes);
        return $store->moveModule($moduleId, $dayIndex, $beforeModuleId, $actorUid, $slot['startsAt'], $slot['endsAt'], $templateKey);
    }

    /**
     * Modultitel/-dauer/-farbe aktualisieren.
     *
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function updateModule(CurriculumTemplateStore $store, int $moduleId, array $data, string $actorUid, ?string $templateKey = null): array {
        $actorUid = trim($actorUid);
        if ($actorUid === '') {
            throw new DomainException('Die Vorlagenbearbeitung benötigt eine handelnde Person.');
        }
        if ($moduleId <= 0) {
            throw new DomainException('Das Vorlagenmodul wurde nicht gefunden.');
        }
        $title = trim((string)($data['title'] ?? ''));
        if ($title === '' || strlen($title) > 128) {
            throw new DomainException('Jedes Vorlagenmodul benötigt einen kurzen Titel.');
        }
        $minutes = filter_var($data['minutes'] ?? null, FILTER_VALIDATE_INT);
        if ($minutes === false || $minutes < 1 || $minutes > 600) {
            throw new DomainException('Ein Vorlagenmodul muss zwischen 1 und 600 Minuten dauern.');
        }
        $color = $this->normalizeColor((string)($data['color'] ?? ''));
        $dayIndex = $this->normalizeDayIndex($data['dayIndex'] ?? ($data['weekday'] ?? null));
        $expectedVersion = isset($data['expectedVersion']) ? (int)$data['expectedVersion'] : null;
        // Z31: Ziel-Vorlage statt immer central
        $uKey = trim((string)$templateKey);
        $current = $uKey === '' ? $store->current() : $store->findByKey($uKey);
        if ($current === null) {
            throw new DomainException('Die Curriculum-Vorlage wurde nicht gefunden.');
        }
        $dayTimes = $this->normalizeDayTimes($current['dayTimes'] ?? $this->defaultDayTimes());
        $existing = null;
        foreach (is_array($current['modules'] ?? null) ? $current['modules'] : [] as $row) {
            if ((int)($row['id'] ?? 0) === $moduleId || (int)($row['moduleId'] ?? 0) === $moduleId) {
                $existing = $row;
                break;
            }
        }
        // Ohne explizite Startzeit im Payload bleibt die bisherige Startzeit
        // erhalten; in den Pool (kein Wochentag) wandert das Modul ohne Zeit.
        $rawStart = $dayIndex === null ? null : (array_key_exists('startsAt', $data) ? $data['startsAt'] : ($existing['startsAt'] ?? null));
        $slot = $this->moduleSlot($dayIndex, $rawStart, $minutes, $dayTimes);
        [$lecturerMode, $lecturerId, $lecturerExternal] = $this->normalizeLecturer($data['lecturerId'] ?? null);
        return $store->updateModule($moduleId, $title, $minutes, $color, $dayIndex, $expectedVersion, $actorUid, $slot['startsAt'], $slot['endsAt'], $templateKey, $lecturerId, $lecturerExternal, $lecturerMode);
    }

    /**
     * Nur die Bezeichnung der zentralen Vorlage umbenennen (Module bleiben
     * unveraendert). Wird fuer das Titelfeld oben im Vorlagen-Tab verwendet.
     *
     * @return array<string,mixed>
     */
    public function rename(CurriculumTemplateStore $store, string $title, int $expectedVersion, string $actorUid, ?string $templateKey = null): array {
        $title = trim($title);
        if ($title === '' || strlen($title) > 128) {
            throw new DomainException('Die Curriculum-Vorlage benötigt einen kurzen Titel.');
        }
        if ($expectedVersion < 0) {
            throw new DomainException('Die Vorlagenversion ist ungültig.');
        }
        $actorUid = trim($actorUid);
        if ($actorUid === '') {
            throw new DomainException('Die Vorlagenbearbeitung benötigt eine handelnde Person.');
        }
        // Z32: Ziel-Vorlage aus dem Request (templateKey), nicht immer central
        $rKey = trim((string)$templateKey);
        $tpl = $rKey === '' ? $store->current() : $store->findByKey($rKey);
        if ($tpl === null) {
            throw new DomainException('Die Curriculum-Vorlage wurde nicht gefunden.');
        }
        return $store->saveTitle($title, $expectedVersion, $actorUid, $rKey === '' ? null : $rKey);
    }

    /**
     * Zentrale Tages-Uhrzeiten der Vorlage speichern (ein Paar start/end gilt
     * fuer alle BQ-Tage Mo-Sa, HH:MM, Ende nach Beginn).
     *
     * @param mixed $data
     * @return array<string,mixed>
     */
    public function saveDayTimes(CurriculumTemplateStore $store, mixed $data, ?int $expectedVersion, string $actorUid, ?string $templateKey = null): array {
        $actorUid = trim($actorUid);
        if ($actorUid === '') {
            throw new DomainException('Die Vorlagenbearbeitung benötigt eine handelnde Person.');
        }
        // Z32: Ziel-Vorlage aus dem Request (templateKey), nicht immer central
        $dKey = trim((string)$templateKey);
        $tpl = $dKey === '' ? $store->current() : $store->findByKey($dKey);
        if ($tpl === null) {
            throw new DomainException('Die Curriculum-Vorlage wurde nicht gefunden.');
        }
        $dayTimes = $this->normalizeDayTimes($data);
        return $store->saveDayTimes($dayTimes, $expectedVersion, $actorUid, $dKey === '' ? null : $dKey);
    }

    /**
     * Z30: Pool einer Vorlage — alle globalen Module, die in dieser Vorlage
     * noch nicht platziert sind.
     *
     * @return list<array<string,mixed>>
     */
    public function poolModules(CurriculumTemplateStore $store, ?string $templateKey, string $actorUid): array {
        $actorUid = trim($actorUid);
        if ($actorUid === '') {
            throw new DomainException('Die Vorlagenbearbeitung benötigt eine handelnde Person.');
        }
        $key = trim((string)$templateKey);
        $tpl = $key === '' ? $store->current() : $store->findByKey($key);
        if ($tpl === null) {
            throw new DomainException('Die Curriculum-Vorlage wurde nicht gefunden.');
        }
        return $store->poolModules((int)($tpl['id'] ?? 0));
    }

    /**
     * Z30: Globales Modul loeschen — entfernt es inkl. aller Platzierungen aus
     * allen Vorlagen. Wirft DomainException, wenn das Modul nicht existiert.
     *
     * @return array<string,mixed>
     */
    public function deleteModule(CurriculumTemplateStore $store, int $moduleId, string $actorUid): array {
        $actorUid = trim($actorUid);
        if ($actorUid === '') {
            throw new DomainException('Die Vorlagenbearbeitung benötigt eine handelnde Person.');
        }
        if ($moduleId <= 0 || !$store->deleteModule($moduleId, $actorUid)) {
            throw new DomainException('Das Modul wurde nicht gefunden.');
        }
        return ['deleted' => true, 'moduleId' => $moduleId];
    }

    /**
     * Z28: Neue (leere) Curriculum-Vorlage anlegen. Default-Titel "Neue
     * Vorlage", bei Kollision hochzaehlen ("Neue Vorlage 2" ...). Der
     * Vorlagenschluessel wird aus dem Titel slugifiziert und bei Kollision
     * mit numerischem Suffix eindeutig gemacht. Version startet bei 1.
     *
     * @return array<string,mixed>
     */
    public function createTemplate(CurriculumTemplateStore $store, string $title, string $actorUid): array {
        $actorUid = trim($actorUid);
        if ($actorUid === '') {
            throw new DomainException('Die Vorlagenbearbeitung benötigt eine handelnde Person.');
        }
        $title = trim($title);
        if ($title === '') {
            $title = 'Neue Vorlage';
        }
        if (strlen($title) > 128) {
            throw new DomainException('Der Vorlagenname darf höchstens 128 Zeichen lang sein.');
        }
        $existing = $store->list();
        $existingTitles = array_map(static fn($t) => (string)($t['title'] ?? ''), $existing);
        $baseTitle = $title;
        $counter = 2;
        while (in_array($title, $existingTitles, true)) {
            $title = $baseTitle . ' ' . $counter;
            $counter++;
        }
        $existingKeys = array_map(static fn($t) => (string)($t['key'] ?? $t['template_key'] ?? ''), $existing);
        $key = $this->slugifyModuleKey($title, $existingKeys);
        return $store->create($key, $title, $actorUid);
    }

    /**
     * Z28: Curriculum-Vorlage loeschen. Die zentrale Default-Vorlage
     * ("central") darf nicht geloescht werden. Bereits angelegte Durchlaeufe
     * behalten ihren Snapshot und bleiben unveraendert.
     *
     * @return array<string,mixed>
     */
    public function deleteTemplate(CurriculumTemplateStore $store, string $key, string $actorUid): array {
        $actorUid = trim($actorUid);
        if ($actorUid === '') {
            throw new DomainException('Die Vorlagenbearbeitung benötigt eine handelnde Person.');
        }
        $key = trim($key);
        if ($key === 'central') {
            throw new DomainException('Die zentrale Curriculum-Vorlage kann nicht gelöscht werden.');
        }
        if ($store->findByKey($key) === null) {
            throw new DomainException('Die Curriculum-Vorlage wurde nicht gefunden.');
        }
        $deleted = $store->delete($key, $actorUid);
        if (!$deleted) {
            throw new DomainException('Die Curriculum-Vorlage wurde nicht gefunden.');
        }
        return ['deleted' => true, 'template_key' => $key];
    }
}
