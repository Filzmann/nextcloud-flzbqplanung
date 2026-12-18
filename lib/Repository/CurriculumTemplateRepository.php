<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Repository;

use DateTimeInterface;
use DomainException;
use OCA\FlzBqPlanning\Contract\CurriculumTemplateStore;
use OCA\FlzBqPlanning\Exception\ConflictException;
use OCA\FlzBqPlanning\Service\CurriculumTemplateService;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IAppConfig;
use OCP\IDBConnection;
use Throwable;

final class CurriculumTemplateRepository implements CurriculumTemplateStore {
    public const CENTRAL_KEY = 'central';

    public function __construct(
        private IDBConnection $db,
        private ITimeFactory $clock,
        private IAppConfig $appConfig,
    ) {
    }

    public function current(): ?array {
        return $this->findByKey(self::CENTRAL_KEY);
    }

    /**
     * Z17: Vorlage anhand ihres Schluessels laden (Vorlagen-Dropdown im Vorlagen-Tab).
     */
    public function findByKey(string $key): ?array {
        $qb = $this->db->getQueryBuilder();
        $result = $qb->select('*')
            ->from('flz_bq_templates')
            ->where($qb->expr()->eq('template_key', $qb->createNamedParameter($key)))
            ->executeQuery();
        try {
            $row = $result->fetchAssociative();
        } finally {
            $result->closeCursor();
        }
        if ($row === false) {
            return null;
        }
        $templateId = (int)$row['id'];
        return [
            'id' => $templateId,
            'key' => (string)$row['template_key'],
            'title' => (string)$row['title'],
            'version' => (int)$row['version'],
            'dayTimes' => $this->decodeDayTimes($row),
            // Z30: Pool-Module (global, in dieser Vorlage nicht platziert) mit
            // dayIndex null anhaengen — Client rendert sie als Pool-Chips, das
            // Template filtert Blöcke ueber dayIndex.
            'modules' => array_merge($this->modules($templateId), $this->poolModules($templateId)),
        ];
    }

    /**
     * Zentrale Tageszeiten der Vorlage lesen (day_start/day_end, HH:MM).
     * Fallback fuer Altbestand ohne day_start/day_end: fruehester Beginn und
     * spaetestes Ende aus weekday_times (JSON, pro Tag) als ein zentrales Paar.
     * Default 08:00-16:00.
     *
     * @param array<string,mixed> $row
     * @return array{start:string,end:string}
     */
    private function decodeDayTimes(array $row): array {
        $default = ['start' => CurriculumTemplateService::DEFAULT_DAY_START, 'end' => CurriculumTemplateService::DEFAULT_DAY_END];
        $start = isset($row['day_start']) ? (string)$row['day_start'] : '';
        $end = isset($row['day_end']) ? (string)$row['day_end'] : '';
        if (preg_match('/^\d{2}:\d{2}$/', $start) === 1 && preg_match('/^\d{2}:\d{2}$/', $end) === 1) {
            return ['start' => $start, 'end' => $end];
        }
        $perDay = $this->decodeWeekdayTimes($row['weekday_times'] ?? null);
        $starts = [];
        $ends = [];
        foreach ($perDay as $times) {
            $starts[] = $times['start'];
            $ends[] = $times['end'];
        }
        if ($starts === []) {
            return $default;
        }
        return ['start' => min($starts), 'end' => max($ends)];
    }

    /** @return array<int,array{start:string,end:string}> */
    private function decodeWeekdayTimes(mixed $raw): array {
        $defaults = [];
        for ($day = 1; $day <= 6; $day++) {
            $defaults[$day] = ['start' => CurriculumTemplateService::DEFAULT_DAY_START, 'end' => CurriculumTemplateService::DEFAULT_DAY_END];
        }
        if (!is_string($raw) || trim($raw) === '') {
            return $defaults;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return $defaults;
        }
        foreach ($decoded as $day => $times) {
            $day = filter_var($day, FILTER_VALIDATE_INT);
            if ($day === false || $day < 1 || $day > 6 || !is_array($times)) {
                continue;
            }
            $start = is_string($times['start'] ?? null) ? $times['start'] : null;
            $end = is_string($times['end'] ?? null) ? $times['end'] : null;
            if ($start !== null && $end !== null) {
                $defaults[$day] = ['start' => $start, 'end' => $end];
            }
        }
        return $defaults;
    }

    /** @return list<array{id:int,key:string,title:string,version:int,moduleCount:int}> */
    public function list(): array {
        $qb = $this->db->getQueryBuilder();
        $result = $qb->select('t.id', 't.template_key', 't.title', 't.version')
            ->from('flz_bq_templates', 't')
            ->orderBy('t.id', 'ASC')
            ->executeQuery();
        try {
            $rows = $result->fetchAllAssociative();
        } finally {
            $result->closeCursor();
        }
        $templates = [];
        foreach ($rows as $row) {
            $templateId = (int)$row['id'];
            $count = $this->db->getQueryBuilder();
            $countResult = $count->select($count->func()->count('*', 'module_count'))
                ->from('flz_bq_template_modules')
                ->where($count->expr()->eq('template_id', $count->createNamedParameter($templateId, IQueryBuilder::PARAM_INT)))
                ->executeQuery();
            try {
                $moduleCount = (int)$countResult->fetchOne();
            } finally {
                $countResult->closeCursor();
            }
            $templates[] = [
                'id' => $templateId,
                'key' => (string)$row['template_key'],
                'title' => (string)$row['title'],
                'version' => (int)$row['version'],
                'moduleCount' => $moduleCount,
            ];
        }
        return $templates;
    }

