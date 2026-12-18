<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use DomainException;
    use OCA\FlzBqPlanning\Contract\CurriculumTemplateStore;
    use OCA\FlzBqPlanning\Exception\ConflictException;
    use OCA\FlzBqPlanning\Service\CurriculumTemplateService;

    /**
     * Z32 Memory-Store: emuliert das echte Repository — saveTitle/saveDayTimes
     * pruefen die Version gegen die Ziel-Vorlage (templateKey, Default central).
     */
    final class Z32MemoryTemplateStore implements CurriculumTemplateStore {
        /** @var array<string,array<string,mixed>> */
        public array $templates = [
            'central' => ['id' => 1, 'key' => 'central', 'title' => 'Central', 'version' => 10, 'dayTimes' => ['start' => '08:00', 'end' => '16:00'], 'modules' => []],
            'vorlage-b' => ['id' => 2, 'key' => 'vorlage-b', 'title' => 'Neue Vorlage', 'version' => 1, 'dayTimes' => ['start' => '08:00', 'end' => '16:00'], 'modules' => []],
        ];
        public array $titleCalls = [];
        public array $dayTimeCalls = [];

        public function current(): ?array { return $this->findByKey('central'); }
        public function list(): array { return array_values(array_map(static fn($t) => ['id' => $t['id'], 'key' => $t['key'], 'title' => $t['title'], 'version' => $t['version'], 'moduleCount' => count($t['modules'])], $this->templates)); }
        public function findByKey(string $key): ?array { return $this->templates[$key] ?? null; }
        public function poolModules(int $templateId): array { return []; }
        public function deleteModule(int $moduleId, string $actorUid): bool { return true; }
        public function create(string $key, string $title, string $actorUid): array { $t = ['id' => 99, 'key' => $key, 'title' => $title, 'version' => 1, 'dayTimes' => ['start' => '08:00', 'end' => '16:00'], 'modules' => []]; $this->templates[$key] = $t; return $t; }
        public function delete(string $key, string $actorUid): bool { unset($this->templates[$key]); return true; }
        public function save(string $title, array $modules, int $expectedVersion, string $actorUid): array { return $this->current(); }
        public function addModule(string $moduleKey, string $title, int $minutes, string $color, ?int $dayIndex, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null, ?int $lecturerId = null, ?string $lecturerExternal = null, ?string $lecturerMode = null): array { return $this->findByKey($templateKey ?? 'central'); }
        public function moveModule(int $moduleId, ?int $dayIndex, ?int $beforeModuleId, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null): array { return $this->findByKey($templateKey ?? 'central'); }
        public function updateModule(int $moduleId, string $title, int $minutes, string $color, ?int $dayIndex, ?int $expectedVersion, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null, ?int $lecturerId = null, ?string $lecturerExternal = null, ?string $lecturerMode = null): array { return $this->findByKey($templateKey ?? 'central'); }

        public function saveTitle(string $title, int $expectedVersion, string $actorUid, ?string $templateKey = null): array {
            $key = trim((string)$templateKey) === '' ? 'central' : trim((string)$templateKey);
            $this->titleCalls[] = ['title' => $title, 'expectedVersion' => $expectedVersion, 'templateKey' => $key];
            $tpl = $this->templates[$key] ?? null;
            if ($tpl === null) {
                throw new DomainException('Die Curriculum-Vorlage wurde nicht gefunden.');
            }
            if ((int)$tpl['version'] !== $expectedVersion) {
                throw new ConflictException('version_conflict');
            }
            $this->templates[$key]['title'] = $title;
            $this->templates[$key]['version'] = $tpl['version'] + 1;
            return $this->templates[$key];
        }

        public function saveDayTimes(array $dayTimes, ?int $expectedVersion, string $actorUid, ?string $templateKey = null): array {
            $key = trim((string)$templateKey) === '' ? 'central' : trim((string)$templateKey);
            $this->dayTimeCalls[] = ['dayTimes' => $dayTimes, 'expectedVersion' => $expectedVersion, 'templateKey' => $key];
            $tpl = $this->templates[$key] ?? null;
            if ($tpl === null) {
                throw new DomainException('Die Curriculum-Vorlage wurde nicht gefunden.');
            }
            if ($expectedVersion !== null && (int)$tpl['version'] !== $expectedVersion) {
                throw new ConflictException('version_conflict');
            }
            $this->templates[$key]['dayTimes'] = ['start' => $dayTimes['start'], 'end' => $dayTimes['end']];
            $this->templates[$key]['version'] = $tpl['version'] + 1;
            return $this->templates[$key];
        }
    }

    final class Z32TemplateRenameContractTest {
        public static function register(): void {
            TestRunner::test('Z32.1 Service rename: non-central Vorlage (templateKey) wird umbenannt, central bleibt unveraendert', static function (): void {
                $store = new Z32MemoryTemplateStore();
                $service = new CurriculumTemplateService();
                $result = $service->rename($store, 'Vorplanung 2027', 1, 'planner-a', 'vorlage-b');
                assertSame('Vorplanung 2027', $result['title'] ?? '', 'Antwort-Titel fehlt');
                assertSame('Vorplanung 2027', $store->templates['vorlage-b']['title'], 'vorlage-b nicht umbenannt');
                assertSame(2, (int)$store->templates['vorlage-b']['version'], 'Version von vorlage-b nicht erhoeht');
                assertSame('Central', $store->templates['central']['title'], 'central darf nicht angefasst werden');
                assertSame(10, (int)$store->templates['central']['version'], 'central-Version darf nicht geaendert werden');
                assertSame('vorlage-b', $store->titleCalls[0]['templateKey'] ?? '', 'templateKey wurde nicht an saveTitle durchgereicht');
            });

            TestRunner::test('Z32.2 Service rename: Versionskonflikt gegen die RICHTIGE Vorlage -> ConflictException', static function (): void {
                $store = new Z32MemoryTemplateStore();
                $service = new CurriculumTemplateService();
                // vorlage-b hat Version 1 — expectedVersion 99 muss gegen vorlage-b (nicht central v10) geprueft werden
                assertThrows(static function () use ($service, $store): void {
                    $service->rename($store, ' Egal', 99, 'planner-a', 'vorlage-b');
                }, ConflictException::class);
                assertSame('Neue Vorlage', $store->templates['vorlage-b']['title'], 'Titel darf bei Konflikt nicht geaendert sein');
            });

            TestRunner::test('Z32.3 Service rename: unbekannter templateKey -> DomainException', static function (): void {
                $store = new Z32MemoryTemplateStore();
                $service = new CurriculumTemplateService();
                assertThrows(static function () use ($service, $store): void {
                    $service->rename($store, ' Egal', 1, 'planner-a', 'gibts-nicht');
                }, DomainException::class);
            });

            TestRunner::test('Z32.4 Service rename: central (Default ohne templateKey) funktioniert unveraendert', static function (): void {
                $store = new Z32MemoryTemplateStore();
                $service = new CurriculumTemplateService();
                $result = $service->rename($store, 'Live Fix Check 2', 10, 'planner-a');
                assertSame('Live Fix Check 2', $result['title'] ?? '', 'central-Rename ohne templateKey gebrochen');
                assertSame('central', $store->titleCalls[0]['templateKey'] ?? '', 'Default-Key muss central sein');
                assertSame('Neue Vorlage', $store->templates['vorlage-b']['title'], 'vorlage-b darf nicht angefasst werden');
            });

            TestRunner::test('Z32.5 Service saveDayTimes: Ziel-Vorlage aus templateKey (nicht central)', static function (): void {
                $store = new Z32MemoryTemplateStore();
                $service = new CurriculumTemplateService();
                $result = $service->saveDayTimes($store, ['start' => '09:00', 'end' => '17:00'], 1, 'planner-a', 'vorlage-b');
                assertSame('09:00', $result['dayTimes']['start'] ?? '', 'dayTimes-Antwort ohne start');
                assertSame('09:00', $store->templates['vorlage-b']['dayTimes']['start'], 'vorlage-b dayTimes nicht gespeichert');
                assertSame('08:00', $store->templates['central']['dayTimes']['start'], 'central dayTimes darf nicht geaendert werden');
                assertSame('vorlage-b', $store->dayTimeCalls[0]['templateKey'] ?? '', 'templateKey nicht an saveDayTimes durchgereicht');
            });

            TestRunner::test('Z32.6 Controller/JS-Vertrag: save() reicht templateKey an rename durch, Titelfeld-Request traegt ?template=', static function (): void {
                $controllerSrc = (string)file_get_contents(__DIR__ . '/../lib/Controller/CurriculumTemplateController.php');
                assertTrue(str_contains($controllerSrc, 'templateKeyFromRequest'), 'Z32: Controller ohne templateKeyFromRequest');
                // rename-Aufruf im save() muss den Request-Key mitfuehren
                assertTrue((bool)preg_match('/service->rename\([\s\S]{0,400}?templateKeyFromRequest\(\)/', $controllerSrc), 'Z32: rename() im Controller ohne templateKeyFromRequest');
                $jsSrc = (string)file_get_contents(__DIR__ . '/../js/main.js');
                assertTrue((bool)preg_match('/data-curriculum-template-form[\s\S]{0,600}?templateQuery\(\)/', $jsSrc) || str_contains($jsSrc, "data-endpoint=\"/api/curriculum-template\" + templateQuery()"), 'Z32: Titelfeld-Submit ohne templateQuery()');
                assertTrue(str_contains($jsSrc, "day-times' + templateQuery()") || (bool)preg_match('/day-times`\$\{templateQuery\(\)\}|day-times\'\s*\+\s*templateQuery\(\)/', $jsSrc), 'Z32: day-times-Request ohne templateQuery()');
            });
        }
    }

    Z32TemplateRenameContractTest::register();
}
