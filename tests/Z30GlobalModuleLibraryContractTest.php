<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use DomainException;
    use OCA\FlzBqPlanning\Contract\CurriculumTemplateStore;
    use OCA\FlzBqPlanning\Service\CurriculumTemplateService;
    use ReflectionClass;

    /**
     * Z30 Memory-Store mit globaler Modul-Bibliothek + Platzierungen pro
     * Vorlage, damit Service-Regeln (Pool pro Vorlage, globales Loeschen)
     * geprueft werden koennen.
     */
    final class Z30MemoryModuleStore implements CurriculumTemplateStore {
        /** @var array<int,array<string,mixed>> globale Module: id => row */
        public array $globalModules = [
            101 => ['id' => 101, 'moduleKey' => 'pflege-1', 'title' => 'Pflege 1', 'minutes' => 300, 'color' => '#4a90d9'],
            102 => ['id' => 102, 'moduleKey' => 'recht', 'title' => 'Recht', 'minutes' => 90, 'color' => '#d9844a'],
        ];
        /** @var array<string,array<string,mixed>> templates: key => row (modules = Platzierungen) */
        public array $templates = [
            'central' => ['id' => 1, 'key' => 'central', 'title' => 'Basis', 'version' => 7, 'modules' => [
                ['id' => 11, 'moduleId' => 101, 'title' => 'Pflege 1', 'minutes' => 300, 'color' => '#4a90d9', 'dayIndex' => 1],
            ]],
            'vorlage-b' => ['id' => 2, 'key' => 'vorlage-b', 'title' => 'Vorplanung', 'version' => 1, 'modules' => []],
        ];
        public int $nextTemplateId = 3;
        public int $nextPlacementId = 100;
        public int $nextGlobalId = 200;

        public function current(): ?array { return $this->templates['central'] ?? null; }

        public function list(): array {
            $out = [];
            foreach ($this->templates as $t) {
                $out[] = ['id' => $t['id'], 'key' => $t['key'], 'title' => $t['title'], 'version' => $t['version'], 'moduleCount' => count($t['modules'])];
            }
            return $out;
        }

        public function findByKey(string $key): ?array { return $this->templates[$key] ?? null; }

        public function poolModules(int $templateId): array {
            $tpl = null;
            foreach ($this->templates as $t) { if ((int)$t['id'] === $templateId) { $tpl = $t; break; } }
            if ($tpl === null) return [];
            $placed = array_map(static fn($m) => (int)($m['moduleId'] ?? $m['id']), array_filter($tpl['modules'], static fn($m) => ($m['dayIndex'] ?? null) !== null));
            return array_values(array_filter($this->globalModules, static fn($m) => !in_array((int)$m['id'], $placed, true)));
        }

        public function deleteModule(int $moduleId, string $actorUid): bool {
            if (!isset($this->globalModules[$moduleId])) return false;
            unset($this->globalModules[$moduleId]);
            foreach ($this->templates as $k => $t) {
                $this->templates[$k]['modules'] = array_values(array_filter($t['modules'], static fn($m) => (int)($m['moduleId'] ?? 0) !== $moduleId));
            }
            return true;
        }

        public function create(string $key, string $title, string $actorUid): array {
            if (isset($this->templates[$key])) throw new DomainException('Der Vorlagenschlüssel ist bereits vergeben.');
            $tpl = ['id' => $this->nextTemplateId++, 'key' => $key, 'title' => $title, 'version' => 1, 'modules' => []];
            $this->templates[$key] = $tpl;
            return $tpl;
        }

        public function delete(string $key, string $actorUid): bool {
            if (!isset($this->templates[$key])) return false;
            unset($this->templates[$key]);
            return true;
        }

        public function save(string $title, array $modules, int $expectedVersion, string $actorUid): array { return $this->templates['central']; }

        public function addModule(string $moduleKey, string $title, int $minutes, string $color, ?int $dayIndex, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null, ?int $lecturerId = null, ?string $lecturerExternal = null, ?string $lecturerMode = null): array {
            $gid = $this->nextGlobalId++;
            $this->globalModules[$gid] = ['id' => $gid, 'moduleKey' => $moduleKey, 'title' => $title, 'minutes' => $minutes, 'color' => $color];
            $key = $templateKey ?? 'central';
            if (isset($this->templates[$key])) {
                $this->templates[$key]['modules'][] = ['id' => $this->nextPlacementId++, 'moduleId' => $gid, 'title' => $title, 'minutes' => $minutes, 'color' => $color, 'dayIndex' => $dayIndex];
            }
            return $this->templates[$key] ?? $this->templates['central'];
        }

        public function moveModule(int $moduleId, ?int $dayIndex, ?int $beforeModuleId, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null): array {
            $key = $templateKey ?? 'central';
            foreach ($this->templates[$key]['modules'] as $i => $m) {
                if ((int)($m['moduleId'] ?? $m['id']) === $moduleId) {
                    $this->templates[$key]['modules'][$i]['dayIndex'] = $dayIndex;
                }
            }
            return $this->templates[$key];
        }

        public function updateModule(int $moduleId, string $title, int $minutes, string $color, ?int $dayIndex, ?int $expectedVersion, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null, ?int $lecturerId = null, ?string $lecturerExternal = null, ?string $lecturerMode = null): array {
            $key = $templateKey ?? 'central';
            if (isset($this->globalModules[$moduleId])) {
                $this->globalModules[$moduleId]['title'] = $title;
                $this->globalModules[$moduleId]['minutes'] = $minutes;
                $this->globalModules[$moduleId]['color'] = $color;
            }
            foreach ($this->templates[$key]['modules'] as $i => $m) {
                if ((int)($m['moduleId'] ?? 0) === $moduleId) {
                    $this->templates[$key]['modules'][$i]['title'] = $title;
                    $this->templates[$key]['modules'][$i]['minutes'] = $minutes;
                    $this->templates[$key]['modules'][$i]['dayIndex'] = $dayIndex;
                }
            }
            return $this->templates[$key];
        }

        public function saveTitle(string $title, int $expectedVersion, string $actorUid, ?string $templateKey = null): array { return $this->templates['central']; }
        public function saveDayTimes(array $dayTimes, ?int $expectedVersion, string $actorUid, ?string $templateKey = null): array { return $this->templates['central']; }
    }

    final class Z30GlobalModuleLibraryContractTest {
        public static function register(): void {
            TestRunner::test('Z30.1 Migration: globale Tabelle flz_bq_module_library mit unique module_key + module_id-Spalte in template_modules, idempotent', static function (): void {
                $src = (string)file_get_contents(dirname(__DIR__) . '/lib/Migration/Version000013Date202612260001.php');
                assertTrue(str_contains($src, "createTable('flz_bq_module_library')"), 'Tabelle flz_bq_module_library fehlt');
                assertTrue(str_contains($src, "addUniqueIndex(['module_key'], 'flz_bq_module_lib_key_uniq')"), 'unique Index auf module_key fehlt');
                assertTrue(str_contains($src, "hasColumn('module_id')"), 'module_id-Spalte fehlt');
                assertTrue(str_contains($src, "addColumn('module_id'"), 'module_id addColumn fehlt');
                assertTrue(str_contains($src, "isNull('module_id')"), 'Idempotenz-Guard (nur NULL module_id migrieren) fehlt');
                // Duplikate zusammenfuehren nach (title, minutes, color)
                assertTrue(str_contains($src, "eq('title'") && str_contains($src, "eq('minutes'") && str_contains($src, "eq('color'"), 'Dedupe nach title+minutes+color fehlt');
                // slug + numerischer Suffix bei Key-Kollision
                assertTrue(str_contains($src, "preg_replace('/[^a-zA-Z0-9]+/'") || str_contains($src, 'preg_replace'), 'Slugify fehlt');
                assertTrue(str_contains($src, "'-' . \$suffix") || str_contains($src, "'-' . $suffix"), 'numerischer Suffix bei Key-Kollision fehlt');
            });

            TestRunner::test('Z30.2 Vertrag: CurriculumTemplateStore hat poolModules + deleteModule, Mutationen mit templateKey', static function (): void {
                $ref = new ReflectionClass(CurriculumTemplateStore::class);
                assertTrue($ref->hasMethod('poolModules'), 'poolModules fehlt im Vertrag');
                assertTrue($ref->hasMethod('deleteModule'), 'deleteModule fehlt im Vertrag');
                foreach (['addModule', 'moveModule', 'updateModule'] as $m) {
                    $params = $ref->getMethod($m)->getParameters();
                    $names = array_map(static fn($p) => $p->getName(), $params);
                    assertTrue(in_array('templateKey', $names, true), $m . ' ohne templateKey-Parameter');
                }
                $poolParams = array_map(static fn($p) => $p->getName(), $ref->getMethod('poolModules')->getParameters());
                assertTrue(in_array('templateId', $poolParams, true), 'poolModules ohne templateId');
                $delParams = array_map(static fn($p) => $p->getName(), $ref->getMethod('deleteModule')->getParameters());
                assertTrue(in_array('moduleId', $delParams, true) && in_array('actorUid', $delParams, true), 'deleteModule Signatur falsch');
            });

            TestRunner::test('Z30.3 Service: poolModules liefert pro Vorlage nur NICHT platzierte globale Module', static function (): void {
                $store = new Z30MemoryModuleStore();
                $service = new CurriculumTemplateService();
                $centralPool = $service->poolModules($store, 'central', 'planner-a');
                assertSame(1, count($centralPool), 'central-Pool muss genau 1 Modul enthalten (Recht), Pflege 1 ist platziert');
                assertSame(102, (int)$centralPool[0]['id']);
                $bPool = $service->poolModules($store, 'vorlage-b', 'planner-a');
                assertSame(2, count($bPool), 'vorlage-b-Pool muss beide globalen Module enthalten');
                // Default (kein Key) = zentrale Vorlage
                $defaultPool = $service->poolModules($store, null, 'planner-a');
                assertSame(1, count($defaultPool), 'Default-Pool muss central entsprechen');
            });

            TestRunner::test('Z30.4 Service: poolModules/deleteModule werfen bei leerem Actor / unbekannter Vorlage / unbekanntem Modul', static function (): void {
                $store = new Z30MemoryModuleStore();
                $service = new CurriculumTemplateService();
                try { $service->poolModules($store, 'central', '  '); assertTrue(false, 'leerer Actor akzeptiert'); }
                catch (DomainException $e) { assertSame('Die Vorlagenbearbeitung benötigt eine handelnde Person.', $e->getMessage()); }
                try { $service->poolModules($store, 'gibts-nicht', 'planner-a'); assertTrue(false, 'unbekannte Vorlage akzeptiert'); }
                catch (DomainException $e) { assertSame('Die Curriculum-Vorlage wurde nicht gefunden.', $e->getMessage()); }
                try { $service->deleteModule($store, 999, 'planner-a'); assertTrue(false, 'unbekanntes Modul akzeptiert'); }
                catch (DomainException $e) { assertSame('Das Modul wurde nicht gefunden.', $e->getMessage()); }
                try { $service->deleteModule($store, 101, ''); assertTrue(false, 'leerer Actor bei deleteModule akzeptiert'); }
                catch (DomainException $e) { assertTrue(true); }
            });

            TestRunner::test('Z30.5 Service: deleteModule entfernt globales Modul UND alle Platzierungen in allen Vorlagen', static function (): void {
                $store = new Z30MemoryModuleStore();
                // Pflege 1 (101) auch in vorlage-b platzieren
                $store->templates['vorlage-b']['modules'][] = ['id' => 12, 'moduleId' => 101, 'title' => 'Pflege 1', 'minutes' => 300, 'color' => '#4a90d9', 'dayIndex' => 2];
                $service = new CurriculumTemplateService();
                $result = $service->deleteModule($store, 101, 'planner-a');
                assertTrue((bool)($result['deleted'] ?? false), 'deleted-Flag fehlt');
                assertSame(101, (int)$result['moduleId']);
                assertTrue(!isset($store->globalModules[101]), 'globales Modul noch vorhanden');
                foreach ($store->templates as $k => $t) {
                    foreach ($t['modules'] as $m) {
                        assertTrue((int)($m['moduleId'] ?? 0) !== 101, "Platzierung in $k nicht entfernt");
                    }
                }
                // Pool enthaelt danach beide Vorlagen ohne 101
                assertSame(1, count($service->poolModules($store, 'central', 'planner-a')));
                assertSame(1, count($service->poolModules($store, 'vorlage-b', 'planner-a')));
            });

            TestRunner::test('Z30.6 Routen: pool GET (NoCSRFRequired) + deleteModule DELETE (CSRF), Modul-Endpunkte mit template-Query', static function (): void {
                $routes = (string)file_get_contents(dirname(__DIR__) . '/appinfo/routes.php');
                assertTrue(str_contains($routes, "'name' => 'curriculumTemplate#pool', 'url' => '/api/curriculum-template/pool', 'verb' => 'GET'"), 'Pool-Route fehlt');
                assertTrue(str_contains($routes, "'name' => 'curriculumTemplate#deleteModule', 'url' => '/api/curriculum-template/modules/{moduleId}', 'verb' => 'DELETE'"), 'deleteModule-Route fehlt');
                $ctrl = (string)file_get_contents(dirname(__DIR__) . '/lib/Controller/CurriculumTemplateController.php');
                // pool(): GET read-only -> NoCSRFRequired; deleteModule(): Mutation -> KEIN NoCSRFRequired
                assertTrue((bool)preg_match('/#\[NoAdminRequired, NoCSRFRequired\]\s*\n\s*public function pool\(\)/', $ctrl), 'pool() muss NoCSRFRequired haben');
                assertTrue((bool)preg_match('/#\[NoAdminRequired\]\s*\n\s*public function deleteModule\(/', $ctrl), 'deleteModule() muss CSRF erzwingen (kein NoCSRFRequired)');
                assertTrue(str_contains($ctrl, "getParam('template'"), 'templateKeyFromRequest fehlt');
            });

            TestRunner::test('Z30.7 Template: Pool rendert $poolModules mit data-global-module-id, Blöcke ebenfalls, Lösch-Button im Dialog', static function (): void {
                $tpl = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
                assertTrue(str_contains($tpl, 'count($poolModules ?? [])'), 'Pool-Zaehler aus $poolModules fehlt');
                assertTrue(str_contains($tpl, '($poolModules ?? []) as $module'), 'Pool-Rendering aus $poolModules fehlt');
                assertTrue(str_contains($tpl, 'data-global-module-id='), 'data-global-module-id fehlt');
                assertTrue(str_contains($tpl, 'data-planer-module-delete'), 'Lösch-Button im Planer-Dialog fehlt');
                assertTrue(str_contains($tpl, "icon-delete"), 'Delete-Icon fehlt');
            });

            TestRunner::test('Z30.8 JS: templateQuery an Modul-URLs, globalModuleId im Dialog, Löschen nur nach confirmDestructive mit Konsequenztext + DELETE + Reload', static function (): void {
                $js = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
                assertTrue(str_contains($js, 'templateQuery = '), 'templateQuery()-Helper fehlt');
                assertTrue(str_contains($js, 'data-planer-module-delete'), 'Delete-Button-Handler fehlt');
                assertTrue(str_contains($js, 'confirmDestructive'), 'confirmDestructive fehlt');
                assertTrue(str_contains($js, 'ALLEN Vorlagen'), 'Konsequenztext (alle Vorlagen) fehlt');
                assertTrue(str_contains($js, 'nicht rückgängig'), 'Unwiderruflichkeits-Hinweis fehlt');
                assertTrue(str_contains($js, "method: 'DELETE'"), 'DELETE-Request fehlt');
                assertTrue(str_contains($js, 'modules/${encodeURIComponent(globalModuleId)}'), 'DELETE auf modules/{globalId} fehlt');
                assertTrue(str_contains($js, 'location.reload()'), 'Reload nach Löschen fehlt');
                assertTrue(str_contains($js, 'dataset.globalModuleId'), 'globalModuleId im Dialog fehlt');
            });

            TestRunner::test('Z30.10 Repository-Quellen: addModule ohne dayIndex legt KEINE Platzierung an, Pool zaehlt nur day_index NOT NULL, modules() filtert Pool-Zeilen', static function (): void {
                $repo = (string)file_get_contents(dirname(__DIR__) . '/lib/Repository/CurriculumTemplateRepository.php');
                assertTrue(str_contains($repo, 'if ($dayIndex === null)'), 'addModule ohne dayIndex muss ohne Platzierung enden');
                assertTrue(str_contains($repo, "isNotNull('tm.day_index')"), 'poolModules-Join muss day_index IS NOT NULL fordern');
                assertTrue(str_contains($repo, 'Pool-Zeilen (day_index NULL) bleiben in der Liste'), 'modules() muss Pool-Zeilen fuer die Client-Antwort behalten');
                assertTrue(str_contains($repo, 'array_merge($this->modules($templateId), $this->poolModules($templateId))'), 'findByKey muss Pool-Module in die Antwort mischen');
                assertTrue(str_contains($repo, "andX("), 'andX statt and() (OC-ExpressionBuilder) muss verwendet werden');
                assertTrue(!str_contains($repo, 'expr()->and('), 'expr()->and() existiert in OC nicht');
                assertTrue(str_contains($repo, 'function resolveModuleRow('), 'resolveModuleRow (Platzung ODER globales Modul) fehlt');
                assertTrue(str_contains($repo, 'resolveModuleRow($templateId, $moduleId)'), 'move/update muessen resolveModuleRow nutzen');
                assertTrue(str_contains($repo, 'selectDistinct('), 'selectDistinct statt distinct() (OC-QB hat kein distinct())');
                assertTrue(!str_contains($repo, '->distinct()'), 'QueryBuilder::distinct() existiert in OC nicht');
            });

            TestRunner::test('Z30.9 l10n: neue Z30-Keys in allen 8 Katalogen', static function (): void {
                $keys = ['Das Modul wurde nicht gefunden.', 'Der Modulschlüssel ist bereits vergeben.', 'Modul löschen', 'Modul löschen?', 'Das Modul konnte nicht gelöscht werden.'];
                $dirs = ['de', 'de_DE', 'en', 'en_GB'];
                foreach ($dirs as $d) {
                    foreach (['js', 'json'] as $ext) {
                        $file = dirname(__DIR__) . "/l10n/$d.$ext";
                        $content = (string)file_get_contents($file);
                        foreach ($keys as $k) {
                            if ($d === 'de' || $d === 'de_DE') {
                                assertTrue(str_contains($content, $k), "Key fehlt in $d.$ext: $k");
                            } else {
                                // en-Kataloge: deutsche Quelle als Key, Uebersetzung als Wert
                                assertTrue(str_contains($content, $k), "en-Key fehlt in $d.$ext: $k");
                            }
                        }
                    }
                }
                // Konsequenztext mit Platzhaltern im de-Katalog
                $de = (string)file_get_contents(dirname(__DIR__) . '/l10n/de.js');
                assertTrue(str_contains($de, 'wird GLOBal gelöscht') || str_contains($de, 'gelöscht'), 'Konsequenztext fehlt in de.js');
            });
        }
    }

    Z30GlobalModuleLibraryContractTest::register();
}
