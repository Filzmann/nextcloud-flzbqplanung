<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IAppConfig::class)) {
        interface IAppConfig {
            public function getValueInt(string $appId, string $key, int $default): int;
            public function getValueString(string $appId, string $key, string $default): string;
            public function setValueInt(string $appId, string $key, int $value): void;
            public function setValueString(string $appId, string $key, string $value): void;
        }
    }
}

namespace FlzBqPlanning\Tests {
    use DomainException;
    use OCA\FlzBqPlanning\Contract\CurriculumTemplateStore;
    use OCA\FlzBqPlanning\Exception\ConflictException;
    use OCA\FlzBqPlanning\Service\CurriculumTemplateService;
    use OCA\FlzBqPlanning\Service\PlanningSettingsService;
    use OCP\IAppConfig;

    /** Lokaler AppConfig-Stub (MemoryAppConfig aus tests/Service laedt erst spaeter). */
    final class Z12AppConfig implements IAppConfig {
        /** @var array<string,int|string> */
        public array $values = [];
        public function getValueInt(string $appId, string $key, int $default): int {
            return (int)($this->values[$key] ?? $default);
        }
        public function getValueString(string $appId, string $key, string $default): string {
            return (string)($this->values[$key] ?? $default);
        }
        public function setValueInt(string $appId, string $key, int $value): void {
            $this->values[$key] = $value;
        }
        public function setValueString(string $appId, string $key, string $value): void {
            $this->values[$key] = $value;
        }
    }

    /** Lokaler Memory-Store (glob-Reihenfolge: Z12 laedt vor Z5/Z6/Z8/Z10/Z11). */
    final class Z12MemoryTemplateStore implements CurriculumTemplateStore {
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
        public function create(string $key, string $title, string $actorUid): array { $this->value['key'] = $key; $this->value['title'] = $title; $this->value['version'] = 1; return $this->value; }
        public function delete(string $key, string $actorUid): bool { return (string)$this->value['key'] === $key; }
        public function list(): array { return []; }
        public function save(string $title, array $modules, int $expectedVersion, string $actorUid): array { return $this->value; }
        public function addModule(string $moduleKey, string $title, int $minutes, string $color, ?int $dayIndex, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null, ?int $lecturerId = null, ?string $lecturerExternal = null, ?string $lecturerMode = null): array {
            $this->calls[] = ['addModule', $dayIndex, $startsAt, $endsAt];
            $this->value['modules'][] = ['id' => 99, 'moduleKey' => $moduleKey, 'title' => $title, 'minutes' => $minutes, 'color' => $color, 'dayIndex' => $dayIndex, 'startsAt' => $startsAt, 'endsAt' => $endsAt];
            $this->value['version']++;
            return $this->value;
        }
        public function moveModule(int $moduleId, ?int $dayIndex, ?int $beforeModuleId, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null): array {
            $this->calls[] = ['moveModule', $moduleId, $dayIndex, $beforeModuleId, $startsAt, $endsAt];
            foreach ($this->value['modules'] as $i => $m) {
                if ((int)$m['id'] === $moduleId) {
                    $this->value['modules'][$i]['dayIndex'] = $dayIndex;
                    $this->value['modules'][$i]['startsAt'] = $startsAt;
                    $this->value['modules'][$i]['endsAt'] = $endsAt;
                }
            }
            $this->value['version']++;
            return $this->value;
        }
        public function updateModule(int $moduleId, string $title, int $minutes, string $color, ?int $dayIndex, ?int $expectedVersion, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null, ?int $lecturerId = null, ?string $lecturerExternal = null, ?string $lecturerMode = null): array {
            $this->calls[] = ['updateModule', $moduleId, $dayIndex, $expectedVersion];
            if ($expectedVersion !== null && (int)$this->value['version'] !== $expectedVersion) {
                throw new ConflictException('version_conflict');
            }
            foreach ($this->value['modules'] as $i => $m) {
                if ((int)$m['id'] === $moduleId) {
                    $this->value['modules'][$i]['dayIndex'] = $dayIndex;
                }
            }
            $this->value['version']++;
            return $this->value;
        }
        public function saveTitle(string $title, int $expectedVersion, string $actorUid, ?string $templateKey = null): array {
            $this->value['title'] = $title;
            $this->value['version']++;
            return $this->value;
        }
        public function saveDayTimes(array $dayTimes, ?int $expectedVersion, string $actorUid, ?string $templateKey = null): array {
            $this->value['dayTimes'] = $dayTimes;
            $this->value['version']++;
            return $this->value;
        }
    }

    /**
     * Z12 (Simon): Vorlagen-Planer bildet die volle Kursdauer ab (workdayCount
     * Tage ab startWeekday): mehrere Wochenzeilen, Modul-Zuordnung auf den
     * konkreten Kurstag (day_index 1..workdayCount) statt Wochentag.
     */
    final class Z12MultiWeekDayIndexContractTest {
        private static function serviceWithWorkdays(int $workdayCount, int $startWeekday = 5): CurriculumTemplateService {
            $config = new Z12AppConfig();
            $config->values['workday_count'] = $workdayCount;
            $config->values['start_weekday'] = $startWeekday;
            return new CurriculumTemplateService(new PlanningSettingsService($config));
        }

