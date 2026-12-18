<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use DomainException;
    use OCA\FlzBqPlanning\Contract\RunStore;
    use OCA\FlzBqPlanning\Service\RunService;

    /** Z36.2: eigener In-Memory-RunStore inkl. placeModule (Run-Platzierung day_index/starts_at). */
    final class Z36MemoryRunStore implements RunStore {
        /** @var array<int,array<string,mixed>> */
        public array $runRows = [];
        /** @var array<int,array<string,mixed>> */
        public array $moduleRows = [];

        public function createRun(array $run): int {
            $id = count($this->runRows) + 1;
            $this->runRows[$id] = ['id' => $id, 'version' => 1, 'status' => 'draft'] + $run;
            return $id;
        }

        public function updateRun(int $runId, array $run, int $expectedVersion, string $actorUid): array {
            if (($this->runRows[$runId]['status'] ?? '') !== 'draft'
                || ($this->runRows[$runId]['version'] ?? 0) !== $expectedVersion) {
                throw new DomainException('stale');
            }
            $this->runRows[$runId] = array_replace($this->runRows[$runId], $run);
            $this->runRows[$runId]['version']++;
            return $this->runRows[$runId];
        }

        public function runs(): array {
            return array_values($this->runRows);
        }

        public function run(int $runId): array {
            return $this->runRows[$runId];
        }

        public function addModule(int $runId, array $module, int $expectedVersion, string $actorUid): int {
            if ($this->runRows[$runId]['version'] !== $expectedVersion) {
                throw new DomainException('stale');
            }
            $id = count($this->moduleRows) + 1;
            $this->moduleRows[$id] = ['id' => $id, 'runId' => $runId, 'version' => 1] + $module;
            $this->runRows[$runId]['version']++;
            return $id;
        }

        public function modules(int $runId): array {
            return array_values(array_filter(
                $this->moduleRows,
                static fn (array $module): bool => $module['runId'] === $runId,
            ));
        }

        public function updateModule(
            int $runId,
            int $moduleId,
            array $module,
            int $expectedRunVersion,
            int $expectedModuleVersion,
            string $actorUid,
        ): array {
            if (($this->runRows[$runId]['status'] ?? '') !== 'draft'
                || ($this->runRows[$runId]['version'] ?? 0) !== $expectedRunVersion
                || ($this->moduleRows[$moduleId]['runId'] ?? 0) !== $runId
                || ($this->moduleRows[$moduleId]['version'] ?? 0) !== $expectedModuleVersion) {
                throw new DomainException('stale');
            }
            $this->runRows[$runId]['version']++;
            $this->moduleRows[$moduleId] = array_replace($this->moduleRows[$moduleId], $module);
            $this->moduleRows[$moduleId]['version']++;
            return $this->moduleRows[$moduleId];
        }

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
        ): array {
            if (($this->runRows[$runId]['status'] ?? '') !== 'draft'
                || ($this->runRows[$runId]['version'] ?? 0) !== $expectedRunVersion
                || ($this->moduleRows[$moduleId]['runId'] ?? 0) !== $runId
                || ($this->moduleRows[$moduleId]['version'] ?? 0) !== $expectedModuleVersion) {
                throw new DomainException('stale');
            }
            $this->runRows[$runId]['version']++;
            $this->moduleRows[$moduleId] = array_replace($this->moduleRows[$moduleId], [
                'dayIndex' => $dayIndex,
                'date' => $date,
                'startsAt' => $startsAt,
                'endsAt' => $endsAt,
            ]);
            $this->moduleRows[$moduleId]['version']++;
            return $this->moduleRows[$moduleId];
        }

        public function reorderModules(int $runId, array $orderedModuleIds, int $expectedVersion, string $actorUid): array {
            return $this->modules($runId);
        }

        public function changeStatus(int $runId, string $from, string $to, int $expectedVersion, string $actorUid): array {
            $run = $this->runRows[$runId];
            $run['status'] = $to;
            $run['version']++;
            $this->runRows[$runId] = $run;
            return $run;
        }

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
     * Z36.2: Run-Curriculum-Editor — Platzierung (day_index + starts_at) auf Run-Ebene.
     * day_index zaehlt Kurstage ab Run-Beginn (Sonntage zaehlen nicht), 1..workdayCount.
     * dayIndex null = zurueck in den Pool (ungeplant). Snapshot-Trennung: Aenderungen
     * am Run aendern weder die Curriculum-Vorlage noch die globale Modul-Bibliothek.
     */
    final class Z36RunPlacementContractTest {
        public static function register(): void {
            TestRunner::test('Z36.2a placeModule setzt day_index + starts_at und leitet module_date ab (So wird uebersprungen)', static function (): void {
                $store = new Z36MemoryRunStore();
                // Run startet Freitag 2026-10-02, endet Dienstag 2026-10-13
                $runId = $store->createRun(['label' => 'BQ 2026-10', 'startsOn' => '2026-10-02', 'endsOn' => '2026-10-13', 'capacity' => 10]);
                $moduleId = $store->addModule($runId, [
                    'moduleKey' => 'pflege-1', 'title' => 'Pflege 1', 'minutes' => 300,
                    'date' => '2026-10-02', 'startsAt' => '08:00', 'endsAt' => '13:00',
                    'additionalCapacity' => 0,
                ], 1, 'smoketest');

                $service = new RunService();
                // Kurstag 3 ab Freitag: Fr(1), Sa(2), So uebersprungen, Mo(3) => 2026-10-05
                $updated = $service->placeModule($store, $runId, $moduleId, 3, '09:00', 2, 1, 'smoketest');
                assertSame(3, $updated['dayIndex'] ?? null, 'dayIndex 3 gespeichert');
                assertSame('09:00', $updated['startsAt'] ?? null, 'startsAt gespeichert');
                assertSame('2026-10-05', $updated['date'] ?? null, 'module_date = 3. Kurstag (Montag, Sonntag uebersprungen)');
            });

            TestRunner::test('Z36.2b placeModule mit dayIndex null setzt Modul zurueck in den Pool (ungeplant)', static function (): void {
                $store = new Z36MemoryRunStore();
                $runId = $store->createRun(['label' => 'BQ 2026-10', 'startsOn' => '2026-10-02', 'endsOn' => '2026-10-13', 'capacity' => 10]);
                $moduleId = $store->addModule($runId, [
                    'moduleKey' => 'pflege-1', 'title' => 'Pflege 1', 'minutes' => 300,
                    'date' => '2026-10-02', 'startsAt' => '08:00', 'endsAt' => '13:00',
                    'additionalCapacity' => 0, 'dayIndex' => 1,
                ], 1, 'smoketest');

                $service = new RunService();
                $updated = $service->placeModule($store, $runId, $moduleId, null, '', 2, 1, 'smoketest');
                assertTrue(array_key_exists('dayIndex', $updated) && $updated['dayIndex'] === null, 'dayIndex null = Pool');
            });

            TestRunner::test('Z36.2c placeModule lehnt day_index ausserhalb 1..workdayCount ab', static function (): void {
                $store = new Z36MemoryRunStore();
                $runId = $store->createRun(['label' => 'BQ 2026-10', 'startsOn' => '2026-10-02', 'endsOn' => '2026-10-06', 'capacity' => 10]);
                $moduleId = $store->addModule($runId, [
                    'moduleKey' => 'p1', 'title' => 'P1', 'minutes' => 60,
                    'date' => '2026-10-02', 'startsAt' => '08:00', 'endsAt' => '09:00',
                    'additionalCapacity' => 0,
                ], 1, 'smoketest');
                $service = new RunService();
                // Fr,Sa,Mo,Di,Mi = 5 Kurstage (So 2026-10-04 uebersprungen); dayIndex 6 zuviel
                assertThrows(static function () use ($service, $store, $runId, $moduleId): void {
                    $service->placeModule($store, $runId, $moduleId, 6, '08:00', 2, 1, 'smoketest');
                }, DomainException::class, 'dayIndex > workdayCount muss abgelehnt werden');
                assertThrows(static function () use ($service, $store, $runId, $moduleId): void {
                    $service->placeModule($store, $runId, $moduleId, 0, '08:00', 2, 1, 'smoketest');
                }, DomainException::class, 'dayIndex 0 (ungueltig, Pool ist null) muss abgelehnt werden');
            });

            TestRunner::test('Z36.2d placeModule aendert nur den Run — Snapshot-Trennung (Vorlage/Bibliothek unberuehrt)', static function (): void {
                $store = new Z36MemoryRunStore();
                $runId = $store->createRun(['label' => 'BQ 2026-10', 'startsOn' => '2026-10-02', 'endsOn' => '2026-10-13', 'capacity' => 10]);
                $moduleId = $store->addModule($runId, [
                    'moduleKey' => 'pflege-1', 'title' => 'Pflege 1', 'minutes' => 300,
                    'date' => '2026-10-02', 'startsAt' => '08:00', 'endsAt' => '13:00',
                    'additionalCapacity' => 0,
                ], 1, 'smoketest');
                $before = $store->modules($runId);
                $service = new RunService();
                $service->placeModule($store, $runId, $moduleId, 2, '10:00', 2, 1, 'smoketest');
                $after = $store->modules($runId);
                assertSame('Pflege 1', $after[0]['title'], 'Titel bleibt Run-Snapshot (unveraendert durch Platzierung)');
                assertSame(300, (int)$after[0]['minutes'], 'Minuten bleiben Run-Snapshot');
                assertSame('10:00', $after[0]['startsAt'], 'Startzeit geaendert');
                assertSame(2, $after[0]['dayIndex'] ?? null, 'dayIndex geaendert');
                // Run-Version hochgezaehlt, Modul-Version hochgezaehlt
                assertSame(3, $store->runRows[$runId]['version'], 'Run-Version inkrementiert (1 create + 1 addModule + 1 placeModule)');
                assertSame(2, $store->moduleRows[$moduleId]['version'], 'Modul-Version inkrementiert');
            });

            TestRunner::test('Z36.2e placeModule mit falscher Version -> DomainException (409-Pfad)', static function (): void {
                $store = new Z36MemoryRunStore();
                $runId = $store->createRun(['label' => 'BQ 2026-10', 'startsOn' => '2026-10-02', 'endsOn' => '2026-10-13', 'capacity' => 10]);
                $moduleId = $store->addModule($runId, [
                    'moduleKey' => 'p1', 'title' => 'P1', 'minutes' => 60,
                    'date' => '2026-10-02', 'startsAt' => '08:00', 'endsAt' => '09:00',
                    'additionalCapacity' => 0,
                ], 1, 'smoketest');
                $service = new RunService();
                assertThrows(static function () use ($service, $store, $runId, $moduleId): void {
                    $service->placeModule($store, $runId, $moduleId, 1, '08:00', 99, 1, 'smoketest');
                }, DomainException::class, 'falsche Run-Version muss abgelehnt werden');
            });

            TestRunner::test('Z36.2f Migration Version000014 erweitert flz_bq_modules um day_index + library_module_id (additiv)', static function (): void {
                $migration = (string)file_get_contents(dirname(__DIR__, 2) . '/lib/Migration/Version000014Date202612270001.php');
                assertTrue(str_contains($migration, "'flz_bq_modules'"), 'Migration betrifft flz_bq_modules');
                assertTrue(str_contains($migration, "'day_index'"), 'Migration legt day_index an');
                assertTrue(str_contains($migration, "'library_module_id'"), 'Migration legt library_module_id an');
            });

            TestRunner::test('Z36.2g Route + Controller: PUT /api/runs/{id}/modules/{moduleId}/place vorhanden', static function (): void {
                $routes = (string)file_get_contents(dirname(__DIR__, 2) . '/appinfo/routes.php');
                assertTrue((bool)preg_match('/run#placeModule.*modules\\/\\{moduleId\\}\\/place.*PUT/s', $routes), 'Route placeModule (PUT) registriert');
                $controller = (string)file_get_contents(dirname(__DIR__, 2) . '/lib/Controller/RunController.php');
                assertTrue(str_contains($controller, 'function placeModule'), 'RunController::placeModule implementiert');
                assertTrue(str_contains($controller, 'AuthorizationService::PLANNING'), 'placeModule bleibt planning-geschuetzt (deny by default)');
            });
        }
    }
}

namespace {
    \FlzBqPlanning\Tests\Z36RunPlacementContractTest::register();
}
