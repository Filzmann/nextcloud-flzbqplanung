<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use DomainException;
use OCA\FlzBqPlanning\Contract\TeachingStore;
use OCA\FlzBqPlanning\Service\TeachingService;

final class MemoryTeachingStore implements TeachingStore {
    public array $lecturerRows = [];
    public array $runRows = [1 => ['id' => 1, 'status' => 'draft', 'version' => 1, 'leadLecturerId' => null]];
    public array $moduleRows = [4 => ['id' => 4, 'runId' => 1, 'version' => 1, 'lecturerId' => null]];
    public array $requestRows = [];
    public int $transitionWrites = 0;

    public function createLecturer(array $lecturer): int {
        $id = count($this->lecturerRows) + 1;
        $this->lecturerRows[$id] = ['id' => $id, 'version' => 1, 'active' => true] + $lecturer;
        return $id;
    }

    public function lecturers(?string $kind = null): array {
        $rows = array_values($this->lecturerRows);
        return $kind === null ? $rows : array_values(array_filter($rows, static fn(array $row): bool => ($row['kind'] ?? null) === $kind));
    }
    public function lecturer(int $lecturerId): array { return $this->lecturerRows[$lecturerId]; }
    public function updateLecturerStatus(int $lecturerId, bool $fromActive, bool $toActive, int $expectedVersion, string $actorUid): array {
        $lecturer = $this->lecturerRows[$lecturerId];
        if ($lecturer['active'] !== $fromActive || $lecturer['version'] !== $expectedVersion) throw new DomainException('stale');
        $this->lecturerRows[$lecturerId]['active'] = $toActive;
        $this->lecturerRows[$lecturerId]['version']++;
        return $this->lecturerRows[$lecturerId];
    }
    public function run(int $runId): array { return $this->runRows[$runId]; }
    public function module(int $moduleId): array { return $this->moduleRows[$moduleId]; }

    public function setLead(int $runId, int $lecturerId, int $expectedVersion, string $actorUid): array {
        if ($this->runRows[$runId]['version'] !== $expectedVersion) throw new DomainException('stale');
        $this->runRows[$runId]['leadLecturerId'] = $lecturerId;
        $this->runRows[$runId]['version']++;
        return $this->runRows[$runId];
    }
    public function setLeadOnModules(int $runId, int $lecturerId): int {
        $n = 0;
        foreach ($this->moduleRows as $id => $row) {
            if (($row['runId'] ?? null) === $runId && ($row['lecturerMode'] ?? 'none') === 'lead') {
                $this->moduleRows[$id]['lecturerId'] = $lecturerId;
                $n++;
            }
        }
        return $n;
    }

    public function activeRequestForModule(int $moduleId): ?array {
        foreach ($this->requestRows as $request) {
            if ($request['moduleId'] === $moduleId && in_array($request['status'], ['requested', 'confirmed'], true)) return $request;
        }
        return null;
    }

    public function createRequest(array $request, int $expectedRunVersion, int $expectedModuleVersion, string $actorUid): int {
        if ($this->runRows[1]['version'] !== $expectedRunVersion) throw new DomainException('stale');
        if ($this->moduleRows[$request['moduleId']]['version'] !== $expectedModuleVersion) throw new DomainException('stale');
        $id = count($this->requestRows) + 1;
        $this->requestRows[$id] = ['id' => $id, 'version' => 1] + $request;
        $this->moduleRows[$request['moduleId']]['version']++;
        $this->runRows[1]['version']++;
        return $id;
    }

    public function request(int $requestId): array { return $this->requestRows[$requestId]; }
    public function requests(): array { return array_values($this->requestRows); }

    public function transitionRequest(int $requestId, string $from, string $to, int $expectedVersion, string $actorUid, string $assignmentAction): array {
        $request = $this->requestRows[$requestId];
        if ($request['status'] !== $from || $request['version'] !== $expectedVersion) throw new DomainException('stale');
        $this->transitionWrites++;
        $this->requestRows[$requestId]['status'] = $to;
        $this->requestRows[$requestId]['version']++;
        if ($assignmentAction === 'assign') $this->moduleRows[$request['moduleId']]['lecturerId'] = $request['lecturerId'];
        if ($assignmentAction === 'clear' && $this->moduleRows[$request['moduleId']]['lecturerId'] === $request['lecturerId']) {
            $this->moduleRows[$request['moduleId']]['lecturerId'] = null;
        }
        return $this->requestRows[$requestId];
    }