        public static function register(): void {
            TestRunner::test('Z12.1 Service: workdayCount aus den Planungs-Settings (Default 7)', static function (): void {
                assertSame(7, (new CurriculumTemplateService())->workdayCount(), 'Default 7 ohne Settings');
                assertSame(10, self::serviceWithWorkdays(10)->workdayCount(), 'workdayCount=10 aus Settings');
                assertSame(10, self::serviceWithWorkdays(10, 6)->workdayCount());
            });

            TestRunner::test('Z12.1 Service: normalizeDayIndex validiert 1..workdayCount', static function (): void {
                $service = self::serviceWithWorkdays(10);
                assertSame(null, $service->normalizeDayIndex(null), 'null = Pool');
                assertSame(null, $service->normalizeDayIndex(''), 'leer = Pool');
                assertSame(1, $service->normalizeDayIndex(1));
                assertSame(10, $service->normalizeDayIndex('10'), 'oberes Limit inkl.');
                assertThrows(static fn () => $service->normalizeDayIndex(0), DomainException::class, '0 abgelehnt');
                assertThrows(static fn () => $service->normalizeDayIndex(11), DomainException::class, '> workdayCount abgelehnt');
                assertThrows(static fn () => $service->normalizeDayIndex('abc'), DomainException::class, 'kein Int abgelehnt');
                // Default 7: dayIndex 8 abgelehnt
                assertThrows(static fn () => (new CurriculumTemplateService())->normalizeDayIndex(8), DomainException::class);
            });

            TestRunner::test('Z12.1 Service: moveModule/addModule reichen dayIndex an den Store durch (Woche 2 = dayIndex 8..10)', static function (): void {
                $service = self::serviceWithWorkdays(10);
                $store = new Z12MemoryTemplateStore();
                $service->moveModule($store, 6, 8, null, 'admin');
                assertSame(8, $store->calls[0][2], 'dayIndex 8 (Freitag Woche 2) durchgereicht');
                $service->addModule($store, ['title' => 'M2', 'minutes' => 45, 'color' => '', 'dayIndex' => 10], 'admin');
                assertSame(10, $store->calls[1][1], 'dayIndex 10 durchgereicht');
                assertThrows(static fn () => $service->moveModule($store, 6, 11, null, 'admin'), DomainException::class, 'dayIndex 11 > 10 abgelehnt');
            });

            TestRunner::test('Z12.1 Service: moduleSlot mit dayIndex (Pool ohne Zeit, Kurstag mit Tagesbeginn)', static function (): void {
                $service = new CurriculumTemplateService();
                $dayTimes = ['start' => '08:00', 'end' => '16:00'];
                $slot = $service->moduleSlot(8, null, 60, $dayTimes);
                assertSame('08:00', $slot['startsAt'], 'Kurstag 8 nutzt zentralen Tagesbeginn');
                assertSame('09:00', $slot['endsAt']);
                $pool = $service->moduleSlot(null, null, 60, $dayTimes);
                assertSame(null, $pool['startsAt'], 'Pool ohne Zeit');
            });

            TestRunner::test('Z12.2 Migration Z12: day_index additiv + idempotente Ableitung aus weekday (startWeekday Default 5)', static function (): void {
                $src = (string)file_get_contents(dirname(__DIR__) . '/lib/Migration/Version000012Date202612250001.php');
                assertTrue(str_contains($src, "hasColumn('day_index')"), 'day_index guarded');
                assertTrue(str_contains($src, 'postSchemaChange'), 'Datenmigration in postSchemaChange');
                assertTrue(str_contains($src, "isNull('day_index')"), 'nur unbehandelte Zeilen (idempotent)');
                // Ableitung: ((weekday - startWeekday) mod 7) + 1
                assertTrue(str_contains($src, '((($weekday - $startWeekday) % 7) + 7) % 7 + 1'), 'day_index = Position ab startWeekday');
                assertTrue(str_contains($src, "'start_weekday'"), 'startWeekday aus AppConfig gelesen');
                // Beispiel Fr=5 -> 1
                assertTrue(str_contains($src, 'Freitag(5) -> 1'), 'Doku: Freitag -> day_index 1');
            });

            TestRunner::test('Z12.2 Repository: day_index wird geschrieben/gelesen, weekday bleibt lesender BC-Fallback', static function (): void {
                $repo = (string)file_get_contents(dirname(__DIR__) . '/lib/Repository/CurriculumTemplateRepository.php');
                assertTrue(str_contains($repo, "->set('day_index'"), 'Schreibzugriff auf day_index');
                assertTrue(!str_contains($repo, "->set('weekday'"), 'weekday wird nicht mehr beschrieben (Altbestand)');
                assertTrue(str_contains($repo, 'function dayIndexFromWeekday'), 'Fallback weekday -> day_index vorhanden');
                assertTrue(str_contains($repo, 'function courseDaySequence'), 'Kurstag-Folge (Sonntag-Skip) fehlt im Repository');
                assertTrue(str_contains($repo, 'function weekdayFromDayIndex'), 'day_index -> weekday (Folge inkl. Sonntag-Skip) fehlt');
                assertTrue(str_contains($repo, "'dayIndex' => \$dayIndex"), 'modules() liefert dayIndex');
                assertTrue(str_contains($repo, "'weekday' =>"), 'BC-Feld weekday bleibt in der Rueckgabe');
            });

            TestRunner::test('Z12.2 Vertrag: Contract-Methoden arbeiten mit dayIndex', static function (): void {
                $contract = (string)file_get_contents(dirname(__DIR__) . '/lib/Contract/CurriculumTemplateStore.php');
                assertTrue(str_contains($contract, '?int $dayIndex, string $actorUid'), 'addModule mit dayIndex');
                assertTrue(str_contains($contract, 'moveModule(int $moduleId, ?int $dayIndex'), 'moveModule mit dayIndex');
                assertTrue(str_contains($contract, '?int $dayIndex, ?int $expectedVersion'), 'updateModule mit dayIndex');
                $controller = (string)file_get_contents(dirname(__DIR__) . '/lib/Controller/CurriculumTemplateController.php');
                assertTrue(str_contains($controller, 'moveModule(int $moduleId, ?int $dayIndex'), 'Controller moveModule dayIndex');
            });

            TestRunner::test('Z12.3 Template: eine Tabellenzeile, Kurstag day_index 1..workdayCount, Sonntag-Marker ohne day_index', static function (): void {
                $tplFull = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
                // Z43: Assertions gelten fuer den Vorlagen-Planer (Tab templates); Run-Planer stehen in bq-panel-runs
                $tpl = substr($tplFull, (int)strpos($tplFull, 'id="bq-panel-templates"'));
                assertTrue(!str_contains($tpl, '$planerWeekCount'), 'Wochenzeilen (planerWeekCount) sind obsolet');
                assertTrue(!str_contains($tpl, 'for ($weekRow'), 'Wochen-Schleife entfernt');
                assertTrue(substr_count($tpl, 'data-planer-week ') === 1, 'genau eine Wochenzeile');
                assertTrue(str_contains($tpl, 'foreach ($planerColumns as $col)'), 'Spalten ueber Kurstag-Folge');
                assertTrue(str_contains($tpl, '$inSpan = $dayIndex !== null;'), 'Span-Markierung deckt alle Kurstage ab (Marker ausgenommen)');
                assertTrue(str_contains($tpl, 'data-planer-zone data-day-index="<?php p((string)($inSpan ? $dayIndex : \'\')); ?>"'), 'Zonen tragen day_index; Sonntag-Marker leer');
                assertTrue(str_contains($tpl, 'data-workday-count="<?php p((string)$planerWorkdayCount); ?>"'), 'workdayCount im Scroll-Wrapper fuer JS');
                assertTrue(!str_contains($tpl, "Kurstage 1-%s ab %s"), 'Z35: Hinweistext Kurstage 1-N ab Starttag muss entfallen sein');
                assertTrue(str_contains($tpl, 'grid-template-columns: <?php p($planerGridColumns); ?>'), 'inline Grid-Spalten (So schmal) fehlen');
                // Genau eine Zeitachse (Z16: Stundenticks als %-Tops, nicht-linear)
                assertTrue(substr_count($tpl, 'class="bq-planer-time-axis"') === 1 && str_contains($tpl, 'foreach ($planerHourTicks as $planerHourIdx => $hour)'), 'genau eine Zeitachse');
                assertTrue(str_contains($tpl, 'bq-planer-hour-label" style="top: <?php p((string)$planerHourTopPct); ?>%"'), 'Z16: Achsen-Labels mit %-Tops fehlen');
            });

            TestRunner::test('Z12.3 JS: dayIndex-Mapping (Zonen, Payload, Tastatur 1..workdayCount)', static function (): void {
                $js = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
                assertTrue(str_contains($js, 'data-workday-count'), 'workdayCount aus Scroll-Wrapper fehlt');
                assertTrue(str_contains($js, 'const planerDays = Array.from({ length: planerWorkdayCount }'), 'Tastatur-Days 1..workdayCount fehlen');
                assertTrue(str_contains($js, "zone.dataset.dayIndex"), 'zoneOf auf dayIndex fehlt');
                assertTrue(str_contains($js, 'payload = { dayIndex:'), 'Move-Payload dayIndex fehlt');
                assertTrue(str_contains($js, "app.querySelectorAll('[data-planer-week]')"), 'Wochenzeilen muessen gelesen werden');
                assertTrue(!str_contains($js, 'dataset.weekday ||'), 'kein weekday-Mapping mehr in Zonen');
                assertTrue(str_contains($js, "[name=\"dayIndex\"]"), 'Dialog-Submit dayIndex fehlt');
            });
        }
    }

    Z12MultiWeekDayIndexContractTest::register();
}
