<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use DomainException;
    use OCA\FlzBqPlanning\Contract\CurriculumTemplateStore;
    use OCA\FlzBqPlanning\Exception\ConflictException;
    use OCA\FlzBqPlanning\Service\CurriculumTemplateService;

    /** Lokaler Store-Stub (Z8MemoryTemplateStore wird erst spaeter geladen). */
    final class Z10MemoryTemplateStore implements CurriculumTemplateStore {
        public array $value = ['id' => 1, 'key' => 'central', 'title' => 'Basisqualifizierung', 'version' => 7, 'dayTimes' => ['start' => '08:00', 'end' => '16:00'], 'modules' => [['id' => 6, 'moduleKey' => 'm1', 'title' => 'Modul 1', 'minutes' => 90]]];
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
        public function list(): array { return [$this->value]; }
        public function save(string $title, array $modules, int $expectedVersion, string $actorUid): array { $this->value['title'] = $title; $this->value['modules'] = $modules; $this->value['version']++; return $this->value; }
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
        public function saveDayTimes(array $dayTimes, ?int $expectedVersion, string $actorUid, ?string $templateKey = null): array { $this->value['dayTimes'] = $dayTimes; $this->value['version']++; return $this->value; }
    }

    final class Z10VorlagenTabLayoutContractTest {
        public static function register(): void {
            TestRunner::test('Z10.1 rename: Titel aendern ohne Module, Version wird erhoeht', static function (): void {
                $store = new Z10MemoryTemplateStore();
                $service = new CurriculumTemplateService();
                $result = $service->rename($store, 'Live Fix Check', 7, 'admin');
                assertSame('Live Fix Check', $result['title'], 'Titel uebernommen');
                assertSame(8, $result['version'], 'Version erhoeht');
                assertSame(1, count($result['modules']), 'Module bleiben unveraendert');
            });

            TestRunner::test('Z10.2 rename: Validierung + 409 bei Versionskonflikt', static function (): void {
                $store = new Z10MemoryTemplateStore();
                $service = new CurriculumTemplateService();
                assertThrows(static fn () => $service->rename($store, '  ', 7, 'admin'), DomainException::class);
                assertThrows(static fn () => $service->rename($store, 'Zu langer Titel ' . str_repeat('x', 130), 7, 'admin'), DomainException::class);
                assertThrows(static fn () => $service->rename($store, 'Neu', 999, 'admin'), ConflictException::class);
                assertThrows(static fn () => $service->rename($store, 'Neu', 7, ''), DomainException::class);
            });

            TestRunner::test('Z10.3 Vertrag: saveTitle im Store/Repository, Controller akzeptiert modules=null als Titel-Update', static function (): void {
                $ref = new \ReflectionMethod(\OCA\FlzBqPlanning\Contract\CurriculumTemplateStore::class, 'saveTitle');
                assertTrue($ref->getNumberOfParameters() === 4, 'saveTitle(title, expectedVersion, actorUid, templateKey = null) — Z32: 4. Param templateKey');
                assertTrue(method_exists(\OCA\FlzBqPlanning\Repository\CurriculumTemplateRepository::class, 'saveTitle'), 'Repository implementiert saveTitle');
                $controller = file_get_contents(dirname(__DIR__) . '/lib/Controller/CurriculumTemplateController.php');
                assertTrue(str_contains($controller, '$modules === null'), 'Controller: modules=null -> Titel-only-Pfad');
                assertTrue(str_contains($controller, 'service->rename('), 'Controller ruft rename() auf');
            });

            TestRunner::test('Z10.4 Template: Legacy-Modulformular entfernt, Titelfeld oben, Scroll-Wrapper, Pool als details', static function (): void {
                $template = flz_bq_template_source();
                assertTrue(!str_contains($template, 'id="bq-curriculum-template-modules"'), 'Legacy-Modultabelle fehlt noch');
                assertTrue(!str_contains($template, 'data-add-curriculum-module'), 'Legacy "Modul hinzufügen"-Button fehlt noch');
                assertTrue(!str_contains($template, 'bq-curriculum-module-template'), 'Legacy <template> fuer Modulzeilen fehlt noch');
                assertTrue(str_contains($template, 'bq-template-title-form'), 'Titelfeld oben im Vorlagen-Tab fehlt');
                $posTitle = strpos($template, 'bq-template-title-form');
                $posPlaner = strpos($template, 'data-planer aria-labelledby');
                assertTrue($posTitle !== false && $posPlaner !== false && $posTitle < $posPlaner, 'Titelfeld muss oberhalb des Planers stehen');
                assertTrue(str_contains($template, 'bq-planer-scroll'), 'Scroll-Wrapper um die Wochentabelle fehlt');
                assertTrue((bool)preg_match('/<details class="[^"]*\bbq-planer-pool\b[^"]*"/', $template), 'Pool muss als <details> einklappbar sein');
                assertTrue((bool)preg_match('/<details class="[^"]*\bflz-details\b[^"]*"/', $template), 'Pool-details traegt die Shared-Basis-Klasse flz-details');
                assertTrue(str_contains($template, 'data-planer-pool'), 'Pool-Details mit data-planer-pool fehlt');
            });
        }
    }

    Z10VorlagenTabLayoutContractTest::register();
}
