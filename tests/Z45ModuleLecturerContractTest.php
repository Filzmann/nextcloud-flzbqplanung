<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use DomainException;
use OCA\FlzBqPlanning\Contract\CurriculumTemplateStore;
use OCA\FlzBqPlanning\Service\CurriculumTemplateService;

/**
 * Z45.2: Erfasst die Dozent-Argumente, die CurriculumTemplateService an den
 * Store durchreicht (Vorlagen-Seite: Dozent lebt GLOBAL in der Bibliothek).
 */
final class Z45LecturerCaptureStore implements CurriculumTemplateStore {
    /** @var array<string,mixed> */
    public array $value;
    /** @var list<array<string,mixed>> */
    public array $addCalls = [];
    /** @var list<array<string,mixed>> */
    public array $updateCalls = [];

    public function __construct() {
        $this->value = [
            'id' => 1,
            'key' => 'central',
            'title' => 'Zentrale Vorlage',
            'version' => 1,
            'dayTimes' => ['start' => '08:00', 'end' => '16:00'],
            'modules' => [
                ['id' => 11, 'moduleId' => 21, 'moduleKey' => 'pflege-1', 'title' => 'Pflege 1', 'minutes' => 300, 'color' => '#4a90d9', 'dayIndex' => 1, 'startsAt' => '08:00', 'endsAt' => '13:00'],
            ],
        ];
    }

    public function current(): ?array { return $this->value; }
    public function findByKey(string $key): ?array { return (string)$this->value['key'] === $key ? $this->value : null; }
    public function list(): array { return [ ['id' => 1, 'key' => 'central', 'title' => 'Zentrale Vorlage', 'version' => 1, 'moduleCount' => 1] ]; }
    public function save(string $title, array $modules, int $expectedVersion, string $actorUid): array { return $this->value; }

    public function addModule(string $moduleKey, string $title, int $minutes, string $color, ?int $dayIndex, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null, ?int $lecturerId = null, ?string $lecturerExternal = null, ?string $lecturerMode = null): array {
        $this->addCalls[] = compact('moduleKey', 'title', 'minutes', 'color', 'dayIndex', 'lecturerId', 'lecturerExternal', 'lecturerMode');
        return $this->value;
    }

    public function moveModule(int $moduleId, ?int $dayIndex, ?int $beforeModuleId, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null): array {
        return $this->value;
    }

    public function updateModule(int $moduleId, string $title, int $minutes, string $color, ?int $dayIndex, ?int $expectedVersion, string $actorUid, ?string $startsAt = null, ?string $endsAt = null, ?string $templateKey = null, ?int $lecturerId = null, ?string $lecturerExternal = null, ?string $lecturerMode = null): array {
        $this->updateCalls[] = compact('moduleId', 'title', 'minutes', 'color', 'dayIndex', 'lecturerId', 'lecturerExternal', 'lecturerMode');
        return $this->value;
    }

    public function saveTitle(string $title, int $expectedVersion, string $actorUid, ?string $templateKey = null): array { return $this->value; }
    public function saveDayTimes(array $dayTimes, ?int $expectedVersion, string $actorUid, ?string $templateKey = null): array { return $this->value; }
    public function poolModules(int $templateId): array { return []; }
    public function deleteModule(int $moduleId, string $actorUid): bool { return true; }
    public function create(string $key, string $title, string $actorUid): array { return $this->value; }
    public function delete(string $key, string $actorUid): bool { return true; }
}

TestRunner::test('Z45.2a: Vorlagen addModule reicht lecturerId an den Store durch', static function (): void {
    $store = new Z45LecturerCaptureStore();
    $service = new CurriculumTemplateService();
    $service->addModule($store, ['title' => 'Hygiene', 'minutes' => 90, 'color' => '#4a90d9', 'lecturerId' => 7], 'planner');
    assertSame(1, count($store->addCalls));
    assertSame(7, $store->addCalls[0]['lecturerId']);
    assertSame(null, $store->addCalls[0]['lecturerExternal']);
});

TestRunner::test('Z45.2b/Z46: Vorlagen addModule lehnt Freitext als Dozentin ab (kein externer Name mehr)', static function (): void {
    $store = new Z45LecturerCaptureStore();
    $service = new CurriculumTemplateService();
    assertThrows(static function () use ($service, $store): void {
        $service->addModule($store, ['title' => 'Hygiene', 'minutes' => 90, 'color' => '', 'lecturerId' => 'Dr. Extern'], 'planner');
    }, DomainException::class);
    assertSame(0, count($store->addCalls));
});

TestRunner::test('Z45.2c: PFK gewinnt ueber externen Namen (nur lecturerId gesetzt)', static function (): void {
    $store = new Z45LecturerCaptureStore();
    $service = new CurriculumTemplateService();
    $service->addModule($store, ['title' => 'Hygiene', 'minutes' => 90, 'color' => '', 'lecturerId' => 3, 'lecturerExternal' => 'Dr. Extern'], 'planner');
    assertSame(3, $store->addCalls[0]['lecturerId']);
    assertSame(null, $store->addCalls[0]['lecturerExternal']);
});

TestRunner::test('Z45.2d: Vorlagen updateModule reicht Dozent-Aenderung durch', static function (): void {
    $store = new Z45LecturerCaptureStore();
    $service = new CurriculumTemplateService();
    $service->updateModule($store, 11, ['title' => 'Pflege 1', 'minutes' => 300, 'color' => '#4a90d9', 'dayIndex' => 1, 'lecturerId' => 9], 'planner');
    assertSame(1, count($store->updateCalls));
    assertSame(9, $store->updateCalls[0]['lecturerId']);
    assertSame(null, $store->updateCalls[0]['lecturerExternal']);
});

TestRunner::test('Z45.2e/Z46: zu langer Freitext als Dozentin wird abgelehnt', static function (): void {
    $store = new Z45LecturerCaptureStore();
    $service = new CurriculumTemplateService();
    assertThrows(static function () use ($service, $store): void {
        $service->addModule($store, ['title' => 'Hygiene', 'minutes' => 90, 'color' => '', 'lecturerId' => str_repeat('x', 129)], 'planner');
    }, DomainException::class);
    assertSame(0, count($store->addCalls));
});

TestRunner::test('Z45.2f: ohne Dozent-Felder bleiben lecturerId/lecturerExternal null', static function (): void {
    $store = new Z45LecturerCaptureStore();
    $service = new CurriculumTemplateService();
    $service->addModule($store, ['title' => 'Hygiene', 'minutes' => 90, 'color' => ''], 'planner');
    assertSame(null, $store->addCalls[0]['lecturerId']);
    assertSame(null, $store->addCalls[0]['lecturerExternal']);
});