    public function save(string $title, array $modules, int $expectedVersion, string $actorUid): array {
        $this->db->beginTransaction();
        try {
            $now = $this->now();
            $preserved = [];
            if ($expectedVersion === 0) {
                if ($this->current() !== null) {
                    throw new DomainException('Die Curriculum-Vorlage wurde zwischenzeitlich angelegt.');
                }
                $qb = $this->db->getQueryBuilder();
                $qb->insert('flz_bq_templates')->values([
                    'template_key' => $qb->createNamedParameter(self::CENTRAL_KEY),
                    'title' => $qb->createNamedParameter($title),
                    'version' => $qb->createNamedParameter(1, IQueryBuilder::PARAM_INT),
                    'created_by' => $qb->createNamedParameter($actorUid),
                    'created_at' => $qb->createNamedParameter($now),
                    'updated_by' => $qb->createNamedParameter($actorUid),
                    'updated_at' => $qb->createNamedParameter($now),
                ])->executeStatement();
                $templateId = (int)$qb->getLastInsertId();
            } else {
                $qb = $this->db->getQueryBuilder();
                $affected = $qb->update('flz_bq_templates')
                    ->set('title', $qb->createNamedParameter($title))
                    ->set('version', $qb->createFunction('version + 1'))
                    ->set('updated_by', $qb->createNamedParameter($actorUid))
                    ->set('updated_at', $qb->createNamedParameter($now))
                    ->where($qb->expr()->eq('template_key', $qb->createNamedParameter(self::CENTRAL_KEY)))
                    ->andWhere($qb->expr()->eq('version', $qb->createNamedParameter($expectedVersion, IQueryBuilder::PARAM_INT)))
                    ->executeStatement();
                if ($affected !== 1) {
                    throw new DomainException('Die Curriculum-Vorlage wurde zwischenzeitlich geändert.');
                }
                $current = $this->current();
                if ($current === null) {
                    throw new DomainException('Die Curriculum-Vorlage wurde nicht gefunden.');
                }
                $templateId = (int)$current['id'];
                // Vorhandene Modul-Merkmale (Farbe/Wochentag aus dem Planer) pro
                // Modulschlüssel bewahren, damit das Formular-Speichern sie nicht löscht.
                foreach ($current['modules'] as $existingModule) {
                    $preserved[(string)$existingModule['moduleKey']] = $existingModule;
                }
                $delete = $this->db->getQueryBuilder();
                $delete->delete('flz_bq_template_modules')
                    ->where($delete->expr()->eq('template_id', $delete->createNamedParameter($templateId, IQueryBuilder::PARAM_INT)))
                    ->executeStatement();
            }

            foreach ($modules as $position => $module) {
                $keep = $preserved[(string)$module['moduleKey']] ?? [];
                $qb = $this->db->getQueryBuilder();
                $qb->insert('flz_bq_template_modules')->values([
                    'template_id' => $qb->createNamedParameter($templateId, IQueryBuilder::PARAM_INT),
                    'module_key' => $qb->createNamedParameter($module['moduleKey']),
                    'title' => $qb->createNamedParameter($module['title']),
                    'minutes' => $qb->createNamedParameter($module['minutes'], IQueryBuilder::PARAM_INT),
                    'position' => $qb->createNamedParameter($position, IQueryBuilder::PARAM_INT),
                    'color' => $qb->createNamedParameter((string)($keep['color'] ?? '')),
                    'weekday' => $qb->createNamedParameter(isset($keep['weekday']) ? (int)$keep['weekday'] : null, \OCP\DB\QueryBuilder\IQueryBuilder::PARAM_INT),
                ])->executeStatement();
            }
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }

        $saved = $this->current();
        if ($saved === null) {
            throw new DomainException('Die gespeicherte Curriculum-Vorlage wurde nicht gefunden.');
        }
        return $saved;
    }

