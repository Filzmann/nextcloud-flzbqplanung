<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use DomainException;
    use OCA\FlzBqPlanning\Contract\CurriculumTemplateStore;
    use OCA\FlzBqPlanning\Service\CurriculumTemplateService;

    /**
     * Z31 Memory-Store: verhält sich wie das echte Repository — findByKey()
     * liefert Platzierungen + Pool (gefusiont, Pool-Zeilen mit id = globale ID).
     */
    final class Z31MemoryModuleStore implements CurriculumTemplateStore {
        /** @var array<int,array<string,mixed>> globale Module */
        public array $globalModules = [
            1 => ['id' => 1, 'moduleKey' => 'm1', 'title' => 'Modul 1', 'minutes' => 60, 'color' => ''],
            2 => ['id' => 2, 'moduleKey' => 'm2', 'title' => 'Pflege 1', 'minutes' => 300, 'color' => '#4a90d9'],
        ];
        /** @var array<string,array<string,mixed>> */
        public array $templates = [
            // central: Modul 1 ist PLATZIERT (Platzierungs-ID 6, globale ID 1)
            'central' => ['id' => 1, 'key' => 'central', 'title' => 'Central', 'version' => 10, 'dayTimes' => ['start' => '08:00', 'end' => '16:00'], 'placements' => [
                ['id' => 6, 'module_id' => 1, 'title' => 'Modul 1', 'minutes' => 60, 'color' => '', 'day_index' => 2, 'starts_at' => '11:30', 'ends_at' => '12:30'],
            ]],
            // neue Vorlage: noch keine Platzierungen
            'vorlage-b' => ['id' => 2, 'key' => 'vorlage-b', 'title' => 'Neu', 'version' => 1, 'dayTimes' => ['start' => '08:00', 'end' => '16:00'], 'placements' => []],
        ];
        public array $moveCalls = [];
        public int $nextPlacementId = 100;

        public function current(): ?array { return $this->findByKey('central'); }

        public function list(): array {
            return array_map(static fn($t) => ['id' => $t['id'], 'key' => $t['key'], 'title' => $t['title'], 'version' => $t['version'], 'moduleCount' => count($t['placements'])], array_values($this->templates));
        }

        public function findByKey(string $key): ?array {
            $t = $this->templates[$key] ?? null;
            if ($t === null) return null;
            $placed = array_map(fn($p) => [
                'id' => (int)$p['id'], 'moduleId' => (int)$p['module_id'], 'moduleKey' => (string)($this->globalModules[(int)$p['module_id']]['moduleKey'] ?? ''),
                'title' => (string)($this->globalModules[(int)$p['module_id']]['title'] ?? $p['title']), 'minutes' => (int)($this->globalModules[(int)$p['module_id']]['minutes'] ?? $p['minutes']),
                'color' => (string)($this->globalModules[(int)$p['module_id']]['color'] ?? ''), 'dayIndex' => $p['day_index'], 'startsAt' => $p['starts_at'], 'endsAt' => $p['ends_at'],
            ], $t['placements']);
            $placedIds = array_map(static fn($p) => (int)$p['module_id'], $t['placements']);
            $pool = array_values(array_filter(array_map(static fn($g) => [
                'id' => (int)$g['id'], 'moduleId' => (int)$g['id'], 'moduleKey' => (string)$g['moduleKey'], 'title' => (string)$g['title'],
                'minutes' => (int)$g['minutes'], 'color' => (string)$g['color'], 'dayIndex' => null, 'startsAt' => null, 'endsAt' => null,
            ], $this->globalModules), static fn($m) => !in_array((int)$m['moduleId'], $placedIds, true)));
            return ['id' => $t['id'], 'key' => $t['key'], 'title' => $t['title'], 'version' => $t['version'], 'dayTimes' => $t['dayTimes'], 'modules' => array_merge($placed, $pool)];
        }

        public function poolModules(int $templateId): array {
            $t = null;
            foreach ($this->templates as $tpl) { if ((int)$tpl['id'] === $templateId) { $t = $tpl; break; } }
            if ($t === null) return [];
            $placedIds = array_map(static fn($p) => (int)$p['module_id'], $t['placements']);
            return array_values(array_filter($this->globalModules, static fn($g) => !in_array((int)$g['id'], $placedIds, true)));
        }

        public function deleteModule(int $moduleId, string $actorUid): bool {
            if (!isset($this->globalModules[$moduleId])) return false;
            unset($this->globalModules[$moduleId]);
            foreach ($this->templates as $k => $t) {
                $this->templates[$k]['placements'] = array_values(array_filter($t['placements'], static fn($p) => (int)$p['module_id'] !== $moduleId));
            }
            return true;
        }

        public function create(string $key, string $title, string $actorUid): array {
            $tpl = ['id' => 99, 'key' => $key, 'title' => $title, 'version' => 1, 'dayTimes' => ['start' => '08:00', 'end' => '16:00'], 'placements' => []];
            $this->templates[$key] = $tpl;
            return $tpl;
        }
        public function delete(string $key, string $actorUid): bool { unset($this->templates[$key]); return true; }
        public function save(string $title, array $modules, int $expectedVersion, string $actorUid): array { return $this->current(); }

        public function addModule(string $moduleKey, string $title, int $minutes, string $color, ?int $dayIndex, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null, ?int $lecturerId = null, ?string $lecturerExternal = null, ?string $lecturerMode = null): array {
            return $this->findByKey($templateKey ?? 'central');
        }

        public function moveModule(int $moduleId, ?int $dayIndex, ?int $beforeModuleId, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null): array {
            $key = $templateKey ?? 'central';
            $this->moveCalls[] = ['moduleId' => $moduleId, 'dayIndex' => $dayIndex, 'templateKey' => $key, 'startsAt' => $startsAt];
            // globale ID -> Platzierung in der Ziel-Vorlage anlegen (wie resolveModuleRow)
            $found = false;
            foreach ($this->templates[$key]['placements'] as $p) { if ((int)$p['id'] === $moduleId || (int)$p['module_id'] === $moduleId) { $found = true; break; } }
            if (!$found && isset($this->globalModules[$moduleId])) {
                $g = $this->globalModules[$moduleId];
                $this->templates[$key]['placements'][] = ['id' => $this->nextPlacementId++, 'module_id' => $moduleId, 'title' => $g['title'], 'minutes' => $g['minutes'], 'color' => $g['color'], 'day_index' => $dayIndex, 'starts_at' => $startsAt, 'ends_at' => $endsAt];
            } elseif ($found) {
                foreach ($this->templates[$key]['placements'] as $i => $p) {
                    if ((int)$p['id'] === $moduleId || (int)$p['module_id'] === $moduleId) {
                        $this->templates[$key]['placements'][$i]['day_index'] = $dayIndex;
                        $this->templates[$key]['placements'][$i]['starts_at'] = $startsAt;
                    }
                }
            }
            return $this->findByKey($key);
        }

        public function updateModule(int $moduleId, string $title, int $minutes, string $color, ?int $dayIndex, ?int $expectedVersion, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null, ?int $lecturerId = null, ?string $lecturerExternal = null, ?string $lecturerMode = null): array {
            return $this->findByKey($templateKey ?? 'central');
        }

        public function saveTitle(string $title, int $expectedVersion, string $actorUid, ?string $templateKey = null): array { return $this->current(); }
        public function saveDayTimes(array $dayTimes, ?int $expectedVersion, string $actorUid, ?string $templateKey = null): array { return $this->current(); }
    }

    final class Z31PoolDragPlacementContractTest {
        public static function register(): void {
            TestRunner::test('Z31.1 Service moveModule: Pool-Drag in NEUER Vorlage (templateKey) findet globales Modul in der ZIEL-Vorlage, nicht in central', static function (): void {
                $store = new Z31MemoryModuleStore();
                $service = new CurriculumTemplateService();
                // Modul 1 (global id 1) ist in central platziert (Platzierungs-ID 6), in vorlage-b nur Pool.
                // Drag in vorlage-b traegt die globale ID 1 — Lookup darf NICHT in central erfolgen.
                $result = $service->moveModule($store, 1, 3, null, 'planner-a', null, 'vorlage-b');
                assertTrue(isset($result['modules']), 'Antwort ohne modules');
                assertSame(1, count($store->moveCalls), 'moveModule wurde nicht an den Store durchgereicht');
                assertSame('vorlage-b', $store->moveCalls[0]['templateKey'], 'templateKey nicht durchgereicht');
                assertSame(3, $store->moveCalls[0]['dayIndex']);
                // Platzierung in vorlage-b angelegt
                $b = $store->findByKey('vorlage-b');
                $placed = array_values(array_filter($b['modules'], static fn($m) => (int)($m['dayIndex'] ?? 0) === 3));
                assertSame(1, count($placed), 'Platzierung dayIndex=3 in vorlage-b fehlt');
                assertSame(1, (int)$placed[0]['moduleId'], 'Platzierung muss auf globales Modul 1 zeigen');
                // central unveraendert
                $central = $store->findByKey('central');
                $centralDays = array_map(static fn($m) => $m['dayIndex'], array_filter($central['modules'], static fn($m) => ($m['dayIndex'] ?? null) !== null));
                assertSame([2], array_map('intval', $centralDays), 'central darf unveraendert bleiben');
            });

            TestRunner::test('Z31.2 Service moveModule: unbekannte Modul-ID in Ziel-Vorlage -> DomainException (422)', static function (): void {
                $store = new Z31MemoryModuleStore();
                $service = new CurriculumTemplateService();
                try {
                    $service->moveModule($store, 999, 2, null, 'planner-a', null, 'vorlage-b');
                    assertTrue(false, 'unbekannte ID akzeptiert');
                } catch (DomainException $e) {
                    assertSame('Das Vorlagenmodul wurde nicht gefunden.', $e->getMessage());
                }
            });

            TestRunner::test('Z31.3 Service moveModule: leerer Actor -> DomainException; Default (kein templateKey) = central', static function (): void {
                $store = new Z31MemoryModuleStore();
                $service = new CurriculumTemplateService();
                try { $service->moveModule($store, 6, 4, null, '  ', null, 'vorlage-b'); assertTrue(false); }
                catch (DomainException $e) { assertSame('Die Vorlagenbearbeitung benötigt eine handelnde Person.', $e->getMessage()); }
                // Platzierungs-ID 6 in central verschieben (Default)
                $service->moveModule($store, 6, 4, null, 'planner-a');
                assertSame('central', $store->moveCalls[0]['templateKey'], 'Default ohne templateKey = central');
                assertSame(4, $store->moveCalls[0]['dayIndex']);
            });

            TestRunner::test('Z31.4 Service moveModule/updateModule: Lookup nutzt die Ziel-Vorlage (findByKey mit templateKey), nicht current()', static function (): void {
                $src = (string)file_get_contents(dirname(__DIR__) . '/lib/Service/CurriculumTemplateService.php');
                $move = substr($src, (int)strpos($src, 'public function moveModule'), 1400);
                assertTrue(str_contains($move, 'findByKey'), 'moveModule muss in der Ziel-Vorlage suchen (findByKey)');
                $upd = substr($src, (int)strpos($src, 'public function updateModule'), 2200);
                assertTrue(str_contains($upd, 'findByKey'), 'updateModule muss dayTimes/existing aus der Ziel-Vorlage lesen');
            });

            TestRunner::test('Z31.5 JS: applyServerModule matched Server-Zeile auch per moduleId (globale ID) und setzt Platzierungs-ID', static function (): void {
                $js = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
                assertTrue(str_contains($js, 'm.moduleId') || str_contains($js, "['moduleId']"), 'applyServerModule ohne moduleId-Fallback');
                assertTrue(str_contains($js, 'chip.dataset.moduleId = String(serverModule.id)'), 'applyServerModule setzt nicht die Platzierungs-ID auf den Chip');
            });

            TestRunner::test('Z31.6 Repo: moveModule loest globale Modul-ID ueber resolveModuleRow auf (Platzierung anlegen)', static function (): void {
                $repo = (string)file_get_contents(dirname(__DIR__) . '/lib/Repository/CurriculumTemplateRepository.php');
                $move = substr($repo, (int)strpos($repo, 'public function moveModule'), 900);
                assertTrue(str_contains($move, 'resolveModuleRow'), 'moveModule ohne resolveModuleRow');
                assertTrue(str_contains($repo, "eq('module_id'"), 'resolveModuleRow ohne module_id-Lookup');
            });
        }
    }

    Z31PoolDragPlacementContractTest::register();
}
