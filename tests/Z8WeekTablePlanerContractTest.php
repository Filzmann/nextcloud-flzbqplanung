<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use DomainException;
    use OCA\FlzBqPlanning\Contract\CurriculumTemplateStore;
    use OCA\FlzBqPlanning\Exception\ConflictException;
    use OCA\FlzBqPlanning\Service\CurriculumTemplateService;

    /** Minimaler Store-Stub für den Wochenplaner-Vertrag (Z8: startsAt/endsAt). */
    final class Z8MemoryTemplateStore implements CurriculumTemplateStore {
        public array $calls = [];
        public array $value;

        public function __construct() {
            $this->value = [
                'id' => 1,
                'key' => 'central',
                'title' => 'Basisqualifizierung',
                'version' => 7,
                'dayTimes' => ['start' => '08:00', 'end' => '16:00'],
                'modules' => [
                    ['id' => 6, 'moduleKey' => 'm1', 'title' => 'Modul 1', 'minutes' => 90, 'color' => '', 'dayIndex' => 1, 'position' => 0, 'startsAt' => '09:00', 'endsAt' => '10:30'],
                ],
            ];
        }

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
        public function list(): array { return [$this->value]; }
        public function save(string $title, array $modules, int $expectedVersion, string $actorUid): array { $this->value['modules'] = $modules; $this->value['version']++; return $this->value; }

        public function addModule(string $moduleKey, string $title, int $minutes, string $color, ?int $dayIndex, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null, ?int $lecturerId = null, ?string $lecturerExternal = null, ?string $lecturerMode = null): array {
            $this->calls[] = ['addModule', $moduleKey, $dayIndex, $startsAt, $endsAt];
            $id = count($this->value['modules']) + 6;
            $this->value['modules'][] = ['id' => $id, 'moduleKey' => $moduleKey, 'title' => $title, 'minutes' => $minutes, 'color' => $color, 'dayIndex' => $dayIndex, 'startsAt' => $startsAt, 'endsAt' => $endsAt, 'position' => $id];
            $this->value['version']++;
            return $this->value;
        }

        public function moveModule(int $moduleId, ?int $dayIndex, ?int $beforeModuleId, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null): array {
            $this->calls[] = ['moveModule', $moduleId, $dayIndex, $startsAt, $endsAt];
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
            $this->calls[] = ['updateModule', $moduleId, $dayIndex, $startsAt, $endsAt];
            if ($expectedVersion !== null && (int)$this->value['version'] !== $expectedVersion) {
                throw new ConflictException('version_conflict');
            }
            foreach ($this->value['modules'] as $i => $m) {
                if ((int)$m['id'] === $moduleId) {
                    $this->value['modules'][$i]['title'] = $title;
                    $this->value['modules'][$i]['minutes'] = $minutes;
                    $this->value['modules'][$i]['dayIndex'] = $dayIndex;
                    $this->value['modules'][$i]['startsAt'] = $startsAt;
                    $this->value['modules'][$i]['endsAt'] = $endsAt;
                }
            }
            $this->value['version']++;
            return $this->value;
        }

        public function saveTitle(string $title, int $expectedVersion, string $actorUid, ?string $templateKey = null): array {
            if ((int)$this->value['version'] !== $expectedVersion) {
                throw new \OCA\FlzBqPlanning\Exception\ConflictException('version_conflict');
            }
            $this->value['title'] = $title;
            $this->value['version']++;
            return $this->value;
        }

        public function saveDayTimes(array $dayTimes, ?int $expectedVersion, string $actorUid, ?string $templateKey = null): array {
            if ($expectedVersion !== null && (int)$this->value['version'] !== $expectedVersion) {
                throw new ConflictException('version_conflict');
            }
            $this->value['dayTimes'] = $dayTimes;
            $this->value['version']++;
            return $this->value;
        }
    }

    final class Z8WeekTablePlanerContractTest {
        public static function register(): void {
            TestRunner::test('Z8.1 moduleSlot: Snapping aufs 15-Minuten-Raster, endsAt = start + minutes', static function (): void {
                $service = new CurriculumTemplateService();
                $times = $service->defaultDayTimes();
                $slot = $service->moduleSlot(1, '09:07', 90, $times);
                assertSame('09:00', $slot['startsAt'], '09:07 muss auf 09:00 snappen');
                assertSame('10:30', $slot['endsAt'], 'endsAt = startsAt + 90 Min.');
                $slot = $service->moduleSlot(1, '09:52', 45, $times);
                assertSame('09:45', $slot['startsAt'], '09:52 snapped auf 09:45');
                assertSame('10:30', $slot['endsAt']);
            });

            TestRunner::test('Z8.2 moduleSlot: Default Tagesbeginn ohne Startzeit, Pool ohne Zeit', static function (): void {
                $service = new CurriculumTemplateService();
                $times = ['start' => '08:30', 'end' => '16:00'];
                $slot = $service->moduleSlot(1, null, 60, $times);
                assertSame('08:30', $slot['startsAt'], 'ohne startsAt gilt der Tagesbeginn der Vorlage');
                assertSame('09:30', $slot['endsAt']);
                $pool = $service->moduleSlot(null, null, 60, $times);
                assertSame(null, $pool['startsAt'], 'Pool: keine Startzeit');
                assertSame(null, $pool['endsAt']);
            });

            TestRunner::test('Z8.3 moduleSlot: Pool mit Startzeit und ungültiges Format werden abgelehnt', static function (): void {
                $service = new CurriculumTemplateService();
                $times = $service->defaultDayTimes();
                assertThrows(static fn () => $service->moduleSlot(null, '09:00', 60, $times), DomainException::class);
                assertThrows(static fn () => $service->moduleSlot(1, '9:00', 60, $times), DomainException::class);
                assertThrows(static fn () => $service->moduleSlot(1, '25:00', 60, $times), DomainException::class);
            });

            TestRunner::test('Z8.4 addModule mit Wochentag: Default-Startzeit (Tagesbeginn) wird an Store durchgereicht', static function (): void {
                $store = new Z8MemoryTemplateStore();
                $store->value['dayTimes'] = ['start' => '08:15', 'end' => '16:00'];
                $service = new CurriculumTemplateService();
                $service->addModule($store, ['title' => 'Neues Modul', 'minutes' => 60, 'color' => '', 'dayIndex' => 3], 'admin');
                $call = $store->calls[0];
                assertSame('addModule', $call[0]);
                assertSame(3, $call[2], 'dayIndex 3 durchgereicht');
                assertSame('08:15', $call[3], 'startsAt = Tagesbeginn Mittwoch');
                assertSame('09:15', $call[4], 'endsAt = 08:15 + 60 Min.');
            });

            TestRunner::test('Z8.5 moveModule: explizite Startzeit wird gesnappt uebernommen, ohne startsAt bleibt Bestand', static function (): void {
                $store = new Z8MemoryTemplateStore();
                $service = new CurriculumTemplateService();
                $service->moveModule($store, 6, 3, null, 'admin', '10:07');
                $call = $store->calls[0];
                assertSame(3, $call[2]);
                assertSame('10:00', $call[3], '10:07 snapped auf 10:00');
                assertSame('11:30', $call[4], 'endsAt = 10:00 + 90 Min.');
                // Ohne startsAt: bisherige Startzeit (nach erstem Move 10:00) bleibt erhalten
                $service->moveModule($store, 6, 2, null, 'admin');
                $call = $store->calls[1];
                assertSame(2, $call[2]);
                assertSame('10:00', $call[3], 'ohne startsAt bleibt die bisherige Startzeit erhalten');
                // In den Pool: Startzeit wird null
                $service->moveModule($store, 6, null, null, 'admin');
                $call = $store->calls[2];
                assertSame(null, $call[2]);
                assertSame(null, $call[3], 'Pool: startsAt null');
            });

            TestRunner::test('Z8.6 updateModule: startsAt aenderbar, 409 bei Versionskonflikt, Pool loescht Zeit', static function (): void {
                $store = new Z8MemoryTemplateStore();
                $service = new CurriculumTemplateService();
                $service->updateModule($store, 6, ['title' => 'Modul 1', 'minutes' => 90, 'color' => '', 'dayIndex' => 1, 'startsAt' => '11:20', 'expectedVersion' => 7], 'admin');
                $call = $store->calls[0];
                assertSame('11:15', $call[3], '11:20 snapped auf 11:15');
                assertSame('12:45', $call[4]);
                assertThrows(static function () use ($store, $service): void {
                    $service->updateModule($store, 6, ['title' => 'Modul 1', 'minutes' => 90, 'color' => '', 'dayIndex' => 1, 'expectedVersion' => 999], 'admin');
                }, ConflictException::class);
                $service->updateModule($store, 6, ['title' => 'Modul 1', 'minutes' => 90, 'color' => '', 'dayIndex' => null, 'expectedVersion' => 8], 'admin');
                $call = $store->calls[2];
                assertSame(null, $call[2], 'dayIndex null (Pool)');
                assertSame(null, $call[3], 'Pool: startsAt null');
            });

            TestRunner::test('Z8.7 Vertrag: Store/Repository/Controller/Migration mit startsAt/endsAt', static function (): void {
                foreach (['addModule', 'moveModule', 'updateModule'] as $method) {
                    $ref = new \ReflectionMethod(CurriculumTemplateStore::class, $method);
                    $names = array_map(static fn ($p) => $p->getName(), $ref->getParameters());
                    assertTrue(in_array('startsAt', $names, true), "CurriculumTemplateStore::$method ohne startsAt");
                    $refRepo = new \ReflectionMethod(\OCA\FlzBqPlanning\Repository\CurriculumTemplateRepository::class, $method);
                    $namesRepo = array_map(static fn ($p) => $p->getName(), $refRepo->getParameters());
                    assertTrue(in_array('startsAt', $namesRepo, true), "Repository::$method ohne startsAt");
                }
                $refMove = new \ReflectionMethod(\OCA\FlzBqPlanning\Controller\CurriculumTemplateController::class, 'moveModule');
                $names = array_map(static fn ($p) => $p->getName(), $refMove->getParameters());
                assertTrue(in_array('startsAt', $names, true), 'Controller::moveModule ohne startsAt-Parameter');
                $migration = file_get_contents(dirname(__DIR__) . '/lib/Migration/Version000010Date202612230001.php');
                assertTrue(str_contains($migration, "starts_at"), 'Migration ohne starts_at');
                assertTrue(str_contains($migration, "ends_at"), 'Migration ohne ends_at');
                assertTrue(str_contains($migration, "flz_bq_template_modules"), 'Migration ohne Tabelle flz_bq_template_modules');
            });
        }
    }

    Z8WeekTablePlanerContractTest::register();
}