    /** @return list<array{id:int,moduleKey:string,title:string,minutes:int,position:int,color:string,dayIndex:?int,weekday:?int}> */
    private function modules(int $templateId): array {
        // Z30: Platzierungen (flz_bq_template_modules) LEFT JOIN globale Modul-Bibliothek
        // (flz_bq_module_library) — Titel/Minuten/Farbe kommen vom globalen Modul (Fallback: Altbestand).
        $qb = $this->db->getQueryBuilder();
        $result = $qb->select('tm.id', 'tm.module_id', 'tm.module_key', 'tm.title', 'tm.minutes', 'tm.color', 'tm.position', 'tm.day_index', 'tm.weekday', 'tm.starts_at', 'tm.ends_at', 'gm.module_key AS g_module_key', 'gm.title AS g_title', 'gm.minutes AS g_minutes', 'gm.color AS g_color', 'gm.lecturer_id AS g_lecturer_id', 'gm.lecturer_external AS g_lecturer_external', 'gm.lecturer_mode AS g_lecturer_mode')
            ->from('flz_bq_template_modules', 'tm')
            ->leftJoin('tm', 'flz_bq_module_library', 'gm', $qb->expr()->eq('gm.id', 'tm.module_id'))
            ->where($qb->expr()->eq('tm.template_id', $qb->createNamedParameter($templateId, IQueryBuilder::PARAM_INT)))
            // Z30: Pool-Zeilen (day_index NULL) bleiben in der Liste — das Template
            // filtert Blöcke ueber dayIndex, der Pool kommt separat aus poolModules().
            ->orderBy('tm.position', 'ASC')
            ->addOrderBy('tm.id', 'ASC')
            ->executeQuery();
        try {
            $rows = $result->fetchAllAssociative();
        } finally {
            $result->closeCursor();
        }
        // Zentrale Tageszeiten der Vorlage laden (Fallback fuer Altbestand ohne starts_at).
        $timesQb = $this->db->getQueryBuilder();
        $timesResult = $timesQb->select('day_start', 'day_end', 'weekday_times')
            ->from('flz_bq_templates')
            ->where($timesQb->expr()->eq('id', $timesQb->createNamedParameter($templateId, IQueryBuilder::PARAM_INT)))
            ->executeQuery();
        try {
            $rawTimes = $timesResult->fetchAssociative() ?: [];
        } finally {
            $timesResult->closeCursor();
        }
        $dayTimes = $this->decodeDayTimes(is_array($rawTimes) ? $rawTimes : []);
        return array_map(function (array $row) use ($dayTimes): array {
            $dayIndex = isset($row['day_index']) ? (int)$row['day_index'] : null;
            if ($dayIndex === null && isset($row['weekday'])) {
                // Altbestand ohne day_index: aus weekday ableiten (s. Migration 000012).
                $dayIndex = $this->dayIndexFromWeekday((int)$row['weekday']);
            }
            $minutes = (int)$row['minutes'];
            $startsAt = isset($row['starts_at']) ? (string)$row['starts_at'] : null;
            $endsAt = isset($row['ends_at']) ? (string)$row['ends_at'] : null;
            if ($dayIndex !== null && $startsAt === null) {
                // Altbestand ohne Zeit: Fallback Tagesbeginn laut Vorlage.
                $slot = CurriculumTemplateService::timesForDay($dayTimes, $minutes);
                $startsAt = $slot['start'];
                $endsAt = $slot['end'];
            }
            return [
                'id' => (int)$row['id'],
                // Z30: moduleId = globales Modul (editieren wirkt ueberall), id = Platzierung (pro Vorlage)
                'moduleId' => isset($row['module_id']) && $row['module_id'] !== null ? (int)$row['module_id'] : (int)$row['id'],
                'moduleKey' => (string)($row['g_module_key'] ?? $row['module_key']),
                'title' => (string)($row['g_title'] ?? $row['title']),
                'minutes' => $row['g_minutes'] !== null ? (int)$row['g_minutes'] : $minutes,
                'position' => (int)$row['position'],
                'color' => (string)($row['g_color'] ?? $row['color'] ?? ''),
                'dayIndex' => $dayIndex,
                'weekday' => $dayIndex === null ? null : $this->weekdayFromDayIndex($dayIndex),
                'startsAt' => $startsAt,
                'endsAt' => $endsAt,
                // Z45.2/Z46: Dozent-Zuordnung kommt vom globalen Modul (Vorlage = global)
                'lecturerMode' => (string)($row['g_lecturer_mode'] ?? 'none'),
                'lecturerId' => isset($row['g_lecturer_id']) && $row['g_lecturer_id'] !== null ? (int)$row['g_lecturer_id'] : null,
                'lecturerExternal' => isset($row['g_lecturer_external']) && $row['g_lecturer_external'] !== null && $row['g_lecturer_external'] !== '' ? (string)$row['g_lecturer_external'] : null,
            ];
        }, $rows);
    }

    /** startWeekday aus den Planungs-Settings (Default Freitag=5). */
    private function startWeekday(): int {
        return max(1, min(6, $this->appConfig->getValueInt('flzbqplanung', 'start_weekday', 5)));
    }

    /**
     * Kurstag-Folge ab startWeekday: workdayCount buchbare Tage (workday_count aus
     * den Planungs-Settings), Sonntag (7) wird uebersprungen.
     * @return array<int,int> dayIndex (1-basiert) => weekday (Mo=1..So=7, nie 7)
     */
    private function courseDaySequence(): array {
        $max = max(1, min(30, $this->appConfig->getValueInt('flzbqplanung', 'workday_count', 7)));
        $seq = [];
        $wd = $this->startWeekday();
        $idx = 0;
        while ($idx < $max && count($seq) < 60) {
            if ($wd !== 7) {
                $idx++;
                $seq[$idx] = $wd;
            }
            $wd = $wd % 7 + 1;
        }
        return $seq;
    }

