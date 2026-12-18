<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use DomainException;
    use OCA\FlzBqPlanning\Contract\CurriculumTemplateStore;
    use OCA\FlzBqPlanning\Contract\RunStore;
    use OCA\FlzBqPlanning\Domain\Scheduling\PlanningRules;
    use OCA\FlzBqPlanning\Service\CurriculumTemplateService;
    use OCA\FlzBqPlanning\Service\RunService;

    /** Minimaler RunStore-Stub (MemoryRunStore aus tests/Service laedt erst nach den Top-Level-Tests). */
    final class Z7RunStore implements RunStore {
        public array $runRows = [];
        public array $moduleRows = [];
        public function createRun(array $run): int { return 1; }
        public function updateRun(int $runId, array $run, int $expectedVersion, string $actorUid): array { return $run; }
        public function runs(): array { return array_values($this->runRows); }
        public function run(int $runId): array { return $this->runRows[$runId]; }
        public function addModule(int $runId, array $module, int $expectedVersion, string $actorUid): int {
            $id = count($this->moduleRows) + 1;
            $this->moduleRows[$id] = ['id' => $id, 'runId' => $runId, 'version' => 1] + $module;
            return $id;
        }
        public function updateModule(int $runId, int $moduleId, array $module, int $expectedRunVersion, int $expectedModuleVersion, string $actorUid): array {
            $this->moduleRows[$moduleId] = array_replace($this->moduleRows[$moduleId], $module);
            return $this->moduleRows[$moduleId];
        }
        public function modules(int $runId): array {
            return array_values(array_filter($this->moduleRows, static fn (array $m): bool => $m['runId'] === $runId));
        }
        public function reorderModules(int $runId, array $orderedModuleIds, int $expectedVersion, string $actorUid): array { return []; }
    public function placeModule(
        int $runId,
        int $moduleId,
        ?int $dayIndex,
        string $date,
        string $startsAt,
        string $endsAt,
        int $expectedRunVersion,
        int $expectedModuleVersion,
        string $actorUid,
    ): array { return []; }

        public function changeStatus(int $runId, string $from, string $to, int $expectedVersion, string $actorUid): array { return $this->runRows[$runId]; }

        public function assignTemplate(
            int $runId,
            ?int $templateId,
            int $templateVersion,
            array $modules,
            int $expectedVersion,
            string $actorUid,
        ): array { return $this->runRows[$runId]; }

        public function deleteModule(int $runId, int $moduleId, int $expectedRunVersion, string $actorUid): array { return $this->runRows[$runId]; }
        public function deleteRun(int $runId, bool $archive, string $actorUid): array { return ['mode' => $archive ? 'archived' : 'deleted', 'changed' => true]; }
        public function runIncludingArchived(int $runId): ?array { return $this->runRows[$runId] ?? null; }
    }

    /**
     * Settings-/Planer-Anpassungen (Simon-Freigabe):
     * 1) startWeekday konfigurierbar bis Samstag (nicht hart auf Mo-Fr geklemmt).
     * 2) Tages-Uhrzeiten pro Wochentag in der Vorlage (weekday_times, Migration,
     *    Validierung HH:MM + Ende > Beginn, time-Inputs im Planer, Uebernahme in
     *    starts_at/ends_at beim Terminieren von Modulen).
     * 3) Planer orientiert sich an flzcalendar-Mustern (Tageskopf mit Zeitanzeige)
     *    und nutzt das flz_shared-Bundle — ohne Cross-App-Zugriff auf flzcalendar-Assets.
     */

    TestRunner::test('Z7.1 PlanningRules: Start Samstag (6) erlaubt, Sonntag (7) abgelehnt', static function (): void {
        $rules = new PlanningRules(10, 6, [1, 3, 4]);
        assertSame(6, $rules->startWeekday, 'startWeekday=6 muss erlaubt sein');
        assertThrows(static fn () => new PlanningRules(7, 7, [1]), DomainException::class);
        assertThrows(static fn () => new PlanningRules(7, 0, [1]), DomainException::class);
    });

    TestRunner::test('Z7.1 Template: PlanerStartWeekday nicht mehr auf 1-5 geklemmt, Settings-Select mit Samstag', static function (): void {
        $tpl = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
        assertTrue(!str_contains($tpl, 'min(5, (int)($settings[\'startWeekday\']'), 'planerStartWeekday darf nicht mehr auf min(5,...) geklemmt sein');
        assertTrue(str_contains($tpl, 'min(6, (int)($settings[\'startWeekday\']'), 'planerStartWeekday klemmt auf 1-6 (Samstag erlaubt)');
        assertTrue(preg_match('/\$weekdayNames\s*=\s*\[[^\]]*6\s*=>\s*\$l->t\(\'Samstag\'\)/s', $tpl) === 1, 'Settings-Select braucht Samstag (6) als Option (l10n via $l->t)');
    });

    TestRunner::test('Z7.2 Migration: day_start/day_end auf flz_bq_templates additiv + idempotent (Z11), weekday_times bleibt Altbestand', static function (): void {
        $root = dirname(__DIR__);
        $found = null;
        foreach (glob($root . '/lib/Migration/Version*.php') ?: [] as $file) {
            $src = (string)file_get_contents($file);
            if (str_contains($src, "'day_start'")) {
                $found = $src;
                break;
            }
        }
        assertTrue($found !== null, 'Migration mit day_start/day_end existiert');
        assertTrue(str_contains($found, "hasColumn('day_start')"), 'day_start idempotent guarded');
        assertTrue(str_contains($found, "'flz_bq_templates'"), 'flz_bq_templates Tabelle adressiert');
    });

    TestRunner::test('Z7.2 RunService: leere startsAt/endsAt uebernehmen zentrale Tageszeiten der Vorlage (starts_at/ends_at)', static function (): void {
        $store = new Z7RunStore();
        $store->runRows[1] = ['id' => 1, 'status' => 'draft', 'version' => 1, 'startsOn' => '2026-09-07', 'endsOn' => '2026-09-18'];
        $service = new RunService();
        $dayTimes = ['start' => '08:30', 'end' => '16:00'];
        $id = $service->addModule($store, 1, 'm1', 'Modul 1', 90, '2026-09-07', '', '', 0, 1, 'planner', $dayTimes);
        $module = $store->moduleRows[$id];
        assertSame('08:30', $module['startsAt'], 'starts_at aus zentraler Tageszeit');
        assertSame('10:00', $module['endsAt'], 'ends_at = Beginn + 90 Min.');
    });

    TestRunner::test('Z7.3 Template/JS: zentrale Tageszeiten-Eingabe im Planer-Kopf (data-planer-day-time), Shared.ui.Notice + PUT day-times', static function (): void {
        $tpl = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
        assertTrue(str_contains($tpl, 'data-planer-day-time="start"'), 'zentraler time-Input Beginn fehlt');
        assertTrue(str_contains($tpl, 'data-planer-day-time="end"'), 'zentraler time-Input Ende fehlt');
        assertTrue(!str_contains($tpl, 'data-planer-time="'), 'keine per-Tag time-Inputs mehr');
        assertTrue(str_contains($tpl, 'bq-planer-day-times'), 'Planer-Kopf mit zentraler Zeitanzeige fehlt');

        $css = (string)file_get_contents(dirname(__DIR__) . '/css/style.css');
        assertTrue(str_contains($css, '.bq-planer-day-times'), 'CSS fuer zentrale Zeitanzeige fehlt');

        $js = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
        assertTrue(str_contains($js, 'data-planer-day-time'), 'main.js ohne Handler fuer zentrale Tageszeiten');
        assertTrue(str_contains($js, 'day-times'), 'main.js ohne PUT auf day-times');
        assertTrue(!str_contains($js, 'weekday-times'), 'main.js darf nicht mehr auf weekday-times schreiben');
        assertTrue(str_contains($js, 'Shared.ui.Notice') || str_contains($js, 'Shared.ui'), 'main.js nutzt das flz_shared-Bundle (Shared.ui) fuer Feedback');
        assertTrue(!str_contains($js, 'FlzCalendar'), 'kein direkter Cross-App-Zugriff auf flzcalendar-Assets');
    });
}
