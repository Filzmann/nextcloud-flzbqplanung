<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use DomainException;
use OCA\FlzBqPlanning\Controller\TeachingController;
use OCA\FlzBqPlanning\Exception\ConflictException;
use OCA\FlzBqPlanning\Service\LecturerOverviewService;
use OCA\FlzBqPlanning\Service\TeachingService;

/** Z62-eigener TeachingStore-Fake mit Modul-Zuordnung (lecturerId/lecturerMode). */
final class Z62MemoryTeachingStore implements \OCA\FlzBqPlanning\Contract\TeachingStore {
    public array $lecturerRows = [
        1 => ['id' => 1, 'kind' => 'internal', 'active' => true, 'version' => 1],
        2 => ['id' => 2, 'kind' => 'external', 'active' => true, 'version' => 1],
        3 => ['id' => 3, 'kind' => 'external', 'active' => true, 'version' => 1],
    ];
    public array $runRows = [29 => ['id' => 29, 'status' => 'draft', 'version' => 1, 'leadLecturerId' => 1]];
    public array $moduleRows = [
        501 => ['id' => 501, 'runId' => 29, 'title' => 'Pflege 1', 'date' => '2027-03-12', 'startsAt' => '08:00', 'endsAt' => '13:00', 'version' => 1, 'lecturerMode' => 'external', 'lecturerId' => 2],
        502 => ['id' => 502, 'runId' => 29, 'title' => 'Pflege 2', 'date' => '2027-03-13', 'startsAt' => '08:00', 'endsAt' => '09:00', 'version' => 1, 'lecturerMode' => 'lead', 'lecturerId' => 1],
        503 => ['id' => 503, 'runId' => 29, 'title' => 'Modul 1', 'date' => '2027-03-14', 'startsAt' => '08:00', 'endsAt' => '09:00', 'version' => 1, 'lecturerMode' => 'none', 'lecturerId' => null],
    ];
    public array $requestRows = [];
    private int $nextId = 1;

    public function createLecturer(array $lecturer): int { throw new DomainException('ni'); }
    public function lecturers(?string $kind = null): array { return array_values($this->lecturerRows); }
    public function lecturer(int $lecturerId): array { if (!isset($this->lecturerRows[$lecturerId])) throw new DomainException('unbekannte Dozentin'); return $this->lecturerRows[$lecturerId]; }
    public function updateLecturerStatus(int $lecturerId, bool $fromActive, bool $toActive, int $expectedVersion, string $actorUid): array { throw new DomainException('ni'); }
    public function updateLecturer(int $lecturerId, array $fields, int $expectedVersion, string $actorUid): array { throw new DomainException('ni'); }
    public function run(int $runId): array { if (!isset($this->runRows[$runId])) throw new DomainException('unbekannter Run'); return $this->runRows[$runId]; }
    public function module(int $moduleId): array { if (!isset($this->moduleRows[$moduleId])) throw new DomainException('unbekanntes Modul'); return $this->moduleRows[$moduleId]; }
    public function setLead(int $runId, int $lecturerId, int $expectedVersion, string $actorUid): array { throw new DomainException('ni'); }
    public function setLeadOnModules(int $runId, int $lecturerId): int { return 0; }
    public function activeRequestForModule(int $moduleId): ?array { return null; }
    public function createRequest(array $request, int $expectedRunVersion, int $expectedModuleVersion, string $actorUid): int { throw new DomainException('ni'); }
    public function request(int $requestId): array { return $this->requestRows[$requestId]; }
    public function requests(): array { return array_values($this->requestRows); }
    public function transitionRequest(int $requestId, string $from, string $to, int $expectedVersion, string $actorUid, string $assignmentAction): array { throw new DomainException('ni'); }
    public function setRunAssignment(int $runId, int $lecturerId, string $status, ?string $comment, string $actorUid): array { throw new DomainException('ni'); }
    public function setModuleAssignment(int $moduleId, int $lecturerId, string $status, ?string $comment, string $actorUid): array {
        foreach ($this->requestRows as $id => $row) {
            // Z62: pro Modul max. 1 Dozentin — Unique-Regel wie DB-Index
            if (($row['moduleId'] ?? null) === $moduleId && (int)$row['lecturerId'] !== $lecturerId) {
                throw new ConflictException('Modul bereits einer anderen Dozentin zugeordnet.');
            }
        }
        foreach ($this->requestRows as $id => $row) {
            if (($row['moduleId'] ?? null) === $moduleId && (int)$row['lecturerId'] === $lecturerId) {
                $this->requestRows[$id]['status'] = $status;
                $this->requestRows[$id]['version']++;
                return $this->requestRows[$id];
            }
        }
        $id = $this->nextId++;
        $module = $this->moduleRows[$moduleId];
        $row = ['id' => $id, 'moduleId' => $moduleId, 'moduleDate' => $module['date'] ?? null, 'runId' => $module['runId'], 'lecturerId' => $lecturerId, 'status' => $status, 'comment' => $comment, 'version' => 1];
        $this->requestRows[$id] = $row;
        return $row;
    }
}