    /** Altbestand: weekday (Mo=1..So=7) -> day_index (1..workdayCount) ueber die Kurstag-Folge; Sonntag -> null. */
    private function dayIndexFromWeekday(int $weekday): ?int {
        if ($weekday < 1 || $weekday > 7) {
            return null;
        }
        // Erster Treffer in der Folge (Kurstag mit diesem Wochentag; Sonntag -> null)
        $dayIndex = array_search($weekday, $this->courseDaySequence(), true);
        return $dayIndex === false ? null : (int)$dayIndex;
    }

    /** day_index -> kanonischer Wochentag (Mo=1..So=7) ueber die Kurstag-Folge inkl. Sonntag-Skip, fuer BC-Feld weekday. */
    private function weekdayFromDayIndex(int $dayIndex): int {
        $seq = $this->courseDaySequence();
        return $seq[$dayIndex] ?? (((($this->startWeekday() - 1 + ($dayIndex - 1)) % 7) + 7) % 7 + 1);
    }

    public function addModule(string $moduleKey, string $title, int $minutes, string $color, ?int $dayIndex, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null, ?int $lecturerId = null, ?string $lecturerExternal = null, ?string $lecturerMode = null): array {
        // Z30: globales Modul in flz_bq_module_library anlegen (erscheint im Pool ALLER
        // Vorlagen), plus Platzierung in der Ziel-Vorlage (dayIndex null = Pool).
        $this->db->beginTransaction();
        try {
            $templateId = $this->templateIdForKey($templateKey);
            $now = $this->now();
            $g = $this->db->getQueryBuilder();
            $g->insert('flz_bq_module_library')->values([
                'module_key' => $g->createNamedParameter($moduleKey),
                'title' => $g->createNamedParameter($title),
                'minutes' => $g->createNamedParameter($minutes, IQueryBuilder::PARAM_INT),
                'color' => $g->createNamedParameter($color),
                // Z45.2/Z46: Dozent-Modus + Zuordnung global in der Bibliothek (lead-Marker ODER externe id)
                'lecturer_mode' => $g->createNamedParameter($lecturerMode ?? 'none'),
                'lecturer_id' => $g->createNamedParameter($lecturerId, $lecturerId === null ? IQueryBuilder::PARAM_NULL : IQueryBuilder::PARAM_INT),
                'lecturer_external' => $g->createNamedParameter($lecturerExternal),
                'created_by' => $g->createNamedParameter($actorUid),
                'created_at' => $g->createNamedParameter($now),
                'updated_by' => $g->createNamedParameter($actorUid),
                'updated_at' => $g->createNamedParameter($now),
            ])->executeStatement();
            $moduleId = (int)$this->db->lastInsertId('flz_bq_module_library');
            if ($dayIndex === null) {
                // Z30: kein Kurstag -> keine Platzierung, Modul landet nur in der
                // globalen Bibliothek und erscheint im Pool ALLER Vorlagen.
                $this->db->commit();
                return $this->requireKey($templateKey);
            }
            $position = $this->db->getQueryBuilder();
            $posResult = $position->select($position->func()->max('position', 'max_pos'))
                ->from('flz_bq_template_modules')
                ->where($position->expr()->eq('template_id', $position->createNamedParameter($templateId, IQueryBuilder::PARAM_INT)))
                ->executeQuery();
            try {
                $maxPos = (int)$posResult->fetchOne();
            } finally {
                $posResult->closeCursor();
            }
            $qb = $this->db->getQueryBuilder();
            $qb->insert('flz_bq_template_modules')->values([
                'template_id' => $qb->createNamedParameter($templateId, IQueryBuilder::PARAM_INT),
                'module_id' => $qb->createNamedParameter($moduleId, IQueryBuilder::PARAM_INT),
                'module_key' => $qb->createNamedParameter($moduleKey),
                'title' => $qb->createNamedParameter($title),
                'minutes' => $qb->createNamedParameter($minutes, IQueryBuilder::PARAM_INT),
                'position' => $qb->createNamedParameter($maxPos + 1, IQueryBuilder::PARAM_INT),
                'color' => $qb->createNamedParameter($color),
                'day_index' => $qb->createNamedParameter($dayIndex, IQueryBuilder::PARAM_INT),
                'starts_at' => $qb->createNamedParameter($startsAt),
                'ends_at' => $qb->createNamedParameter($endsAt),
            ])->executeStatement();
            $this->bumpVersion($templateId, $actorUid);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            if (str_contains((string)$error->getMessage(), 'flz_bq_module_lib_key_uniq')) {
                throw new DomainException('Der Modulschlüssel ist bereits vergeben.');
            }
            throw $error;
        }
        return $this->requireKey($templateKey);
    }

