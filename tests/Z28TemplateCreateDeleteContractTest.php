<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use DomainException;
    use OCA\FlzBqPlanning\Contract\CurriculumTemplateStore;
    use OCA\FlzBqPlanning\Service\CurriculumTemplateService;

    /** Multi-Template Memory-Store fuer Z28. */
    final class Z28MemoryTemplateStore implements CurriculumTemplateStore {
        /** @var array<string,array<string,mixed>> */
        public array $templates = [
            'central' => ['id' => 1, 'key' => 'central', 'title' => 'Basisqualifizierung', 'version' => 7, 'modules' => [['id' => 6, 'moduleKey' => 'm1', 'title' => 'Modul 1', 'minutes' => 90]]],
        ];
        public int $nextId = 2;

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
            $placed = array_map(static fn($m) => (string)($m['moduleId'] ?? $m['id'] ?? ''), ($this->value ?? [])['modules'] ?? ($this->templates['central']['modules'] ?? []));
            return array_values(array_filter($this->globalModules ?? [], static fn($m) => !in_array((string)$m['id'], $placed, true)));
        }
        public function deleteModule(int $moduleId, string $actorUid): bool {
            if (isset($this->value)) { $this->value['modules'] = array_values(array_filter($this->value['modules'] ?? [], static fn($m) => (int)($m['moduleId'] ?? $m['id']) !== $moduleId)); } elseif (isset($this->templates)) { foreach ($this->templates as $k => $t) { $this->templates[$k]['modules'] = array_values(array_filter($t['modules'] ?? [], static fn($m) => (int)($m['moduleId'] ?? $m['id']) !== $moduleId)); } }
            return true;
        }
        public function create(string $key, string $title, string $actorUid): array {
            if (isset($this->templates[$key])) {
                throw new DomainException('Der Vorlagenschlüssel ist bereits vergeben.');
            }
            $tpl = ['id' => $this->nextId++, 'key' => $key, 'title' => $title, 'version' => 1, 'modules' => []];
            $this->templates[$key] = $tpl;
            return $tpl;
        }

        public function delete(string $key, string $actorUid): bool {
            if (!isset($this->templates[$key])) return false;
            unset($this->templates[$key]);
            return true;
        }

        public function save(string $title, array $modules, int $expectedVersion, string $actorUid): array { return $this->templates['central']; }
        public function addModule(string $moduleKey, string $title, int $minutes, string $color, ?int $dayIndex, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null, ?int $lecturerId = null, ?string $lecturerExternal = null, ?string $lecturerMode = null): array { return $this->templates['central']; }
        public function moveModule(int $moduleId, ?int $dayIndex, ?int $beforeModuleId, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null): array { return $this->templates['central']; }
        public function updateModule(int $moduleId, string $title, int $minutes, string $color, ?int $dayIndex, ?int $expectedVersion, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null, ?int $lecturerId = null, ?string $lecturerExternal = null, ?string $lecturerMode = null): array { return $this->templates['central']; }
        public function saveTitle(string $title, int $expectedVersion, string $actorUid, ?string $templateKey = null): array { return $this->templates['central']; }
        public function saveDayTimes(array $dayTimes, ?int $expectedVersion, string $actorUid, ?string $templateKey = null): array { return $this->templates['central']; }
    }

    final class Z28TemplateCreateDeleteContractTest {
        public static function register(): void {
            TestRunner::test('Z28.1 Service createTemplate: Default-Titel, Kollisions-Hochzaehlung, eindeutiger Key, Version 1', static function (): void {
                $store = new Z28MemoryTemplateStore();
                $service = new CurriculumTemplateService();
                $t1 = $service->createTemplate($store, '', 'planner-a');
                assertSame('Neue Vorlage', $t1['title']);
                assertSame(1, $t1['version']);
                assertSame('neue-vorlage', $t1['key']);
                // Kollision -> hochgezaehlt
                $t2 = $service->createTemplate($store, 'Neue Vorlage', 'planner-a');
                assertSame('Neue Vorlage 2', $t2['title']);
                assertSame('neue-vorlage-2', $t2['key']);
                $t3 = $service->createTemplate($store, '', 'planner-a');
                assertSame('Neue Vorlage 3', $t3['title']);
                assertSame('neue-vorlage-3', $t3['key']);
                // leerer actorUid -> DomainException
                try {
                    $service->createTemplate($store, 'X', '  ');
                    throw new \RuntimeException('kein DomainException bei leerem actorUid');
                } catch (DomainException $e) {
                    assertTrue(true);
                }
            });

            TestRunner::test('Z28.2 Service deleteTemplate: central abgelehnt, unbekannter Key abgelehnt, sonst geloescht', static function (): void {
                $store = new Z28MemoryTemplateStore();
                $service = new CurriculumTemplateService();
                $created = $service->createTemplate($store, 'Vorplanung 2027', 'planner-a');
                assertSame('vorplanung-2027', $created['key']);
                // central darf nicht geloescht werden
                try {
                    $service->deleteTemplate($store, 'central', 'planner-a');
                    throw new \RuntimeException('central wurde nicht abgelehnt');
                } catch (DomainException $e) {
                    assertTrue(str_contains($e->getMessage(), 'zentrale Curriculum-Vorlage'), 'Meldung nennt central-Schutz: ' . $e->getMessage());
                }
                assertTrue($store->findByKey('central') !== null, 'central muss erhalten bleiben');
                // unbekannter Key -> DomainException
                try {
                    $service->deleteTemplate($store, 'gibts-nicht', 'planner-a');
                    throw new \RuntimeException('unbekannter Key wurde nicht abgelehnt');
                } catch (DomainException $e) {
                    assertTrue(true);
                }
                // Erfolg: angelegte Vorlage loeschen
                $result = $service->deleteTemplate($store, 'vorplanung-2027', 'planner-a');
                assertSame(true, $result['deleted']);
                assertSame('vorplanung-2027', $result['template_key']);
                assertTrue($store->findByKey('vorplanung-2027') === null);
                assertTrue($store->findByKey('central') !== null, 'central bleibt nach Fremd-Loeschung erhalten');
            });

            TestRunner::test('Z28.3 Vertrag: create/delete/findByKey im Contract, Controller-Methoden (CSRF aktiv), Routen registriert', static function (): void {
                $contract = (string)file_get_contents(dirname(__DIR__) . '/lib/Contract/CurriculumTemplateStore.php');
                assertTrue(str_contains($contract, 'function create(string $key, string $title, string $actorUid): array'), 'Contract create fehlt');
                assertTrue(str_contains($contract, 'function delete(string $key, string $actorUid): bool'), 'Contract delete fehlt');
                assertTrue(str_contains($contract, 'function findByKey(string $key): ?array'), 'Contract findByKey fehlt');

                $controller = (string)file_get_contents(dirname(__DIR__) . '/lib/Controller/CurriculumTemplateController.php');
                assertTrue(preg_match('/#\[NoAdminRequired\]\s+public function create\(/', $controller) === 1, 'Controller create() mit NoAdminRequired (CSRF aktiv) fehlt');
                assertTrue(preg_match('/#\[NoAdminRequired\]\s+public function delete\(string \$key\)/', $controller) === 1, 'Controller delete() mit NoAdminRequired (CSRF aktiv) fehlt');
                assertTrue(!str_contains($controller, 'NoCSRFRequired' . "\n" . '    public function create'), 'create darf nicht NoCSRFRequired sein');
                // delete() darf nur 404 melden, wenn key unbekannt; central-Schutz serverseitig im Service/Repo
                assertTrue(str_contains($controller, "findByKey(\$key) === null"), '404-Pfad fuer unbekannten key fehlt');

                $routes = (string)file_get_contents(dirname(__DIR__) . '/appinfo/routes.php');
                assertTrue(str_contains($routes, "'name' => 'curriculumTemplate#create'") && str_contains($routes, "'/api/curriculum-template/create'") && str_contains($routes, "'verb' => 'POST'"), 'Route POST create fehlt');
                assertTrue(str_contains($routes, "'name' => 'curriculumTemplate#delete'") && str_contains($routes, "'/api/curriculum-template/{key}'") && str_contains($routes, "'verb' => 'DELETE'"), 'Route DELETE {key} fehlt');
            });

            TestRunner::test('Z28.4 Repository delete: loescht nur Vorlage + eigene Module, nie Run-Snapshots (flz_bq_runs unberuehrt)', static function (): void {
                $repo = (string)file_get_contents(dirname(__DIR__) . '/lib/Repository/CurriculumTemplateRepository.php');
                $pos = strpos($repo, 'public function delete(string $key, string $actorUid): bool');
                assertTrue($pos !== false, 'Repository delete fehlt');
                $body = substr($repo, $pos, 2200);
                assertTrue(str_contains($body, "->delete('flz_bq_template_modules')"), 'Module der Vorlage werden mitgeloescht');
                assertTrue(str_contains($body, "->delete('flz_bq_templates')"), 'Vorlage wird geloescht');
                assertTrue(!str_contains($body, 'flz_bq_runs'), 'Run-Snapshots duerfen nicht angefasst werden');
                assertTrue(str_contains($body, "self::CENTRAL_KEY"), 'central-Schutz serverseitig');
                $posC = strpos($repo, 'public function create(string $key, string $title, string $actorUid): array');
                assertTrue($posC !== false, 'Repository create fehlt');
                $bodyC = substr($repo, $posC, 1800);
                assertTrue(str_contains($bodyC, "'version' =>") && str_contains($bodyC, 'PARAM_INT'), 'create legt Version 1 an');
                assertTrue(str_contains($bodyC, 'flz_bq_template_key_uniq'), 'Unique-Verletzung wird sauber als DomainException gemeldet');
            });

            TestRunner::test('Z28.5 Template: Dropdown mit __new, Delete-Button (aria-label/title), bei central disabled, Daten-Attribute an der Bar', static function (): void {
                $tpl = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
                assertTrue(str_contains($tpl, '<option value="__new">'), 'Option __new fehlt');
                assertTrue(str_contains($tpl, 'data-template-delete'), 'Delete-Button fehlt');
                assertTrue(str_contains($tpl, "'Vorlage löschen'"), 'aria-label/title "Vorlage löschen" fehlt');
                assertTrue(str_contains($tpl, "=== 'central'): ?> disabled"), 'Button bei central muss disabled sein');
                assertTrue(str_contains($tpl, 'data-templates-bar'), 'Bar mit data-templates-bar fehlt');
                assertTrue(str_contains($tpl, 'data-selected-template-key'), 'data-selected-template-key fehlt');
                assertTrue(str_contains($tpl, 'data-template-version'), 'data-template-version fehlt');
                assertTrue(str_contains($tpl, 'data-template-module-count'), 'data-template-module-count fehlt');
            });

            TestRunner::test('Z28.6 JS: __new -> POST create + Navigation; Delete nur nach confirmDestructive -> DELETE + Navigation auf central', static function (): void {
                $js = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
                assertTrue(str_contains($js, "=== '__new'"), '__new-Zweig fehlt');
                assertTrue(str_contains($js, '/api/curriculum-template/create'), 'POST create fehlt');
                assertTrue(str_contains($js, "requesttoken: OC.requestToken"), 'CSRF-Token fehlt');
                assertTrue(str_contains($js, "searchParams.set('template', key"), 'Navigation ?template=<key> fehlt');
                assertTrue(str_contains($js, 'confirmDestructive'), 'Bestaetigungs-Dialog fehlt');
                assertTrue(str_contains($js, 'wird unwiderruflich gelöscht'), 'Konsequenztext im Dialog fehlt');
                assertTrue(str_contains($js, 'behalten ihren Snapshot'), 'Snapshot-Hinweis im Dialog fehlt');
                assertTrue(str_contains($js, "method: 'DELETE'"), 'DELETE-Request fehlt');
                assertTrue(str_contains($js, "navigateToTemplate('central')"), 'Fallback-Navigation auf central nach Loeschen fehlt');
                assertTrue(str_contains($js, "key === 'central'"), 'clientseitiger central-Schutz fehlt');
            });
        }
    }

    Z28TemplateCreateDeleteContractTest::register();
}
