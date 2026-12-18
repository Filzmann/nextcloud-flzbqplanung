<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use DomainException;
use OCA\FlzBqPlanning\Contract\RunStore;
use OCA\FlzBqPlanning\Domain\Scheduling\PlanningRules;
use OCA\FlzBqPlanning\Service\RunService;

final class MemoryRunStore implements RunStore {
    /** @var array<int,array<string,mixed>> */
    public array $runRows = [];
    /** @var array<int,array<string,mixed>> */
    public array $moduleRows = [];
    public int $statusWrites = 0;

    public function createRun(array $run): int {
        $id = count($this->runRows) + 1;
        $this->runRows[$id] = ['id' => $id, 'version' => 1, 'status' => 'draft', 'templateAssigned' => 0] + $run;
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
        // Z50: archivierte Runs (deletedAt gesetzt) tauchen nicht mehr in den aktiven Listen auf
        return array_values(array_filter(
            $this->runRows,
            static fn (array $run): bool => empty($run['deletedAt']),
        ));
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
        if (($this->runRows[$runId]['status'] ?? '') !== 'draft'
            || ($this->runRows[$runId]['version'] ?? 0) !== $expectedVersion) {
            throw new DomainException('stale');
        }
        foreach ($orderedModuleIds as $position => $moduleId) {
            if (($this->moduleRows[$moduleId]['runId'] ?? 0) !== $runId) {
                throw new DomainException('foreign');
            }
            $this->moduleRows[$moduleId]['position'] = $position;
            $this->moduleRows[$moduleId]['version']++;
        }
        $this->runRows[$runId]['version']++;
        usort($this->moduleRows, static fn (array $first, array $second): int => ($first['position'] ?? 0) <=> ($second['position'] ?? 0));
        return $this->modules($runId);
    }

    public function changeStatus(int $runId, string $from, string $to, int $expectedVersion, string $actorUid): array {
        $run = $this->runRows[$runId];
        if ($run['status'] !== $from || $run['version'] !== $expectedVersion) {
            throw new DomainException('stale');
        }
        $this->statusWrites++;
        $this->runRows[$runId]['status'] = $to;
        $this->runRows[$runId]['version']++;
        return $this->runRows[$runId];
    }

    public function assignTemplate(
        int $runId,
        ?int $templateId,
        int $templateVersion,
        array $modules,
        int $expectedVersion,
        string $actorUid,
    ): array {
        if (($this->runRows[$runId]['status'] ?? '') !== 'draft'
            || ($this->runRows[$runId]['version'] ?? 0) !== $expectedVersion) {
            throw new DomainException('stale');
        }
        // alte Snapshot-Module des Runs ersetzen
        foreach ($this->moduleRows as $moduleId => $module) {
            if (($module['runId'] ?? 0) === $runId) {
                unset($this->moduleRows[$moduleId]);
            }
        }
        $position = 0;
        foreach ($modules as $module) {
            $position++;
            $id = count($this->moduleRows) + 1;
            $this->moduleRows[$id] = [
                'id' => $id,
                'runId' => $runId,
                'version' => 1,
                'position' => $position,
                'scheduleStatus' => 'unscheduled',
            ] + $module;
        }
        $this->runRows[$runId]['templateId'] = $templateId;
        $this->runRows[$runId]['templateVersion'] = $templateVersion;
        $this->runRows[$runId]['templateAssigned'] = 1;
        $this->runRows[$runId]['version']++;
        return $this->runRows[$runId];
    }

    public function deleteModule(int $runId, int $moduleId, int $expectedRunVersion, string $actorUid): array {
        if (($this->runRows[$runId]['status'] ?? '') !== 'draft'
            || ($this->runRows[$runId]['version'] ?? 0) !== $expectedRunVersion
            || ($this->moduleRows[$moduleId]['runId'] ?? 0) !== $runId) {
            throw new DomainException('stale');
        }
        unset($this->moduleRows[$moduleId]);
        $this->runRows[$runId]['version']++;
        return $this->runRows[$runId];
    }

    public function deleteRun(int $runId, bool $archive, string $actorUid): array {
        if (!isset($this->runRows[$runId])) {
            throw new DomainException('Der BQ-Durchlauf wurde nicht gefunden.');
        }
        if ($archive) {
            if (!empty($this->runRows[$runId]['deletedAt'])) {
                return ['mode' => 'archived', 'changed' => false];
            }
            $this->runRows[$runId]['deletedAt'] = '2026-12-18 00:00:00';
            $this->runRows[$runId]['version']++;
            return ['mode' => 'archived', 'changed' => true];
        }
        // totale Löschung: Run + Modul-Platzierungen weg
        unset($this->runRows[$runId]);
        foreach ($this->moduleRows as $moduleId => $module) {
            if (($module['runId'] ?? 0) === $runId) {
                unset($this->moduleRows[$moduleId]);
            }
        }
        return ['mode' => 'deleted', 'changed' => true];
    }

    public function runIncludingArchived(int $runId): ?array {
        return $this->runRows[$runId] ?? null;
    }
}