    public function updateLecturer(int $lecturerId, array $fields, int $expectedVersion, string $actorUid): array {
        $row = $this->lecturerRows[$lecturerId] ?? ($this->rows[$lecturerId] ?? null);
        if ($row === null) throw new \DomainException('unbekannte Dozentin');
        if ((int)($row['version'] ?? 1) !== $expectedVersion) throw new \DomainException('stale');
        foreach ($fields as $k => $v) { $row[$k] = $v; }
        $row['version'] = (int)($row['version'] ?? 1) + 1;
        if (isset($this->lecturerRows[$lecturerId])) { $this->lecturerRows[$lecturerId] = $row; } else { $this->rows[$lecturerId] = $row; }
        return $row;
    }
    public function setRunAssignment(int $runId, int $lecturerId, string $status, ?string $comment, string $actorUid): array {
        foreach ($this->requestRows as $id => $row) {
            if (($row['runId'] ?? null) === $runId && (int)$row['lecturerId'] === $lecturerId && ($row['moduleId'] ?? null) === null) {
                $this->requestRows[$id]['status'] = $status;
                $this->requestRows[$id]['comment'] = $comment;
                $this->requestRows[$id]['version'] = ($row['version'] ?? 1) + 1;
                return $this->requestRows[$id];
            }
        }
        $id = count($this->requestRows) + 1;
        $row = ['id' => $id, 'moduleId' => null, 'runId' => $runId, 'lecturerId' => $lecturerId, 'status' => $status, 'comment' => $comment, 'version' => 1];
        $this->requestRows[$id] = $row;
        return $row;
    }
    public function setModuleAssignment(int $moduleId, int $lecturerId, string $status, ?string $comment, string $actorUid): array {
        foreach ($this->requestRows as $id => $row) {
            if (($row['moduleId'] ?? null) === $moduleId && (int)$row['lecturerId'] === $lecturerId) {
                $this->requestRows[$id]['status'] = $status;
                $this->requestRows[$id]['comment'] = $comment;
                $this->requestRows[$id]['version'] = ($row['version'] ?? 1) + 1;
                return $this->requestRows[$id];
            }
        }
        $id = count($this->requestRows) + 1;
        $module = $this->moduleRows[$moduleId];
        $row = ['id' => $id, 'moduleId' => $moduleId, 'moduleDate' => $module['date'] ?? null, 'runId' => $module['runId'], 'lecturerId' => $lecturerId, 'status' => $status, 'comment' => $comment, 'version' => 1];
        $this->requestRows[$id] = $row;
        return $row;
    }
}

TestRunner::test('internal PFK and external lecturer keep separate minimal identities', static function (): void {
    $store = new MemoryTeachingStore();
    $service = new TeachingService();
    $internal = $service->createLecturer($store, 'internal', 'flz-demo-pfk-a', '', '', 'admin');
    $external = $service->createLecturer($store, 'external', '', 'Erika Beispiel', 'erika@example.invalid', 'admin');
    assertSame('flz-demo-pfk-a', $store->lecturerRows[$internal]['nextcloudUid']);
    assertSame(null, $store->lecturerRows[$internal]['email']);
    assertSame('Erika Beispiel', $store->lecturerRows[$external]['displayName']);
    assertSame(null, $store->lecturerRows[$external]['nextcloudUid']);
    assertThrows(static fn () => $service->createLecturer($store, 'external', '', 'Ohne Kontakt', '', 'admin'), DomainException::class);
    assertSame(2, count($store->lecturerRows));
});

TestRunner::test('only an active internal PFK can lead a draft run', static function (): void {
    $store = new MemoryTeachingStore();
    $service = new TeachingService();
    $pfk = $service->createLecturer($store, 'internal', 'flz-demo-pfk-a', '', '', 'admin');
    $external = $service->createLecturer($store, 'external', '', 'Erika Beispiel', 'erika@example.invalid', 'admin');
    $run = $service->setLead($store, 1, $pfk, 1, 'admin');
    assertSame($pfk, $run['leadLecturerId']);
    assertThrows(static fn () => $service->setLead($store, 1, $external, 2, 'admin'), DomainException::class);
});

TestRunner::test('lecturer status transitions are explicit versioned and leave rejected writes unchanged', static function (): void {
    $store = new MemoryTeachingStore();
    $service = new TeachingService();
    $lecturerId = $service->createLecturer($store, 'external', '', 'Erika Beispiel', 'erika@example.invalid', 'admin');

    $inactive = $service->updateLecturerStatus($store, $lecturerId, 'inactive', 1, 'admin');
    assertSame(false, $inactive['active']);
    assertSame(2, $inactive['version']);
    assertThrows(static fn () => $service->updateLecturerStatus($store, $lecturerId, 'active', 1, 'admin'), DomainException::class);
    assertSame(false, $store->lecturerRows[$lecturerId]['active']);
    assertThrows(static fn () => $service->updateLecturerStatus($store, $lecturerId, 'archived', 2, 'admin'), DomainException::class);
    assertSame(false, $store->lecturerRows[$lecturerId]['active']);

    $active = $service->updateLecturerStatus($store, $lecturerId, 'active', 2, 'admin');
    assertSame(true, $active['active']);
    assertSame(3, $active['version']);
});

TestRunner::test('external requests have guarded transitions and confirmation assigns only that module', static function (): void {
    $store = new MemoryTeachingStore();
    $service = new TeachingService();
    $external = $service->createLecturer($store, 'external', '', 'Erika Beispiel', 'erika@example.invalid', 'admin');
    $requestId = $service->createRequest($store, 4, $external, 1, 1, 'admin');
    assertSame('requested', $store->requestRows[$requestId]['status']);
    assertThrows(static fn () => $service->createRequest($store, 4, $external, 2, 2, 'admin'), DomainException::class);
    assertSame(1, count($store->requestRows));
    $confirmed = $service->transitionRequest($store, $requestId, 'confirmed', 1, 'admin');
    assertSame('confirmed', $confirmed['status']);
    assertSame($external, $store->moduleRows[4]['lecturerId']);
    assertThrows(static fn () => $service->transitionRequest($store, $requestId, 'declined', 2, 'admin'), DomainException::class);
    assertSame(1, $store->transitionWrites);
    $cancelled = $service->transitionRequest($store, $requestId, 'cancelled', 2, 'admin');
    assertSame('cancelled', $cancelled['status']);
    assertSame(null, $store->moduleRows[4]['lecturerId']);
});
