<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use DomainException;
use OCA\FlzBqPlanning\Contract\CurriculumTemplateStore;
use OCA\FlzBqPlanning\Service\CurriculumTemplateService;

final class MemoryCurriculumTemplateStore implements CurriculumTemplateStore {
    /** @var array<string,mixed>|null */
    public ?array $value = null;
    public int $writes = 0;

    public function current(): ?array { return $this->value; }

    public function findByKey(string $key): ?array {
        return $this->value !== null && (string)$this->value['key'] === $key ? $this->value : null;
    }


        public function poolModules(int $templateId): array {
            $placed = array_map(static fn($m) => (string)($m['moduleId'] ?? $m['id'] ?? ''), ($this->value ?? [])['modules'] ?? ($this->templates['central']['modules'] ?? []));
            return array_values(array_filter($this->globalModules ?? [], static fn($m) => !in_array((string)$m['id'], $placed, true)));
        }
        public function deleteModule(int $moduleId, string $actorUid): bool {
            if (isset($this->value)) { $this->value['modules'] = array_values(array_filter($this->value['modules'] ?? [], static fn($m) => (int)($m['moduleId'] ?? $m['id']) !== $moduleId)); } elseif (isset($this->templates)) { foreach ($this->templates as $k => $t) { $this->templates[$k]['modules'] = array_values(array_filter($t['modules'] ?? [], static fn($m) => (int)($m['moduleId'] ?? $m['id']) !== $moduleId)); } }
            return true;
        }
    public function create(string $key, string $title, string $actorUid): array {
        $this->value = [
            'id' => 2,
            'key' => $key,
            'title' => $title,
            'version' => 1,
            'modules' => [],
        ];
        return $this->value;
    }

    public function delete(string $key, string $actorUid): bool {
        if ($this->value === null || (string)$this->value['key'] !== $key) return false;
        $this->value = null;
        return true;
    }

    public function list(): array {
        return $this->value === null ? [] : [[
            'id' => (int)$this->value['id'],
            'key' => (string)$this->value['key'],
            'title' => (string)$this->value['title'],
            'version' => (int)$this->value['version'],
            'moduleCount' => count($this->value['modules'] ?? []),
        ]];
    }

    public function save(string $title, array $modules, int $expectedVersion, string $actorUid): array {
        if (($this->value === null && $expectedVersion !== 0)
            || ($this->value !== null && (int)$this->value['version'] !== $expectedVersion)) {
            throw new DomainException('stale');
        }
        $this->writes++;
        $this->value = [
            'id' => 1,
            'key' => 'central',
            'title' => $title,
            'version' => $expectedVersion + 1,
            'modules' => array_values($modules),
        ];
        return $this->value;
    }

    public function addModule(string $moduleKey, string $title, int $minutes, string $color, ?int $dayIndex, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null, ?int $lecturerId = null, ?string $lecturerExternal = null, ?string $lecturerMode = null): array {
        $this->writes++;
        $this->value['modules'][] = ['moduleKey' => $moduleKey, 'title' => $title, 'minutes' => $minutes, 'color' => $color, 'dayIndex' => $dayIndex, 'startsAt' => $startsAt, 'endsAt' => $endsAt];
        $this->value['version']++;
        return $this->value;
    }

    public function moveModule(int $moduleId, ?int $dayIndex, ?int $beforeModuleId, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null): array {
        $this->writes++;
        $this->value['version']++;
        return $this->value;
    }

    public function updateModule(int $moduleId, string $title, int $minutes, string $color, ?int $dayIndex, ?int $expectedVersion, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null, ?int $lecturerId = null, ?string $lecturerExternal = null, ?string $lecturerMode = null): array {
        $this->writes++;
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

TestRunner::test('central curriculum template validates semantic modules and versions writes', static function (): void {
    $store = new MemoryCurriculumTemplateStore();
    $service = new CurriculumTemplateService();
    $created = $service->save($store, 'Basisqualifizierung', [
        ['moduleKey' => 'pflege', 'title' => 'Pflege', 'minutes' => 180],
        ['moduleKey' => 'recht', 'title' => 'Recht', 'minutes' => 90],
    ], 0, 'planner-a');
    assertSame(1, $created['version']);
    assertSame(['pflege', 'recht'], array_column($created['modules'], 'moduleKey'));

    $updated = $service->save($store, 'Basisqualifizierung 2027', [
        ['moduleKey' => 'recht', 'title' => 'Arbeitsrecht', 'minutes' => 120],
    ], 1, 'planner-b');
    assertSame(2, $updated['version']);
    assertSame('Arbeitsrecht', $updated['modules'][0]['title']);
});

TestRunner::test('invalid duplicate and stale curriculum writes have no side effect', static function (): void {
    $store = new MemoryCurriculumTemplateStore();
    $service = new CurriculumTemplateService();
    $service->save($store, 'Basisqualifizierung', [
        ['moduleKey' => 'pflege', 'title' => 'Pflege', 'minutes' => 180],
    ], 0, 'planner-a');
    $before = $store->value;

    foreach ([
        [],
        [['moduleKey' => 'PFLEGE', 'title' => 'Pflege', 'minutes' => 180]],
        [
            ['moduleKey' => 'pflege', 'title' => 'Pflege', 'minutes' => 180],
            ['moduleKey' => 'pflege', 'title' => 'Doppelt', 'minutes' => 60],
        ],
        [['moduleKey' => 'pflege', 'title' => '', 'minutes' => 180]],
        [['moduleKey' => 'pflege', 'title' => 'Pflege', 'minutes' => 0]],
    ] as $modules) {
        assertThrows(
            static fn () => $service->save($store, 'Basisqualifizierung', $modules, 1, 'planner-a'),
            DomainException::class,
        );
        assertSame($before, $store->value);
    }
    assertThrows(
        static fn () => $service->save($store, 'Basisqualifizierung', [
            ['moduleKey' => 'pflege', 'title' => 'Pflege', 'minutes' => 180],
        ], 0, 'planner-a'),
        DomainException::class,
    );
    assertSame($before, $store->value);
    assertSame(1, $store->writes);
});
