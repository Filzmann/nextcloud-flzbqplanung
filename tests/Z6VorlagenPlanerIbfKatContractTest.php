<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use FlzBqPlanning\Tests\Support\InMemoryDatabase;
    use OCA\FlzBqPlanning\Contract\CurriculumTemplateStore;
    use OCA\FlzBqPlanning\Repository\IbfSyncRepository;
    use OCA\FlzBqPlanning\Service\CurriculumTemplateService;
    use OCA\FlzBqPlanning\Service\IbfSyncService;

    /**
     * Feature-Runde Vorlagen-Planer + IBF-Kategorie/Farbe:
     * - Migration (additiv, idempotent): flz_bq_template_modules.weekday/color,
     *   flz_bq_ibf_fortbildungen.kategorie/farbe.
     * - Vorlagen-Planer serverseitig: Modul anlegen/verschieben/Farbe (Store-Vertrag
     *   + Service-Validierung + CSRF-geschuetzte Controller-Routen mit planning).
     * - IBF: kategorie/farbe im §4.1-Payload (Vertrag §12 v1.2), Persistenz in NC,
     *   Sanitizing (Farbe nur #RRGGBB, Kategorie Text bereinigt), LWW via applyEvent.
     */
    final class Z6MemoryTemplateStore implements CurriculumTemplateStore {
        public ?array $value = null;
        public array $calls = [];

        public function current(): ?array { return $this->value; }
        public function findByKey(string $key): ?array { return $this->value !== null && (string)$this->value['key'] === $key ? $this->value : null; }

        public function poolModules(int $templateId): array {
            $placed = array_map(static fn($m) => (string)($m['moduleId'] ?? $m['id'] ?? ''), ($this->value ?? [])['modules'] ?? ($this->templates['central']['modules'] ?? []));
            return array_values(array_filter($this->globalModules ?? [], static fn($m) => !in_array((string)$m['id'], $placed, true)));
        }
        public function deleteModule(int $moduleId, string $actorUid): bool {
            if (isset($this->value)) { $this->value['modules'] = array_values(array_filter($this->value['modules'] ?? [], static fn($m) => (int)($m['moduleId'] ?? $m['id']) !== $moduleId)); } elseif (isset($this->templates)) { foreach ($this->templates as $k => $t) { $this->templates[$k]['modules'] = array_values(array_filter($t['modules'] ?? [], static fn($m) => (int)($m['moduleId'] ?? $m['id']) !== $moduleId)); } }
            return true;
        }
        public function create(string $key, string $title, string $actorUid): array { $this->value = ['id' => 2, 'key' => $key, 'title' => $title, 'version' => 1, 'modules' => []]; return $this->value; }
        public function delete(string $key, string $actorUid): bool { return $this->value !== null && (string)$this->value['key'] === $key; }

        public function list(): array {
            return $this->value === null ? [] : [[
                'id' => 1, 'key' => 'central', 'title' => (string)$this->value['title'],
                'version' => (int)$this->value['version'], 'moduleCount' => count($this->value['modules'] ?? []),
            ]];
        }

        public function save(string $title, array $modules, int $expectedVersion, string $actorUid): array {
            $this->value = ['id' => 1, 'key' => 'central', 'title' => $title, 'version' => $expectedVersion + 1, 'modules' => []];
            $id = 1;
            foreach ($modules as $m) {
                $this->value['modules'][] = $m + ['id' => $id++, 'color' => '', 'dayIndex' => null, 'position' => $id - 1];
            }
            return $this->value;
        }

        public function addModule(string $moduleKey, string $title, int $minutes, string $color, ?int $dayIndex, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null, ?int $lecturerId = null, ?string $lecturerExternal = null, ?string $lecturerMode = null): array {
            $this->calls[] = ['addModule', $moduleKey, $title, $minutes, $color, $dayIndex, $startsAt, $endsAt];
            $id = count($this->value['modules'] ?? []) + 1;
            $this->value['modules'][] = ['id' => $id, 'moduleKey' => $moduleKey, 'title' => $title, 'minutes' => $minutes, 'color' => $color, 'dayIndex' => $dayIndex, 'position' => $id - 1, 'startsAt' => $startsAt, 'endsAt' => $endsAt];
            $this->value['version']++;
            return $this->value;
        }

        public function moveModule(int $moduleId, ?int $dayIndex, ?int $beforeModuleId, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null): array {
            $this->calls[] = ['moveModule', $moduleId, $dayIndex, $beforeModuleId, $startsAt, $endsAt];
            foreach ($this->value['modules'] as $i => $m) {
                if (($m['moduleKey'] ?? '') === (string)$moduleId || ($m['id'] ?? null) === $moduleId) {
                    $this->value['modules'][$i]['dayIndex'] = $dayIndex;
                    $this->value['modules'][$i]['startsAt'] = $startsAt;
                    $this->value['modules'][$i]['endsAt'] = $endsAt;
                }
            }
            $this->value['version']++;
            return $this->value;
        }

        public function updateModule(int $moduleId, string $title, int $minutes, string $color, ?int $dayIndex, ?int $expectedVersion, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null, ?int $lecturerId = null, ?string $lecturerExternal = null, ?string $lecturerMode = null): array {
            $this->calls[] = ['updateModule', $moduleId, $title, $minutes, $color, $dayIndex, $expectedVersion, $startsAt, $endsAt];
            if ($expectedVersion !== null && (int)$this->value['version'] !== $expectedVersion) {
                throw new \OCA\FlzBqPlanning\Exception\ConflictException('version_conflict');
            }
            foreach ($this->value['modules'] as $i => $m) {
                if ((int)$m['id'] === $moduleId) {
                    $this->value['modules'][$i]['title'] = $title;
                    $this->value['modules'][$i]['minutes'] = $minutes;
                    $this->value['modules'][$i]['color'] = $color;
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
        $this->calls[] = ['saveDayTimes', $dayTimes, $expectedVersion];
        if ($this->value === null) {
            throw new \DomainException('Die Curriculum-Vorlage wurde nicht gefunden.');
        }
        if ($expectedVersion !== null && (int)$this->value['version'] !== $expectedVersion) {
            throw new \OCA\FlzBqPlanning\Exception\ConflictException('version_conflict');
        }
        $this->value['dayTimes'] = $dayTimes;
        $this->value['version']++;
        return $this->value;
    }
    }

    final class Z6VorlagenPlanerIbfKatContractTest {
        public static function run(): void {
            TestRunner::test('Migration: additive Spalten weekday/color (template_modules) + kategorie/farbe (ibf_fortbildungen), idempotent', static function (): void {
                $root = dirname(__DIR__);
                $migrations = glob($root . '/lib/Migration/Version*.php') ?: [];
                $found = null;
                foreach ($migrations as $file) {
                    $src = (string)file_get_contents($file);
                    if (str_contains($src, "'weekday'") && str_contains($src, "'farbe'")) {
                        $found = $src;
                        break;
                    }
                }
                assertTrue($found !== null, 'Migration mit weekday/color/kategorie/farbe existiert');
                assertTrue(str_contains($found, "hasColumn('weekday')"), 'weekday idempotent guarded');
                assertTrue(str_contains($found, "hasColumn('color')"), 'color idempotent guarded');
                assertTrue(str_contains($found, "hasColumn('kategorie')"), 'kategorie idempotent guarded');
                assertTrue(str_contains($found, "hasColumn('farbe')"), 'farbe idempotent guarded');
                assertTrue(str_contains($found, "'flz_bq_template_modules'"), 'template_modules Tabelle adressiert');
                assertTrue(str_contains($found, "'flz_bq_ibf_fortbildungen'"), 'ibf_fortbildungen Tabelle adressiert');
            });

            TestRunner::test('Vorlagen-Planer Store-Vertrag: addModule/moveModule/updateModule im CurriculumTemplateStore', static function (): void {
                foreach (['addModule', 'moveModule', 'updateModule'] as $method) {
                    assertTrue(method_exists(CurriculumTemplateStore::class, $method), "CurriculumTemplateStore::{$method}() fehlt");
                }
                assertTrue(method_exists(\OCA\FlzBqPlanning\Repository\CurriculumTemplateRepository::class, 'addModule'), 'Repository implementiert addModule');
                assertTrue(method_exists(\OCA\FlzBqPlanning\Repository\CurriculumTemplateRepository::class, 'moveModule'), 'Repository implementiert moveModule');
                assertTrue(method_exists(\OCA\FlzBqPlanning\Repository\CurriculumTemplateRepository::class, 'updateModule'), 'Repository implementiert updateModule');
                $repoSrc = (string)file_get_contents(dirname(__DIR__) . '/lib/Repository/CurriculumTemplateRepository.php');
                assertTrue(str_contains($repoSrc, "'color'") && str_contains($repoSrc, "'weekday'"), 'Repository mappt color/weekday');
            });

            TestRunner::test('Vorlagen-Planer Service: normalizeColor (nur #RRGGBB), normalizeDayIndex (1..workdayCount|null), slugify, addModule/moveModule/updateModule', static function (): void {
                $service = new CurriculumTemplateService();
                assertTrue(method_exists($service, 'normalizeColor'), 'normalizeColor fehlt');
                assertSame('#FF8800', $service->normalizeColor('#ff8800'), 'Farbe wird normalisiert (uppercase)');
                assertSame('', $service->normalizeColor(''), 'leere Farbe bleibt leer');
                $thrown = false;
                try { $service->normalizeColor('red'); } catch (\DomainException $e) { $thrown = true; }
                assertTrue($thrown, 'ungültige Farbe -> DomainException (422)');
                assertTrue(method_exists($service, 'normalizeDayIndex'), 'normalizeDayIndex fehlt');
                assertSame(3, $service->normalizeDayIndex(3));
                assertSame(null, $service->normalizeDayIndex(null));
                assertSame(6, $service->normalizeDayIndex(6), 'Kurstag 6 ist bei Kursdauer 7 gueltig');
                $zuGross = false;
                try { $service->normalizeDayIndex(8); } catch (\DomainException $e) { $zuGross = true; }
                assertTrue($zuGross, 'Kurstag > workdayCount (Default 7) -> DomainException');
                $bad = false;
                try { $service->normalizeDayIndex(0); } catch (\DomainException $e) { $bad = true; }
                assertTrue($bad, 'Kurstag außerhalb 1..workdayCount -> DomainException');

                $store = new Z6MemoryTemplateStore();
                $store->save('Vorlage', [['moduleKey' => 'a', 'title' => 'A', 'minutes' => 90]], 0, 'admin');
                $added = $service->addModule($store, ['title' => 'Neues Modul!', 'minutes' => 45, 'color' => '#00ff00', 'dayIndex' => 2], 'admin');
                assertSame('neues-modul', $added['modules'][1]['moduleKey'], 'Modulschlüssel wird aus dem Titel slugifiziert');
                assertSame('#00FF00', $added['modules'][1]['color']);
                assertSame(2, $added['modules'][1]['dayIndex']);

                $moved = $service->moveModule($store, 2, 3, null, 'admin');
                assertSame(3, $moved['modules'][1]['dayIndex'], 'Modul auf Kurstag 3 verschoben');
                $movedSat = $service->moveModule($store, 2, 6, null, 'admin');
                assertSame(6, $movedSat['modules'][1]['dayIndex'], 'Modul auf Kurstag 6 verschiebbar');
                $repoSrcForBuckets = (string)file_get_contents(dirname(__DIR__) . '/lib/Repository/CurriculumTemplateRepository.php');
                assertTrue(str_contains($repoSrcForBuckets, "'day_index'"), 'Repository moveModule: day_index-Spalte wird geschrieben');
                assertTrue(str_contains($repoSrcForBuckets, '$buckets = [null => []]'), 'Repository moveModule: Buckets dynamisch pro Kurstag');
            });

            TestRunner::test('Vorlagen-Planer Routen: CSRF-geschuetzt (kein NoCSRFRequired), planning-Capability, POST/PUT', static function (): void {
                $root = dirname(__DIR__);
                $routes = (string)file_get_contents($root . '/appinfo/routes.php');
                assertTrue(str_contains($routes, "'/api/curriculum-template/modules'"), 'Route addModule fehlt');
                assertTrue(str_contains($routes, "'/api/curriculum-template/modules/{moduleId}/move'"), 'Route moveModule fehlt');
                assertTrue(str_contains($routes, "'/api/curriculum-template/modules/{moduleId}'"), 'Route updateModule fehlt');

                $controller = (string)file_get_contents($root . '/lib/Controller/CurriculumTemplateController.php');
                foreach (['addModule', 'moveModule', 'updateModule'] as $method) {
                    // Z30: Attribute direkt vor der Methodendefinition per Regex extrahieren
                    assertTrue((bool)preg_match('/#\[([^\]]*)\]\s*\n\s*public function ' . $method . '\(/', $controller, $mm), "CurriculumTemplateController::{$method}() fehlt");
                    $attr = $mm[1] ?? '';
                    assertTrue(str_contains($attr, 'NoAdminRequired'), "{$method}: NoAdminRequired fehlt");
                    assertTrue(!str_contains($attr, 'NoCSRFRequired'), "{$method}: CSRF-Schutz fehlt (NoCSRFRequired darf nicht gesetzt sein)");
                }
                assertTrue(str_contains($controller, 'AuthorizationService::PLANNING'), 'deny by default via planning');
            });

            TestRunner::test('Modul bearbeiten (Edit): updateModule ändert Titel/Minuten/Farbe/Wochentag, Schlüssel stabil, Version-Konflikt -> ConflictException (409)', static function (): void {
                $service = new CurriculumTemplateService();
                $store = new Z6MemoryTemplateStore();
                $store->save('Vorlage', [['moduleKey' => 'a', 'title' => 'A', 'minutes' => 90]], 0, 'admin');
                $store->addModule('b', 'B', 45, '#00FF00', 2, 'admin');

                $updated = $service->updateModule($store, 2, ['title' => 'B umbenannt', 'minutes' => 60, 'color' => '#ff8800', 'dayIndex' => 6, 'expectedVersion' => (int)$store->current()['version']], 'admin');
                $mod = null;
                foreach ($updated['modules'] as $m) { if ((int)$m['id'] === 2) $mod = $m; }
                assertSame('B umbenannt', $mod['title'], 'Titel aktualisiert');
                assertSame(60, $mod['minutes'], 'Minuten aktualisiert');
                assertSame('#FF8800', $mod['color'], 'Farbe aktualisiert');
                assertSame(6, $mod['dayIndex'], 'Kurstag aktualisiert');
                assertSame('b', $mod['moduleKey'], 'Modulschlüssel bleibt stabil');

                $conflict = false;
                try {
                    $service->updateModule($store, 2, ['title' => 'X', 'minutes' => 30, 'color' => '', 'expectedVersion' => 999], 'admin');
                } catch (\OCA\FlzBqPlanning\Exception\ConflictException $e) {
                    $conflict = true;
                }
                assertTrue($conflict, 'expectedVersion-Konflikt -> ConflictException (HTTP 409)');

                $controller = (string)file_get_contents(dirname(__DIR__) . '/lib/Controller/CurriculumTemplateController.php');
                $pos = strpos($controller, 'function updateModule(');
                assertTrue($pos !== false, 'Controller updateModule fehlt');
                $sig = substr($controller, $pos, 400);
                assertTrue(str_contains($sig, 'expectedVersion'), 'Controller updateModule ohne expectedVersion-Param');
                assertTrue(str_contains($controller, 'ConflictException') && str_contains($controller, 'STATUS_CONFLICT'), 'Controller mappt ConflictException nicht auf 409');
                assertTrue((bool)preg_match('/#\[([^\]]*)\]\s*\n\s*public function updateModule\(/', $controller, $mm2) && !str_contains($mm2[1], 'NoCSRFRequired'), 'PUT updateModule: CSRF-Schutz fehlt');
            });

            TestRunner::test('IBF kategorie/farbe: Payload (Vertrag §12) + Persistenz + Sanitizing im Service', static function (): void {
                $repo = new IbfSyncRepository(new InMemoryDatabase(), new IbfTestClock());
                $service = new IbfSyncService($repo, new IbfTestLogger());

                $result = $service->createFortbildung([
                    'title' => 'Kategorie-Test',
                    'kategorie' => '<b>Pflege</b> & Co',
                    'farbe' => '#a1B2c3',
                    'kapazitaet' => 6,
                ]);
                assertTrue($result['ok']);
                assertTrue(array_key_exists('kategorie', $result['payload']), 'kategorie im §4.1-Payload');
                assertTrue(array_key_exists('farbe', $result['payload']), 'farbe im §4.1-Payload');
                assertSame('#A1B2C3', $result['payload']['farbe'], 'Farbe normalisiert im Payload');
                assertSame('Pflege & Co', $result['payload']['kategorie'], 'Kategorie-Tags entfernt, Text bereinigt');
                $fb = $repo->findFortbildungByWpId((int)$result['wp_post_id']);
                assertSame('#A1B2C3', $fb['farbe'] ?? null, 'farbe in NC persistiert');
                assertSame('Pflege & Co', $fb['kategorie'] ?? null, 'kategorie in NC persistiert');

                // Ungültige Farbe -> leere Farbe (kein ungeprüfter Wert persistiert).
                $bad = $service->createFortbildung(['title' => 'Bad', 'farbe' => 'javascript:alert(1)', 'kategorie' => str_repeat('x', 500)]);
                assertTrue($bad['ok']);
                assertSame('', $bad['payload']['farbe'], 'ungültige Farbe wird zu leer sanitized');
                assertTrue(strlen($bad['payload']['kategorie']) <= 128, 'Kategorie auf 128 Zeichen begrenzt');

                // WP->NC: applyEvent übernimmt kategorie/farbe (LWW-gated), mapFortbildung exponiert sie.
                $err = $service->applyEvent('fortbildung.created', [
                    'wp_post_id' => 4242, 'title' => 'Aus WP', 'kategorie' => 'Recht', 'farbe' => '#123456',
                    'updated_at' => gmdate('c'),
                ]);
                assertSame(null, $err, 'applyEvent ok');
                $fb2 = $repo->findFortbildungByWpId(4242);
                assertSame('Recht', $fb2['kategorie']);
                assertSame('#123456', $fb2['farbe']);
            });

            TestRunner::test('Vertrag ibf-wp-sync-v1: §12 v1.2 dokumentiert kategorie/farbe + WP-Meta _flz_ibf_kategorie/_flz_ibf_farbe', static function (): void {
                $doc = (string)file_get_contents(dirname(__DIR__) . '/docs/ibf-wp-sync-v1.md');
                assertTrue(str_contains($doc, '§12') || str_contains($doc, '## 12'), 'Abschnitt §12 fehlt');
                assertTrue(str_contains($doc, 'kategorie'), 'kategorie im Vertrag dokumentiert');
                assertTrue(str_contains($doc, 'farbe'), 'farbe im Vertrag dokumentiert');
                assertTrue(str_contains($doc, '_flz_ibf_kategorie'), 'WP-Meta _flz_ibf_kategorie dokumentiert');
                assertTrue(str_contains($doc, '_flz_ibf_farbe'), 'WP-Meta _flz_ibf_farbe dokumentiert');
            });

            TestRunner::test('IbfController: create/update akzeptieren kategorie + farbe', static function (): void {
                $src = (string)file_get_contents(dirname(__DIR__) . '/lib/Controller/IbfController.php');
                $posCreate = strpos($src, 'function createFortbildung(');
                $posUpdate = strpos($src, 'function updateFortbildung(');
                assertTrue($posCreate !== false && $posUpdate !== false);
                assertTrue(str_contains(substr($src, $posCreate, $posUpdate - $posCreate), 'kategorie'), 'createFortbildung ohne kategorie-Param');
                assertTrue(str_contains(substr($src, $posCreate, $posUpdate - $posCreate), 'farbe'), 'createFortbildung ohne farbe-Param');
                assertTrue(str_contains(substr($src, $posUpdate, 1200), 'kategorie'), 'updateFortbildung ohne kategorie-Param');
            });
        }
    }

    Z6VorlagenPlanerIbfKatContractTest::run();
}