/**
 * Z62: Pro Run-Modul darf nur 1 Dozent*in gebucht sein.
 *  - Service lehnt zweite Zuordnung ab (ConflictException -> HTTP 409).
 *  - Übersicht/Template zeigt ein Modul nur bei der tatsächlich zugeordneten Dozentin
 *    (lecturer_id = id bzw. lead-Modul nur bei der lead-PFK des Runs) — keine Sammelanzeige.
 *  - DB: Unique-Index auf module_id (Z59-Modul-Level; NULL = run-level bleibt mehrfach erlaubt).
 */

TestRunner::test('Z62 Migration: Unique-Index auf module_id + Duplikat-Bereinigung (idempotent)', static function (): void {
    $file = __DIR__ . '/../lib/Migration/Version000022Date202602180001.php';
    assertTrue(is_file($file), 'Z62: Migration Version000022 fehlt');
    $src = (string)file_get_contents($file);
    assertTrue(str_contains($src, 'flz_bq_request_module_unique'), 'Z62: Unique-Index-Name fehlt');
    assertTrue((bool)preg_match('/UNIQUE\s+(INDEX|KEY)\s+\w+\s*\(\s*module_id\s*\)/i', $src) || str_contains($src, "addUniqueIndex(['module_id']"), 'Z62: Unique-Index auf module_id fehlt');
    assertTrue((bool)preg_match('/DELETE[\s\S]*module_id[\s\S]*id > /i', $src) || str_contains($src, 'GROUP BY'), 'Z62: Duplikat-Bereinigung (älteste Zeile pro Modul behalten) fehlt');
    assertTrue(str_contains($src, 'information_schema') || str_contains($src, 'hasIndex'), 'Z62: Idempotenz-Prüfung des Index fehlt');
});

TestRunner::test('Z62 Service: setModuleAssignment lehnt zweite Dozentin pro Modul ab (409-Conflict), lead nur bei Run-PFK', static function (): void {
    $store = new Z62MemoryTeachingStore();
    $service = new TeachingService();

    // Modul 501 ist lecturer 2 (external) zugeordnet — lecturer 3 darf nicht -> Conflict
    assertThrows(static fn () => $service->setModuleAssignment($store, 501, 3, 'requested', null, 'admin'), ConflictException::class, 'Z62: externe Belegung durch andere Dozentin muss 409 werfen');
    // dieselbe Dozentin darf (Upsert)
    $ok = $service->setModuleAssignment($store, 501, 2, 'requested', null, 'admin');
    assertSame(501, $ok['moduleId']);
    // Modul 502 ist lead -> Run-PFK (1); externe Dozentin 2 darf nicht -> Conflict
    assertThrows(static fn () => $service->setModuleAssignment($store, 502, 2, 'requested', null, 'admin'), ConflictException::class, 'Z62: lead-Modul darf nicht an externe Dozentin -> 409');
    // Run-PFK selbst darf
    $lead = $service->setModuleAssignment($store, 502, 1, 'planned', null, 'admin');
    assertSame(1, $lead['lecturerId']);
    // Unbelegtes Modul 503: eine Dozentin OK, danach andere -> Conflict
    $service->setModuleAssignment($store, 503, 2, 'requested', null, 'admin');
    assertThrows(static fn () => $service->setModuleAssignment($store, 503, 3, 'planned', null, 'admin'), ConflictException::class, 'Z62: bestehende Modul-Zuordnung (Request) blockiert andere Dozentin');
});

TestRunner::test('Z62 Controller: ConflictException wird als HTTP 409 gemappt', static function (): void {
    $src = (string)file_get_contents(__DIR__ . '/../lib/Controller/TeachingController.php');
    assertTrue(str_contains($src, 'ConflictException'), 'Z62: TeachingController muss ConflictException importieren/fangen');
    assertTrue((bool)preg_match('/catch \(ConflictException[^)]*\)[\s\S]*?STATUS_CONFLICT/', $src), 'Z62: catch ConflictException -> 409 fehlt');
    // vor DomainException einordnen (spezifischer zuerst)
    $posConflict = strpos($src, 'catch (ConflictException');
    $posDomain = strpos($src, 'catch (DomainException');
    assertTrue($posConflict !== false && $posDomain !== false && $posConflict < $posDomain, 'Z62: ConflictException-Catch muss vor DomainException stehen');
});