TestRunner::test('regular BQ capacity is capped at ten without a waitlist', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService();
    $rules = new PlanningRules();

    $id = $service->createRun($store, 'BQ 09/26', '2026-09-11', '2026-09-18', 10, $rules, 'hr-user');
    assertSame(10, $store->runRows[$id]['capacity']);
    assertThrows(
        static fn () => $service->createRun($store, 'Zu groß', '2026-09-11', '2026-09-18', 11, $rules, 'hr-user'),
        DomainException::class,
    );
    assertSame(1, count($store->runRows));
});

TestRunner::test('Z45.1: run duration counts Monday through Saturday (Sundays excluded) and honors the configured start weekday', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService();

    $service->createRun($store, 'BQ Freitag', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'hr-user');
    assertThrows(
        static fn () => $service->createRun($store, 'Falsche Dauer', '2026-09-11', '2026-09-17', 10, new PlanningRules(), 'hr-user'),
        DomainException::class,
    );
    assertThrows(
        static fn () => $service->createRun($store, 'Falscher Start', '2026-09-14', '2026-09-22', 10, new PlanningRules(), 'hr-user'),
        DomainException::class,
    );
});

TestRunner::test('catch-up capacity belongs to a scheduled module and not to the whole run', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService();
    $runId = $service->createRun($store, 'BQ 09/26', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'hr-user');

    $moduleId = $service->addModule(
        $store,
        $runId,
        'pflege-1',
        'Pflege 1',
        180,
        '2026-09-11',
        '09:00',
        '12:00',
        3,
        1,
        'hr-user',
    );
    assertSame(3, $store->moduleRows[$moduleId]['additionalCapacity']);
    assertTrue(!array_key_exists('additionalCapacity', $store->runRows[$runId]));
    assertThrows(
        static fn () => $service->addModule($store, $runId, 'x', 'X', 30, '2026-09-11', '09:00', '09:30', 11, 2, 'hr-user'),
        DomainException::class,
    );
});

TestRunner::test('only a complete draft can be published and rejected publication has no side effect', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService();
    $runId = $service->createRun($store, 'BQ 09/26', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'hr-user');

    assertThrows(static fn () => $service->publish($store, $runId, 1, 'hr-user'), DomainException::class);
    assertSame(0, $store->statusWrites);
    $service->addModule($store, $runId, 'pflege-1', 'Pflege 1', 180, '2026-09-11', '09:00', '12:00', 0, 1, 'hr-user');
    $published = $service->publish($store, $runId, 2, 'hr-user');
    assertSame('published', $published['status']);
    assertThrows(static fn () => $service->publish($store, $runId, 3, 'hr-user'), DomainException::class);
    assertSame(1, $store->statusWrites);
});

TestRunner::test('a current draft module can be edited with both optimistic versions', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService();
    $runId = $service->createRun($store, 'BQ 09/26', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'planner');
    $moduleId = $service->addModule($store, $runId, 'pflege-1', 'Pflege 1', 180, '2026-09-11', '09:00', '12:00', 0, 1, 'planner');

    $service->updateModule(
        $store,
        $runId,
        $moduleId,
        'Pflege und Begleitung',
        150,
        '2026-09-14',
        '09:30',
        '12:00',
        2,
        2,
        1,
        'planner',
    );

    assertSame('Pflege und Begleitung', $store->moduleRows[$moduleId]['title']);
    assertSame('2026-09-14', $store->moduleRows[$moduleId]['date']);
    assertSame(2, $store->moduleRows[$moduleId]['additionalCapacity']);
    assertSame(3, $store->runRows[$runId]['version']);
    assertSame(2, $store->moduleRows[$moduleId]['version']);
});

TestRunner::test('published stale and foreign module edits have no side effect', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService();
    $firstRun = $service->createRun($store, 'BQ 09/26', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'planner');
    $moduleId = $service->addModule($store, $firstRun, 'pflege-1', 'Pflege 1', 180, '2026-09-11', '09:00', '12:00', 0, 1, 'planner');
    $secondRun = $service->createRun($store, 'BQ 10/26', '2026-10-09', '2026-10-16', 10, new PlanningRules(), 'planner');
    $before = $store->moduleRows[$moduleId];

    assertThrows(
        static fn () => $service->updateModule($store, $secondRun, $moduleId, 'Fremd', 180, '2026-10-09', '09:00', '12:00', 0, 1, 1, 'planner'),
        DomainException::class,
    );
    assertSame($before, $store->moduleRows[$moduleId]);

    $store->runRows[$firstRun]['status'] = 'published';
    assertThrows(
        static fn () => $service->updateModule($store, $firstRun, $moduleId, 'Veröffentlicht', 180, '2026-09-11', '09:00', '12:00', 0, 2, 1, 'planner'),
        DomainException::class,
    );
    assertSame($before, $store->moduleRows[$moduleId]);

    $store->runRows[$firstRun]['status'] = 'draft';
    assertThrows(
        static fn () => $service->updateModule($store, $firstRun, $moduleId, 'Veraltet', 180, '2026-09-11', '09:00', '12:00', 0, 1, 1, 'planner'),
        DomainException::class,
    );
    assertSame($before, $store->moduleRows[$moduleId]);
});

