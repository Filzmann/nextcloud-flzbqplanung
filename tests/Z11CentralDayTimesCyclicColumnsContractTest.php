<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use DomainException;
    use OCA\FlzBqPlanning\Contract\CurriculumTemplateStore;
    use OCA\FlzBqPlanning\Exception\ConflictException;
    use OCA\FlzBqPlanning\Service\CurriculumTemplateService;

    /** Lokaler Memory-Store (glob-Reihenfolge: Z11 laedt vor Z5/Z6/Z8/Z10). */
    final class Z11MemoryTemplateStore implements CurriculumTemplateStore {
        public array $value = [
            'id' => 1,
            'key' => 'central',
            'title' => 'Basisqualifizierung',
            'version' => 7,
            'dayTimes' => ['start' => '08:00', 'end' => '16:00'],
            'modules' => [['id' => 6, 'moduleKey' => 'm1', 'title' => 'Modul 1', 'minutes' => 90, 'dayIndex' => 1, 'startsAt' => '09:00', 'endsAt' => '10:30']],
        ];
        public array $calls = [];
        public function current(): ?array { return $this->value; }
        public function findByKey(string $key): ?array { return (string)$this->value['key'] === $key ? $this->value : null; }

        public function poolModules(int $templateId): array {
            $placed = array_map(static fn($m) => (string)($m['moduleId'] ?? $m['id'] ?? ''), ($this->value ?? [])['modules'] ?? ($this->templates['central']['modules'] ?? []));
            return array_values(array_filter($this->globalModules ?? [], static fn($m) => !in_array((string)$m['id'], $placed, true)));
        }
        public function deleteModule(int $moduleId, string $actorUid): bool {
            if (isset($this->value)) { $this->value['modules'] = array_values(array_filter($this->value['modules'] ?? [], static fn($m) => (int)($m['moduleId'] ?? $m['id']) !== $moduleId)); } elseif (isset($this->templates)) { foreach ($this->templates as $k => $t) { $this->templates[$k]['modules'] = array_values(array_filter($t['modules'] ?? [], static fn($m) => (int)($m['moduleId'] ?? $m['id']) !== $moduleId)); } }
            return true;
        }
        public function create(string $key, string $title, string $actorUid): array {
            $this->value = ['id' => 99, 'key' => $key, 'title' => $title, 'version' => 1, 'dayTimes' => ['start' => '08:00', 'end' => '16:00'], 'modules' => []];
            return $this->value;
        }
        public function delete(string $key, string $actorUid): bool {
            if ((string)$this->value['key'] !== $key) return false;
            $this->value = ['id' => 1, 'key' => 'central', 'title' => 'Basisqualifizierung', 'version' => 7, 'dayTimes' => ['start' => '08:00', 'end' => '16:00'], 'modules' => []];
            return true;
        }
        public function list(): array { return []; }
        public function save(string $title, array $modules, int $expectedVersion, string $actorUid): array { return $this->value; }
        public function addModule(string $moduleKey, string $title, int $minutes, string $color, ?int $dayIndex, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null, ?int $lecturerId = null, ?string $lecturerExternal = null, ?string $lecturerMode = null): array { return $this->value; }
        public function moveModule(int $moduleId, ?int $dayIndex, ?int $beforeModuleId, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null): array { return $this->value; }
        public function updateModule(int $moduleId, string $title, int $minutes, string $color, ?int $dayIndex, ?int $expectedVersion, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null, ?int $lecturerId = null, ?string $lecturerExternal = null, ?string $lecturerMode = null): array { return $this->value; }
        public function saveTitle(string $title, int $expectedVersion, string $actorUid, ?string $templateKey = null): array {
            if ((int)$this->value['version'] !== $expectedVersion) {
                throw new ConflictException('version_conflict');
            }
            $this->value['title'] = $title;
            $this->value['version']++;
            return $this->value;
        }
        public function saveDayTimes(array $dayTimes, ?int $expectedVersion, string $actorUid, ?string $templateKey = null): array {
            $this->calls[] = ['saveDayTimes', $dayTimes, $expectedVersion];
            if ((int)$this->value['version'] !== ($expectedVersion ?? (int)$this->value['version'])) {
                throw new ConflictException('version_conflict');
            }
            $this->value['dayTimes'] = $dayTimes;
            $this->value['version']++;
            return $this->value;
        }
    }

    /**
     * Z11 (Simon): 1) Zentrale Tages-Uhrzeiten (ein Paar start/end fuer alle
     * BQ-Tage Mo-Sa) statt pro-Tag weekday_times; Altbestand-Migration
     * day_start/day_end. 2) Wochentabelle zyklisch ab startWeekday.
     */
    final class Z11CentralDayTimesCyclicColumnsContractTest {
        public static function register(): void {
            TestRunner::test('Z11.1 Service: defaultDayTimes/normalizeDayTimes zentral (HH:MM, Ende > Beginn)', static function (): void {
                $service = new CurriculumTemplateService();
                assertSame(['start' => '08:00', 'end' => '16:00'], $service->defaultDayTimes(), 'Default zentral 08:00-16:00');
                assertSame(['start' => '08:30', 'end' => '17:15'], $service->normalizeDayTimes(['start' => '08:30', 'end' => '17:15']));
                assertThrows(static fn () => $service->normalizeDayTimes(['start' => '9:00', 'end' => '16:00']), DomainException::class, 'Formatbruch');
                assertThrows(static fn () => $service->normalizeDayTimes(['start' => '16:00', 'end' => '09:00']), DomainException::class, 'Ende vor Beginn');
                assertThrows(static fn () => $service->normalizeDayTimes(['start' => '09:00', 'end' => '09:00']), DomainException::class, 'Ende == Beginn');
                assertThrows(static fn () => $service->normalizeDayTimes('08:00'), DomainException::class, 'kein Paar');
            });

            TestRunner::test('Z11.1 Service: timesForDay gilt fuer jeden Tag gleich, Ende = Beginn + Dauer', static function (): void {
                $slot = CurriculumTemplateService::timesForDay(['start' => '08:30', 'end' => '16:00'], 90);
                assertSame('08:30', $slot['start']);
                assertSame('10:00', $slot['end']);
                $fallback = CurriculumTemplateService::timesForDay([], 60);
                assertSame('08:00', $fallback['start'], 'Fallback 08:00');
                assertSame('09:00', $fallback['end']);
            });

            TestRunner::test('Z11.1 Service: saveDayTimes happy path + 409 bei Version-Konflikt', static function (): void {
                $store = new Z11MemoryTemplateStore();
                $service = new CurriculumTemplateService();
                $result = $service->saveDayTimes($store, ['start' => '07:45', 'end' => '15:30'], 7, 'admin');
                assertSame(['start' => '07:45', 'end' => '15:30'], $result['dayTimes'], 'zentrales Paar gespeichert');
                assertSame(8, $result['version'], 'Version erhoeht');
                assertThrows(static fn () => $service->saveDayTimes($store, ['start' => '08:00', 'end' => '16:00'], 7, 'admin'), ConflictException::class, 'alte Version -> 409');
            });

            TestRunner::test('Z11.1 moduleSlot nutzt zentrale Tageszeiten fuer alle Tage (Mo-Sa)', static function (): void {
                $service = new CurriculumTemplateService();
                $dayTimes = ['start' => '08:15', 'end' => '16:00'];
                foreach ([1, 2, 3, 4, 5, 6] as $wd) {
                    $slot = $service->moduleSlot($wd, null, 60, $dayTimes);
                    assertSame('08:15', $slot['startsAt'], "Tag $wd: gleicher zentraler Beginn");
                    assertSame('09:15', $slot['endsAt']);
                }
            });

            TestRunner::test('Z11.2 Migration Z11: day_start/day_end additiv + Datenmigration Altbestand idempotent', static function (): void {
                $src = (string)file_get_contents(dirname(__DIR__) . '/lib/Migration/Version000011Date202612240001.php');
                assertTrue(str_contains($src, "hasColumn('day_start')"), 'day_start guarded');
                assertTrue(str_contains($src, "hasColumn('day_end')"), 'day_end guarded');
                assertTrue(str_contains($src, 'postSchemaChange'), 'Datenmigration in postSchemaChange');
                assertTrue(str_contains($src, "isNull('day_start')"), 'nur unbehandelte Zeilen (idempotent)');
                assertTrue(str_contains($src, 'min($starts)') && str_contains($src, 'max($ends)'), 'zentral = fruehester Beginn / spaetestes Ende');
                assertTrue(str_contains($src, 'weekday_times'), 'Altbestand weekday_times wird gelesen');
            });

            TestRunner::test('Z11.2 Repository: decodeDayTimes liest day_start/day_end, Fallback weekday_times -> zentral min/max', static function (): void {
                $repo = (string)file_get_contents(dirname(__DIR__) . '/lib/Repository/CurriculumTemplateRepository.php');
                assertTrue(str_contains($repo, 'function decodeDayTimes'), 'decodeDayTimes fehlt');
                assertTrue(str_contains($repo, "min(\$starts)") && str_contains($repo, "max(\$ends)"), 'Fallback: fruehester Start / spaetestes Ende');
                assertTrue(str_contains($repo, "'dayTimes' => \$this->decodeDayTimes(\$row)"), 'current() liefert dayTimes');
                assertTrue(str_contains($repo, "->set('day_start'") && str_contains($repo, "->set('day_end'"), 'saveDayTimes schreibt day_start/day_end');
            });

            TestRunner::test('Z11.2 Vertrag: saveDayTimes im Contract + Controller + Route day-times (CSRF, planning)', static function (): void {
                $contract = (string)file_get_contents(dirname(__DIR__) . '/lib/Contract/CurriculumTemplateStore.php');
                assertTrue(str_contains($contract, 'function saveDayTimes(array $dayTimes'), 'Contract saveDayTimes fehlt');
                assertTrue(!str_contains($contract, 'saveWeekdayTimes'), 'saveWeekdayTimes aus dem Contract entfernt');

                $controller = (string)file_get_contents(dirname(__DIR__) . '/lib/Controller/CurriculumTemplateController.php');
                assertTrue(str_contains($controller, 'function saveDayTimes('), 'Controller saveDayTimes fehlt');
                assertTrue(preg_match('/function saveDayTimes\\([^)]*\\?array \\$dayTimes/s', $controller) === 1, 'Controller-Parameter dayTimes fehlt');

                $routes = (string)file_get_contents(dirname(__DIR__) . '/appinfo/routes.php');
                assertTrue(str_contains($routes, '/api/curriculum-template/day-times'), 'Route day-times fehlt');
                assertTrue(!str_contains($routes, 'weekday-times'), 'alte Route weekday-times entfernt');
            });

            TestRunner::test('Z11.3 Template: Spalten ab startWeekday ueber die Kurstag-Folge (Default Fr=5)', static function (): void {
                $tpl = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
                assertTrue(str_contains($tpl, 'foreach ($planerColumns as $col)'), 'Spalten iterieren nicht ueber die Kurstag-Folge $planerColumns');
                assertTrue(!str_contains($tpl, 'foreach ($planerWeekdays as $wdNum'), 'keine starre Mo-So-Reihenfolge mehr');
                assertTrue(!str_contains($tpl, '$planerWeekdayOrder'), 'altes zyklisches $planerWeekdayOrder entfernt');
                // Default startWeekday=5: erste Spalte data-weekday="5"
                assertTrue(str_contains($tpl, 'data-planer-zone data-day-index="<?php p((string)($inSpan ? $dayIndex : \'\')); ?>"'), 'Drop-Zonen tragen day_index (Kurstag)');
            });

            TestRunner::test('Z11.3 Template: zentrale Tageszeiten-Eingabe im Planer-Kopf, keine per-Tag time-Inputs', static function (): void {
                $tpl = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
                assertTrue(str_contains($tpl, 'data-planer-day-time="start"'), 'zentraler Beginn fehlt');
                assertTrue(str_contains($tpl, 'data-planer-day-time="end"'), 'zentrales Ende fehlt');
                assertTrue(!str_contains($tpl, 'data-planer-time="'), 'per-Tag time-Inputs entfernt');
                assertTrue(str_contains($tpl, '$planerDayTimes'), 'zentrales Paar $planerDayTimes fehlt');
                assertTrue(str_contains($tpl, 'intdiv($planerDayStartMin, 60) * 60'), 'Zeitachse leitet sich vom zentralen Beginn ab');
            });

            TestRunner::test('Z11.3 JS: PUT day-times mit zentralem Paar + applyPlanerDayTimes; keine weekday-times', static function (): void {
                $js = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
                assertTrue(str_contains($js, "[data-planer-day-time]"), 'Handler fuer zentrale time-Inputs fehlt');
                assertTrue(str_contains($js, '/api/curriculum-template/day-times'), 'PUT day-times fehlt');
                assertTrue(str_contains($js, 'dayTimes'), 'Payload dayTimes fehlt');
                assertTrue(str_contains($js, 'applyPlanerDayTimes'), 'Achse/Zonen werden nach Save aktualisiert');
                assertTrue(!str_contains($js, 'weekday-times'), 'kein weekday-times mehr in main.js');
                assertTrue(!str_contains($js, 'data-planer-time]'), 'kein per-Tag-Handler mehr');
            });
        }
    }

    Z11CentralDayTimesCyclicColumnsContractTest::register();
}