    public function moveModule(int $moduleId, ?int $dayIndex, ?int $beforeModuleId, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null): array {
        $this->db->beginTransaction();
        try {
            $templateId = $this->templateIdForKey($templateKey);
            $module = $this->resolveModuleRow($templateId, $moduleId);
            if ($module === null) {
                throw new DomainException('Das Vorlagenmodul wurde nicht gefunden.');
            }
            $moduleId = (int)$module['id']; // Z30: Platzierungs-ID (bei globaler ID neu angelegt)
            $all = $this->modules($templateId);
            // Ziel-Kurstag setzen und Buckets neu nummerieren: ungeplant (null)
            // zuerst (in bisheriger Reihenfolge), dann Kurstage 1..N aufsteigend.
            $buckets = [null => []];
            foreach ($all as $row) {
                if ((int)$row['id'] === $moduleId) {
                    continue;
                }
                $key = $row['dayIndex'] ?? null;
                $buckets[$key] = $buckets[$key] ?? [];
                $buckets[$key][] = $row;
            }
            $target = ['id' => $moduleId, 'position' => (int)$module['position'], 'dayIndex' => $dayIndex, 'startsAt' => $startsAt, 'endsAt' => $endsAt];
            $bucket = $buckets[$dayIndex ?? null] ?? [];
            if ($beforeModuleId !== null) {
                $inserted = false;
                foreach ($bucket as $i => $row) {
                    if ((int)$row['id'] === $beforeModuleId) {
                        array_splice($bucket, $i, 0, [$target]);
                        $inserted = true;
                        break;
                    }
                }
                if (!$inserted) {
                    $bucket[] = $target;
                }
            } else {
                $bucket[] = $target;
            }
            $buckets[$dayIndex ?? null] = $bucket;
            ksort($buckets, SORT_NUMERIC);
            $position = 0;
            foreach ($buckets as $bucketRows) {
                foreach ($bucketRows as $row) {
                    $isTarget = (int)$row['id'] === $moduleId;
                    $qb = $this->db->getQueryBuilder();
                    $qb->update('flz_bq_template_modules')
                        ->set('position', $qb->createNamedParameter($position, IQueryBuilder::PARAM_INT))
                        ->set('day_index', $qb->createNamedParameter($row['dayIndex'] ?? ($isTarget ? $dayIndex : null), IQueryBuilder::PARAM_INT))
                        ->where($qb->expr()->eq('id', $qb->createNamedParameter((int)$row['id'], IQueryBuilder::PARAM_INT)));
                    if ($isTarget) {
                        $qb->set('starts_at', $qb->createNamedParameter($startsAt))
                            ->set('ends_at', $qb->createNamedParameter($endsAt));
                    }
                    $qb->executeStatement();
                    $position++;
                }
            }
            $this->bumpVersion($templateId, $actorUid);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
        return $this->requireKey($templateKey);
    }

    public function updateModule(int $moduleId, string $title, int $minutes, string $color, ?int $dayIndex, ?int $expectedVersion, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null, ?int $lecturerId = null, ?string $lecturerExternal = null, ?string $lecturerMode = null): array {
        // Z30: Titel/Minuten/Farbe werden am GLOBALEN Modul geaendert (wirken in
        // allen Vorlagen); day_index/starts_at/ends_at bleiben Platzierung der
        // Ziel-Vorlage. Modulschlüssel bleibt stabil.
        $this->db->beginTransaction();
        try {
            $templateId = $this->templateIdForKey($templateKey);
            $module = $this->resolveModuleRow($templateId, $moduleId);
            if ($module === null) {
                throw new DomainException('Das Vorlagenmodul wurde nicht gefunden.');
            }
            $moduleId = (int)$module['id']; // Z30: Platzierungs-ID (bei globaler ID neu angelegt)
            $targetKey = trim((string)$templateKey);
            $current = $targetKey === '' ? $this->current() : $this->findByKey($targetKey);
            if ($expectedVersion !== null) {
                if ($current === null || (int)$current['version'] !== $expectedVersion) {
                    throw new ConflictException('version_conflict');
                }
            }
            $globalId = isset($module['module_id']) && $module['module_id'] !== null ? (int)$module['module_id'] : null;
            if ($globalId !== null) {
                $g = $this->db->getQueryBuilder();
                $g->update('flz_bq_module_library')
                    ->set('title', $g->createNamedParameter($title))
                    ->set('minutes', $g->createNamedParameter($minutes, IQueryBuilder::PARAM_INT))
                    ->set('color', $g->createNamedParameter($color))
                    // Z45.2/Z46: Dozent-Modus + Zuordnung global mitpflegen (lead-Marker ODER externe id)
                    ->set('lecturer_mode', $g->createNamedParameter($lecturerMode ?? 'none'))
                    ->set('lecturer_id', $g->createNamedParameter($lecturerId, $lecturerId === null ? IQueryBuilder::PARAM_NULL : IQueryBuilder::PARAM_INT))
                    ->set('lecturer_external', $g->createNamedParameter($lecturerExternal))
                    ->set('updated_by', $g->createNamedParameter($actorUid))
                    ->set('updated_at', $g->createNamedParameter($this->now()))
                    ->where($g->expr()->eq('id', $g->createNamedParameter($globalId, IQueryBuilder::PARAM_INT)))
                    ->executeStatement();
            }
            $qb = $this->db->getQueryBuilder();
            $qb->update('flz_bq_template_modules')
                ->set('title', $qb->createNamedParameter($title))
                ->set('minutes', $qb->createNamedParameter($minutes, IQueryBuilder::PARAM_INT))
                ->set('color', $qb->createNamedParameter($color))
                ->set('day_index', $qb->createNamedParameter($dayIndex, IQueryBuilder::PARAM_INT))
                ->set('starts_at', $qb->createNamedParameter($startsAt))
                ->set('ends_at', $qb->createNamedParameter($endsAt))
                ->where($qb->expr()->eq('id', $qb->createNamedParameter($moduleId, IQueryBuilder::PARAM_INT)))
                ->executeStatement();
            $this->bumpVersion($templateId, $actorUid);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
        return $this->requireKey($templateKey);
    }

    /**
     * Z30: Pool einer Vorlage — alle globalen Module, die in dieser Vorlage
     * (template_id) noch nicht platziert sind.
     *
     * @return list<array<string,mixed>>
     */
    public function poolModules(int $templateId): array {
        $qb = $this->db->getQueryBuilder();
        $result = $qb->select('m.id', 'm.module_key', 'm.title', 'm.minutes', 'm.color', 'm.lecturer_id', 'm.lecturer_external', 'm.lecturer_mode')
            ->from('flz_bq_module_library', 'm')
            ->leftJoin('m', 'flz_bq_template_modules', 'tm', $qb->expr()->andX(
                $qb->expr()->eq('tm.module_id', 'm.id'),
                $qb->expr()->eq('tm.template_id', $qb->createNamedParameter($templateId, IQueryBuilder::PARAM_INT)),
                $qb->expr()->isNotNull('tm.day_index'),
            ))
            ->where($qb->expr()->isNull('tm.id'))
            ->orderBy('m.title', 'ASC')
            ->addOrderBy('m.id', 'ASC')
            ->executeQuery();
        try {
            $rows = $result->fetchAllAssociative();
        } finally {
            $result->closeCursor();
        }
        return array_map(static fn (array $row): array => [
            'id' => (int)$row['id'],
            'moduleId' => (int)$row['id'],
            'moduleKey' => (string)$row['module_key'],
            'title' => (string)$row['title'],
            'minutes' => (int)$row['minutes'],
            'color' => (string)($row['color'] ?? ''),
            'dayIndex' => null,
            'startsAt' => null,
            'endsAt' => null,
            // Z45.2/Z46: Dozent-Modus + Zuordnung des globalen Moduls mit in den Pool uebernehmen
            'lecturerMode' => (string)($row['lecturer_mode'] ?? 'none'),
            'lecturerId' => $row['lecturer_id'] === null ? null : (int)$row['lecturer_id'],
            'lecturerExternal' => ($row['lecturer_external'] ?? '') === '' ? null : (string)$row['lecturer_external'],
        ], $rows);
    }

    /**
     * Z30: Globales Modul loeschen — entfernt das Modul aus der Bibliothek UND
     * alle Platzierungen in allen Vorlagen. Liefert false, wenn das globale
     * Modul nicht existiert.
     */
    public function deleteModule(int $moduleId, string $actorUid): bool {
        $this->db->beginTransaction();
        try {
            $find = $this->db->getQueryBuilder();
            $res = $find->select('id')->from('flz_bq_module_library')
                ->where($find->expr()->eq('id', $find->createNamedParameter($moduleId, IQueryBuilder::PARAM_INT)))
                ->executeQuery();
            try {
                $exists = $res->fetchOne();
            } finally {
                $res->closeCursor();
            }
            if ($exists === false) {
                $this->db->rollBack();
                return false;
            }
            // betroffene Vorlagen fuer Versions-Bump merken
            $tplQb = $this->db->getQueryBuilder();
            $tplRes = $tplQb->selectDistinct('template_id')
                ->from('flz_bq_template_modules')
                ->where($tplQb->expr()->eq('module_id', $tplQb->createNamedParameter($moduleId, IQueryBuilder::PARAM_INT)))
                ->executeQuery();
            try {
                $tplRows = $tplRes->fetchAllAssociative();
                $affected = array_map('intval', array_column($tplRows, 'template_id'));
            } finally {
                $tplRes->closeCursor();
            }
            $delSlots = $this->db->getQueryBuilder();
            $delSlots->delete('flz_bq_template_modules')
                ->where($delSlots->expr()->eq('module_id', $delSlots->createNamedParameter($moduleId, IQueryBuilder::PARAM_INT)))
                ->executeStatement();
            $del = $this->db->getQueryBuilder();
            $del->delete('flz_bq_module_library')
                ->where($del->expr()->eq('id', $del->createNamedParameter($moduleId, IQueryBuilder::PARAM_INT)))
                ->executeStatement();
            foreach (array_unique($affected) as $tid) {
                $this->bumpVersion($tid, $actorUid);
            }
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
        return true;
    }

    public function saveTitle(string $title, int $expectedVersion, string $actorUid, ?string $templateKey = null): array {
        $this->db->beginTransaction();
        try {
            // Z32: Ziel-Vorlage aus dem Request (templateKey), nicht immer central
            $tpl = $this->requireKey($templateKey);
            $templateId = (int)$tpl['id'];
            if ((int)$tpl['version'] !== $expectedVersion) {
                throw new ConflictException('version_conflict');
            }
            $qb = $this->db->getQueryBuilder();
            $qb->update('flz_bq_templates')
                ->set('title', $qb->createNamedParameter($title))
                ->where($qb->expr()->eq('id', $qb->createNamedParameter($templateId, IQueryBuilder::PARAM_INT)))
                ->executeStatement();
            $this->bumpVersion($templateId, $actorUid);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
        return $this->requireKey($templateKey);
    }

    public function saveDayTimes(array $dayTimes, ?int $expectedVersion, string $actorUid, ?string $templateKey = null): array {
        $this->db->beginTransaction();
        try {
            // Z32: Ziel-Vorlage aus dem Request (templateKey), nicht immer central
            $tpl = $this->requireKey($templateKey);
            $templateId = (int)$tpl['id'];
            if ($expectedVersion !== null) {
                if ((int)$tpl['version'] !== $expectedVersion) {
                    throw new ConflictException('version_conflict');
                }
            }
            $qb = $this->db->getQueryBuilder();
            $qb->update('flz_bq_templates')
                ->set('day_start', $qb->createNamedParameter($dayTimes['start']))
                ->set('day_end', $qb->createNamedParameter($dayTimes['end']))
                ->where($qb->expr()->eq('id', $qb->createNamedParameter($templateId, IQueryBuilder::PARAM_INT)))
                ->executeStatement();
            $this->bumpVersion($templateId, $actorUid);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
        return $this->requireKey($templateKey);
    }

    /**
     * Z30: Vorlagen-ID zum Key aufloesen (null/leer = zentrale Vorlage).
     */
    private function templateIdForKey(?string $templateKey): int {
        $key = trim((string)$templateKey);
        if ($key === '') {
            return $this->centralTemplateId();
        }
        $qb = $this->db->getQueryBuilder();
        $result = $qb->select('id')
            ->from('flz_bq_templates')
            ->where($qb->expr()->eq('template_key', $qb->createNamedParameter($key)))
            ->executeQuery();
        try {
            $id = $result->fetchOne();
        } finally {
            $result->closeCursor();
        }
        if ($id === false) {
            throw new DomainException('Die Curriculum-Vorlage wurde nicht gefunden.');
        }
        return (int)$id;
    }

    private function centralTemplateId(): int {
        $qb = $this->db->getQueryBuilder();
        $result = $qb->select('id')
            ->from('flz_bq_templates')
            ->where($qb->expr()->eq('template_key', $qb->createNamedParameter(self::CENTRAL_KEY)))
            ->executeQuery();
        try {
            $id = $result->fetchOne();
        } finally {
            $result->closeCursor();
        }
        if ($id === false) {
            throw new DomainException('Die Curriculum-Vorlage wurde nicht gefunden.');
        }
        return (int)$id;
    }

    /** @return array<string,mixed>|null */

    /**
     * Z30: id aufloesen — zuerst Platzierung (id + template_id), sonst globale
     * Modul-ID. Liefert null, wenn weder Platzierung noch globales Modul existiert.
     */
    private function resolveModuleRow(int $templateId, int $moduleId): ?array {
        $row = $this->moduleRow($templateId, $moduleId);
        if ($row !== null) {
            return $row;
        }
        // Z30: moduleId kann eine globale Modul-ID sein — vorhandene Platzierung
        // dieser Vorlage fuer dieses globale Modul suchen (unique: template_id+module_key).
        $byModule = $this->db->getQueryBuilder();
        $resByModule = $byModule->select('*')
            ->from('flz_bq_template_modules')
            ->where($byModule->expr()->eq('template_id', $byModule->createNamedParameter($templateId, IQueryBuilder::PARAM_INT)))
            ->andWhere($byModule->expr()->eq('module_id', $byModule->createNamedParameter($moduleId, IQueryBuilder::PARAM_INT)))
            ->executeQuery();
        try {
            $existing = $resByModule->fetchAssociative();
        } finally {
            $resByModule->closeCursor();
        }
        if ($existing !== false) {
            return $existing;
        }
        $qb = $this->db->getQueryBuilder();
        $res = $qb->select('id', 'module_key', 'title', 'minutes', 'color')
            ->from('flz_bq_module_library')
            ->where($qb->expr()->eq('id', $qb->createNamedParameter($moduleId, IQueryBuilder::PARAM_INT)))
            ->executeQuery();
        try {
            $global = $res->fetchAssociative();
        } finally {
            $res->closeCursor();
        }
        if ($global === false) {
            return null;
        }
        // Kein Platz in dieser Vorlage -> Eintrag als unplatziert anlegen, damit
        // update/move daran arbeiten koennen (day_index NULL = Pool).
        $ins = $this->db->getQueryBuilder();
        $ins->insert('flz_bq_template_modules')->values([
            'template_id' => $ins->createNamedParameter($templateId, IQueryBuilder::PARAM_INT),
            'module_id' => $ins->createNamedParameter((int)$global['id'], IQueryBuilder::PARAM_INT),
            'module_key' => $ins->createNamedParameter((string)$global['module_key']),
            'title' => $ins->createNamedParameter((string)$global['title']),
            'minutes' => $ins->createNamedParameter((int)$global['minutes'], IQueryBuilder::PARAM_INT),
            'position' => $ins->createNamedParameter(0, IQueryBuilder::PARAM_INT),
            'color' => $ins->createNamedParameter((string)($global['color'] ?? '')),
            'day_index' => $ins->createNamedParameter(null, IQueryBuilder::PARAM_INT),
        ])->executeStatement();
        return $this->moduleRow($templateId, (int)$this->db->lastInsertId('flz_bq_template_modules'));
    }

    private function moduleRow(int $templateId, int $moduleId): ?array {
        $qb = $this->db->getQueryBuilder();
        $result = $qb->select('*')
            ->from('flz_bq_template_modules')
            ->where($qb->expr()->eq('id', $qb->createNamedParameter($moduleId, IQueryBuilder::PARAM_INT)))
            ->andWhere($qb->expr()->eq('template_id', $qb->createNamedParameter($templateId, IQueryBuilder::PARAM_INT)))
            ->executeQuery();
        try {
            $row = $result->fetchAssociative();
        } finally {
            $result->closeCursor();
        }
        return $row === false ? null : $row;
    }

    private function bumpVersion(int $templateId, string $actorUid): void {
        $qb = $this->db->getQueryBuilder();
        $qb->update('flz_bq_templates')
            ->set('version', $qb->createFunction('version + 1'))
            ->set('updated_by', $qb->createNamedParameter($actorUid))
            ->set('updated_at', $qb->createNamedParameter($this->now()))
            ->where($qb->expr()->eq('id', $qb->createNamedParameter($templateId, IQueryBuilder::PARAM_INT)))
            ->executeStatement();
    }

    /** @return array<string,mixed> */
    private function requireCurrent(): array {
        $current = $this->current();
        if ($current === null) {
            throw new DomainException('Die Curriculum-Vorlage wurde nicht gefunden.');
        }
        return $current;
    }

    /** @return array<string,mixed> */
    private function requireKey(?string $templateKey): array {
        $key = trim((string)$templateKey);
        $tpl = $key === '' ? $this->current() : $this->findByKey($key);
        if ($tpl === null) {
            throw new DomainException('Die Curriculum-Vorlage wurde nicht gefunden.');
        }
        return $tpl;
    }

    /**
     * Z28: Neue, leere Vorlage mit eindeutigem Schluessel anlegen (Version 1, 0 Module).
     *
     * @return array<string,mixed>
     */
    public function create(string $key, string $title, string $actorUid): array {
        if (preg_match('/^[a-z0-9][a-z0-9-]{0,63}$/', $key) !== 1) {
            throw new DomainException('Der Vorlagenschlüssel ist ungültig.');
        }
        $this->db->beginTransaction();
        try {
            $now = $this->now();
            $qb = $this->db->getQueryBuilder();
            $qb->insert('flz_bq_templates')->values([
                'template_key' => $qb->createNamedParameter($key),
                'title' => $qb->createNamedParameter($title),
                'version' => $qb->createNamedParameter(1, IQueryBuilder::PARAM_INT),
                'day_start' => $qb->createNamedParameter(CurriculumTemplateService::DEFAULT_DAY_START),
                'day_end' => $qb->createNamedParameter(CurriculumTemplateService::DEFAULT_DAY_END),
                'created_by' => $qb->createNamedParameter($actorUid),
                'created_at' => $qb->createNamedParameter($now),
                'updated_by' => $qb->createNamedParameter($actorUid),
                'updated_at' => $qb->createNamedParameter($now),
            ])->executeStatement();
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            if (str_contains((string)$error->getMessage(), 'flz_bq_template_key_uniq')) {
                throw new DomainException('Der Vorlagenschlüssel ist bereits vergeben.');
            }
            throw $error;
        }
        $created = $this->findByKey($key);
        if ($created === null) {
            throw new DomainException('Die angelegte Curriculum-Vorlage wurde nicht gefunden.');
        }
        return $created;
    }

    /**
     * Z28: Vorlage samt Modulen loeschen. Die zentrale Vorlage darf nicht
     * geloescht werden; Durchlaeufe behalten ihren eigenen Snapshot.
     */
    public function delete(string $key, string $actorUid): bool {
        if ($key === self::CENTRAL_KEY) {
            throw new DomainException('Die zentrale Curriculum-Vorlage kann nicht gelöscht werden.');
        }
        $this->db->beginTransaction();
        try {
            $qb = $this->db->getQueryBuilder();
            $result = $qb->select('id')
                ->from('flz_bq_templates')
                ->where($qb->expr()->eq('template_key', $qb->createNamedParameter($key)))
                ->executeQuery();
            try {
                $id = $result->fetchOne();
            } finally {
                $result->closeCursor();
            }
            if ($id === false) {
                $this->db->rollBack();
                return false;
            }
            $templateId = (int)$id;
            $delModules = $this->db->getQueryBuilder();
            $delModules->delete('flz_bq_template_modules')
                ->where($delModules->expr()->eq('template_id', $delModules->createNamedParameter($templateId, IQueryBuilder::PARAM_INT)))
                ->executeStatement();
            $del = $this->db->getQueryBuilder();
            $del->delete('flz_bq_templates')
                ->where($del->expr()->eq('template_key', $del->createNamedParameter($key)))
                ->executeStatement();
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
        return true;
    }

    private function now(): string {
        $value = $this->clock->getTime();
        return $value instanceof DateTimeInterface ? $value->format('Y-m-d H:i:s') : gmdate('Y-m-d H:i:s', (int)$value);
    }
}