TestRunner::test('module overlap detection reports real intersections but not adjacent slots', static function (): void {
    $service = new RunService();
    $conflicts = $service->moduleConflicts([
        ['id' => 1, 'date' => '2026-09-11', 'startsAt' => '09:00', 'endsAt' => '10:00'],
        ['id' => 2, 'date' => '2026-09-11', 'startsAt' => '09:30', 'endsAt' => '10:30'],
        ['id' => 3, 'date' => '2026-09-11', 'startsAt' => '10:30', 'endsAt' => '11:30'],
        ['id' => 4, 'date' => '2026-09-14', 'startsAt' => '09:30', 'endsAt' => '10:30'],
    ]);

    assertSame([['firstModuleId' => 1, 'secondModuleId' => 2]], $conflicts);
});

TestRunner::test('current draft run details can be updated without replacing the run identity', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService();
    $runId = $service->createRun($store, 'BQ 09/26', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'planner');

    $updated = $service->updateRun(
        $store,
        $runId,
        'BQ September 2026',
        '2026-10-09',
        '2026-10-16',
        8,
        1,
        new PlanningRules(),
        'planner',
    );

    assertSame($runId, $updated['id']);
    assertSame('BQ September 2026', $store->runRows[$runId]['label']);
    assertSame('2026-10-09', $store->runRows[$runId]['startsOn']);
    assertSame(8, $store->runRows[$runId]['capacity']);
    assertSame(2, $store->runRows[$runId]['version']);
});

TestRunner::test('run update rejects published stale and module-excluding changes without writes', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService();
    $runId = $service->createRun($store, 'BQ 09/26', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'planner');
    $service->addModule($store, $runId, 'pflege-1', 'Pflege 1', 180, '2026-09-11', '09:00', '12:00', 0, 1, 'planner');
    $before = $store->runRows[$runId];

    assertThrows(
        static fn () => $service->updateRun($store, $runId, 'Zu spät', '2026-09-18', '2026-09-28', 10, 2, new PlanningRules(), 'planner'),
        DomainException::class,
    );
    assertSame($before, $store->runRows[$runId]);

    assertThrows(
        static fn () => $service->updateRun($store, $runId, 'Veraltet', '2026-09-11', '2026-09-18', 10, 1, new PlanningRules(), 'planner'),
        DomainException::class,
    );
    assertSame($before, $store->runRows[$runId]);

    $store->runRows[$runId]['status'] = 'published';
    $published = $store->runRows[$runId];
    assertThrows(
        static fn () => $service->updateRun($store, $runId, 'Publiziert', '2026-09-11', '2026-09-18', 10, 2, new PlanningRules(), 'planner'),
        DomainException::class,
    );
    assertSame($published, $store->runRows[$runId]);
});

TestRunner::test('draft modules move one position while preserving the complete module set', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService();
    $runId = $service->createRun($store, 'BQ 09/26', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'planner');
    $first = $service->addModule($store, $runId, 'eins', 'Eins', 60, '2026-09-11', '09:00', '10:00', 0, 1, 'planner');
    $second = $service->addModule($store, $runId, 'zwei', 'Zwei', 60, '2026-09-11', '10:00', '11:00', 0, 2, 'planner');
    $third = $service->addModule($store, $runId, 'drei', 'Drei', 60, '2026-09-11', '11:00', '12:00', 0, 3, 'planner');

    $moved = $service->moveModule($store, $runId, $third, 'up', 4, 'planner');

    assertSame([$first, $third, $second], array_column($moved, 'id'));
    assertSame(5, $store->runRows[$runId]['version']);
});

TestRunner::test('invalid stale foreign and boundary module moves have no side effect', static function (): void {
    $store = new MemoryRunStore();
    $service = new RunService();
    $runId = $service->createRun($store, 'BQ 09/26', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'planner');
    $first = $service->addModule($store, $runId, 'eins', 'Eins', 60, '2026-09-11', '09:00', '10:00', 0, 1, 'planner');
    $second = $service->addModule($store, $runId, 'zwei', 'Zwei', 60, '2026-09-11', '10:00', '11:00', 0, 2, 'planner');
    $beforeModules = $store->moduleRows;
    $beforeRun = $store->runRows[$runId];

    foreach ([
        [$first, 'up', 3],
        [$second, 'sideways', 3],
        [999, 'down', 3],
        [$second, 'up', 2],
    ] as [$moduleId, $direction, $version]) {
        assertThrows(
            static fn () => $service->moveModule($store, $runId, $moduleId, $direction, $version, 'planner'),
            DomainException::class,
        );
        assertSame($beforeModules, $store->moduleRows);
        assertSame($beforeRun, $store->runRows[$runId]);
    }
});