TestRunner::test('Z62 Template: Modul-Zeilen nur bei tatsächlich zugeordneter Dozentin (lecturerId bzw. lead+leadLecturerId bzw. Zuordnung)', static function (): void {
    $template = (string)file_get_contents(__DIR__ . '/../templates/index.php');
    $panelStart = strpos($template, 'id="bq-panel-lecturers"');
    $panel = substr($template, $panelStart);
    $tbody = substr($panel, (int)strpos($panel, '<tbody>'), (int)strpos($panel, '</tbody>') - (int)strpos($panel, '<tbody>'));
    // Filter-Bedingung im Template vorhanden: lecturerId-Vergleich ODER lead+leadLecturerId ODER vorhandene Zuordnung
    assertTrue((bool)preg_match('/\$module\[\'lecturerId\'\][\s\S]*?\$lecturer\[\'id\'\]/', $tbody)
        || (bool)preg_match('/lecturerId[^;]*lecturer\[\'id\'\]/', $tbody), 'Z62: Template filtert nicht nach module.lecturerId == lecturer.id');
    assertTrue(str_contains($tbody, "lecturerMode") && str_contains($tbody, 'leadLecturerId'), 'Z62: lead-Modul-Filter (lecturerMode=lead + run.leadLecturerId) fehlt');
    assertTrue((bool)preg_match('/continue;/', $tbody), 'Z62: nicht zugeordnete Module müssen per continue übersprungen werden');
});

TestRunner::test('Z62 Overview: Modul erscheint nur bei der zugeordneten Dozentin (requests + Modul-lecturerId)', static function (): void {
    $service = new LecturerOverviewService();
    $lecturers = [
        ['id' => 1, 'kind' => 'internal', 'nextcloudUid' => 'flz-demo-pfk-a', 'displayName' => null, 'active' => true, 'version' => 1],
        ['id' => 2, 'kind' => 'external', 'nextcloudUid' => null, 'displayName' => 'Hans Matschuka', 'active' => true, 'version' => 1],
        ['id' => 3, 'kind' => 'external', 'nextcloudUid' => null, 'displayName' => 'Test Dozentin Z56', 'active' => true, 'version' => 1],
    ];
    $runs = [[
        'id' => 29, 'label' => 'BQ 2027-01', 'startsOn' => '2027-01-08', 'endsOn' => '2027-01-22', 'leadLecturerId' => 1,
        'modules' => [
            ['id' => 95, 'runId' => 29, 'title' => 'Z46 Extern Modul', 'date' => '2027-01-12', 'startsAt' => '08:00', 'endsAt' => '08:45', 'lecturerMode' => 'external', 'lecturerId' => 2],
            ['id' => 96, 'runId' => 29, 'title' => 'Z46 Lead Modul', 'date' => '2027-01-11', 'startsAt' => '08:00', 'endsAt' => '09:00', 'lecturerMode' => 'lead', 'lecturerId' => 1],
            ['id' => 93, 'runId' => 29, 'title' => 'Pflege 1', 'date' => '2027-01-09', 'startsAt' => '08:00', 'endsAt' => '13:00', 'lecturerMode' => 'none', 'lecturerId' => null],
        ],
    ]];
    // Request nur von Dozentin 2 auf Modul 93
    $requests = [['id' => 5, 'moduleId' => 93, 'moduleDate' => '2027-01-09', 'runId' => 29, 'lecturerId' => 2, 'status' => 'confirmed', 'comment' => null, 'version' => 1]];
    $overview = $service->build($lecturers, $runs, $requests);
    $byId = [];
    foreach ($overview as $row) { $byId[(int)$row['lecturer']['id']] = $row; }
    // Dozentin 3 (Test Dozentin Z56) sieht weder Modul 93 noch 95/96
    assertSame([], $byId[3]['assignments'], 'Z62: nicht zugeordnete Dozentin darf keine Modul-Zuordnungen sehen');
    assertSame([], $byId[3]['confirmed'], 'Z62: nicht zugeordnete Dozentin darf nicht in confirmed auftauchen');
    // Dozentin 2 sieht nur Modul 93 (per Request)
    assertSame(1, count($byId[2]['assignments']));
    assertSame(93, $byId[2]['assignments'][0]['moduleId']);
    // Dozentin 1 (lead-PFK) — Requests kommen nur aus requests(); lead-Module ohne Request tauchen nicht doppelt auf
    assertSame([], $byId[1]['assignments'], 'Z62: lead-PFK ohne Request-row sieht keine Modul-Zuordnung (kein Sammel-Marker)');
});
