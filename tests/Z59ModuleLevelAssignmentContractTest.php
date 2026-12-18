<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use DomainException;
use OCA\FlzBqPlanning\Controller\TeachingController;
use OCA\FlzBqPlanning\Service\LecturerOverviewService;
use OCA\FlzBqPlanning\Service\TeachingService;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;

/** Z59-eigener TeachingStore-Fake (MemoryTeachingStore wird erst spaeter geladen). */
final class Z59MemoryTeachingStore implements \OCA\FlzBqPlanning\Contract\TeachingStore {
    public array $lecturerRows = [];
    public array $runRows = [1 => ['id' => 1, 'status' => 'draft', 'version' => 1, 'leadLecturerId' => null]];
    public array $moduleRows = [501 => ['id' => 501, 'runId' => 1, 'version' => 1, 'date' => '2027-03-12', 'startsAt' => '08:00', 'endsAt' => '13:00', 'title' => 'Pflege 1']];
    public array $requestRows = [];
    private int $nextId = 1;

    public function createLecturer(array $lecturer): int { $id = $this->nextId++; $this->lecturerRows[$id] = ['id' => $id, 'version' => 1, 'active' => true] + $lecturer; return $id; }
    public function lecturers(?string $kind = null): array { $rows = array_values($this->lecturerRows); return $kind === null ? $rows : array_values(array_filter($rows, static fn (array $r): bool => ($r['kind'] ?? null) === $kind)); }
    public function lecturer(int $lecturerId): array { if (!isset($this->lecturerRows[$lecturerId])) throw new DomainException('unbekannte Dozentin'); return $this->lecturerRows[$lecturerId]; }
    public function updateLecturerStatus(int $lecturerId, bool $fromActive, bool $toActive, int $expectedVersion, string $actorUid): array { throw new DomainException('not implemented'); }
    public function run(int $runId): array { if (!isset($this->runRows[$runId])) throw new DomainException('unbekannter Run'); return $this->runRows[$runId]; }
    public function module(int $moduleId): array { if (!isset($this->moduleRows[$moduleId])) throw new DomainException('unbekanntes Modul'); return $this->moduleRows[$moduleId]; }
    public function setLead(int $runId, int $lecturerId, int $expectedVersion, string $actorUid): array { throw new DomainException('not implemented'); }
    public function setLeadOnModules(int $runId, int $lecturerId): int { return 0; }
    public function activeRequestForModule(int $moduleId): ?array { return null; }
    public function createRequest(array $request, int $expectedRunVersion, int $expectedModuleVersion, string $actorUid): int { throw new DomainException('not implemented'); }
    public function request(int $requestId): array { return $this->requestRows[$requestId]; }
    public function requests(): array { return array_values($this->requestRows); }
    public function transitionRequest(int $requestId, string $from, string $to, int $expectedVersion, string $actorUid, string $assignmentAction): array { throw new DomainException('not implemented'); }
    public function updateLecturer(int $lecturerId, array $fields, int $expectedVersion, string $actorUid): array { throw new DomainException('not implemented'); }
    public function setRunAssignment(int $runId, int $lecturerId, string $status, ?string $comment, string $actorUid): array { throw new DomainException('legacy run-level only'); }
    public function setModuleAssignment(int $moduleId, int $lecturerId, string $status, ?string $comment, string $actorUid): array {
        foreach ($this->requestRows as $id => $row) {
            if (($row['moduleId'] ?? null) === $moduleId && (int)$row['lecturerId'] === $lecturerId) {
                $this->requestRows[$id]['status'] = $status;
                $this->requestRows[$id]['comment'] = $comment;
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
 * Z59: Anfragen auf Modul-Ebene — Zuordnungs-Status/Kommentar beziehen sich auf ein konkretes
 * Modul inkl. Datum (module_id + module_date), nicht nur Run-Level. Legacy-Run-Level-Zeilen
 * bleiben als solche kennzeichnet (runLevel=true, moduleId=null).
 */

TestRunner::test('Z59 Migration: module_date an flz_bq_lecturer_requests + Backfill (eindeutig -> Modul, sonst run-level)', static function (): void {
    $file = __DIR__ . '/../lib/Migration/Version000021Date202602170001.php';
    assertTrue(is_file($file), 'Z59: Migration Version000021 fehlt');
    $src = (string)file_get_contents($file);
    assertTrue(str_contains($src, "hasColumn('module_date')"), 'Z59: Migration prüft module_date idempotent');
    assertTrue(str_contains($src, "addColumn('module_date', Types::DATE"), 'Z59: Migration legt module_date an');
    assertTrue(str_contains($src, 'postSchemaChange'), 'Z59: Backfill in postSchemaChange');
    assertTrue(str_contains($src, 'flz_bq_modules') && str_contains($src, 'module_date'), 'Z59: Backfill liest Modul-Datum aus flz_bq_modules');
    assertTrue(str_contains($src, 'COUNT'), 'Z59: Backfill bildet run-level nur bei eindeutigem Modul ab (COUNT == 1)');
});

TestRunner::test('Z59 Vertrag: TeachingStore::setModuleAssignment + Repository speichert module_id + module_date', static function (): void {
    $contract = (string)file_get_contents(__DIR__ . '/../lib/Contract/TeachingStore.php');
    assertTrue(str_contains($contract, 'setModuleAssignment(int $moduleId'), 'Z59: Contract setModuleAssignment fehlt');
    $repo = (string)file_get_contents(__DIR__ . '/../lib/Repository/TeachingRepository.php');
    assertTrue(str_contains($repo, 'function setModuleAssignment'), 'Z59: Repository-Implementierung fehlt');
    assertTrue(str_contains($repo, "'moduleDate'"), 'Z59: mapRequest muss moduleDate liefern');
    $map = substr($repo, (int)strpos($repo, 'function mapRequest'));
    $map = substr($map, 0, (int)strpos($map, "\n    }\n"));
    assertTrue(str_contains($map, 'module_date'), 'Z59: mapRequest mappt module_date');
});

TestRunner::test('Z59 Service: setModuleAssignment validiert und persistiert Modul + Datum', static function (): void {
    $store = new Z59MemoryTeachingStore();
    $store->lecturerRows = [
        2 => ['id' => 2, 'kind' => 'external', 'active' => true, 'version' => 1],
        1 => ['id' => 1, 'kind' => 'internal', 'active' => true, 'version' => 1],
    ];
    $service = new TeachingService();

    $row = $service->setModuleAssignment($store, 501, 2, 'requested', 'Verschiebung?', 'teacher-admin');
    assertSame(501, $row['moduleId'], 'Z59: module_id gesetzt');
    assertSame('2027-03-12', $row['moduleDate'], 'Z59: module_date aus dem Modul uebernommen');
    assertSame(1, $row['runId'], 'Z59: run_id des Moduls gesetzt');
    assertSame('requested', $row['status']);
    assertSame('Verschiebung?', $row['comment']);

    // Upsert auf derselben Modul-Zeile
    $again = $service->setModuleAssignment($store, 501, 2, 'confirmed', null, 'teacher-admin');
    assertSame($row['id'], $again['id'], 'Z59: Upsert pro Dozentin×Modul');
    assertSame('confirmed', $again['status']);
    assertSame(1, count($store->requestRows));

    assertThrows(static fn () => $service->setModuleAssignment($store, 501, 2, 'eingetragen', null, 'a'), DomainException::class, 'Z59: unbekannter Status abgelehnt');
    assertThrows(static fn () => $service->setModuleAssignment($store, 999, 2, 'planned', null, 'a'), DomainException::class, 'Z59: unbekanntes Modul abgelehnt');
    assertThrows(static fn () => $service->setModuleAssignment($store, 501, 1, 'requested', null, 'a'), DomainException::class, 'Z59: interne PFK darf nicht angefragt werden');
    $store->runRows[1]['status'] = 'published';
    assertThrows(static fn () => $service->setModuleAssignment($store, 501, 2, 'requested', null, 'a'), DomainException::class, 'Z59: Anfrage nur im Entwurf');
});

TestRunner::test('Z59 Route + Controller: POST /api/runs/{id}/modules/{moduleId}/assignment (CSRF, TEACHING)', static function (): void {
    $routes = (string)file_get_contents(__DIR__ . '/../appinfo/routes.php');
    assertTrue((bool)preg_match("#teaching\\#setModuleAssignment.*?/api/runs/\{id\}/modules/\{moduleId\}/assignment.*?verb' => 'POST'#s", $routes), 'Z59: Route fehlt');
    $method = new \ReflectionMethod(TeachingController::class, 'setModuleAssignment');
    assertSame(1, count($method->getAttributes(NoAdminRequired::class)), 'Z59: NoAdminRequired erwartet');
    assertSame(0, count($method->getAttributes(NoCSRFRequired::class)), 'Z59: CSRF-Pflicht (kein NoCSRFRequired)');
    $params = array_map(static fn (\ReflectionParameter $p): string => $p->getName(), $method->getParameters());
    foreach (['id', 'moduleId', 'lecturerId', 'status', 'comment'] as $p) {
        assertTrue(in_array($p, $params, true), "Z59: Parameter {$p} fehlt");
    }
});

TestRunner::test('Z59 Overview: Modul-Level-Zuordnungen mit Titel+Datum; Legacy-Run-Level als runLevel=true', static function (): void {
    $service = new LecturerOverviewService();
    $lecturers = [
        ['id' => 2, 'kind' => 'external', 'nextcloudUid' => null, 'displayName' => 'Hans Matschuka', 'email' => 'hama@hama.de', 'active' => true, 'version' => 1],
    ];
    $runs = [
        ['id' => 29, 'label' => 'BQ 2027-03', 'startsOn' => '2027-03-08', 'endsOn' => '2027-03-19', 'leadLecturerId' => 1, 'modules' => [
            ['id' => 501, 'runId' => 29, 'title' => 'Pflege 1', 'date' => '2027-03-12', 'startsAt' => '08:00', 'endsAt' => '13:00', 'lecturerMode' => 'external', 'lecturerId' => 2],
        ]],
    ];
    $requests = [
        ['id' => 7, 'moduleId' => 501, 'moduleDate' => '2027-03-12', 'runId' => 29, 'lecturerId' => 2, 'status' => 'requested', 'comment' => null, 'version' => 1],
        ['id' => 8, 'moduleId' => null, 'runId' => 30, 'lecturerId' => 2, 'status' => 'confirmed', 'comment' => 'ok', 'version' => 1],
    ];
    $runs[] = ['id' => 30, 'label' => 'BQ 2027-01', 'startsOn' => '2027-01-11', 'endsOn' => '2027-01-22', 'leadLecturerId' => null, 'modules' => []];
    $overview = $service->build($lecturers, $runs, $requests);
    assertSame(1, count($overview));
    $assignments = $overview[0]['assignments'];
    assertSame(2, count($assignments));
    $moduleAsg = null; $runAsg = null;
    foreach ($assignments as $a) {
        if (($a['moduleId'] ?? null) === 501) $moduleAsg = $a;
        if (($a['runLevel'] ?? false) === true) $runAsg = $a;
    }
    assertTrue($moduleAsg !== null, 'Z59: Modul-Level-Zuordnung fehlt');
    assertSame('Pflege 1', $moduleAsg['moduleTitle']);
    assertSame('2027-03-12', $moduleAsg['moduleDate']);
    assertSame('08:00', $moduleAsg['startsAt']);
    assertSame('13:00', $moduleAsg['endsAt']);
    assertSame('BQ 2027-03', $moduleAsg['label']);
    assertSame('requested', $moduleAsg['status']);
    assertTrue(($moduleAsg['runLevel'] ?? true) === false, 'Z59: Modul-Level ist nicht runLevel');
    assertTrue($runAsg !== null, 'Z59: Legacy-Run-Level-Zeile muss als runLevel=true gekennzeichnet bleiben');
    assertSame(null, $runAsg['moduleId']);
    assertSame('confirmed', $runAsg['status']);
    // requested/confirmed enthalten Modul + Datum (de-DE) im Label
    assertSame(['BQ 2027-03 · Pflege 1 — 12.03.2027, 08:00–13:00'], $overview[0]['requested']);
    assertSame(['BQ 2027-01'], $overview[0]['confirmed']);
});

TestRunner::test('Z59 Template: Zuordnungs-Zeilen pro Modul mit Datum (de-DE) + Datenattributen; Info-Overlay mit Modul+Datum', static function (): void {
    $template = (string)file_get_contents(__DIR__ . '/../templates/index.php');
    $panelStart = strpos($template, 'id="bq-panel-lecturers"');
    $panel = substr($template, $panelStart);
    assertTrue(str_contains($panel, 'data-assignment-module'), 'Z59: data-assignment-module pro Zuordnungs-Zeile fehlt');
    assertTrue(str_contains($panel, 'data-module-date'), 'Z59: data-module-date fehlt');
    assertTrue(str_contains($panel, 'data-module-start') && str_contains($panel, 'data-module-end'), 'Z59: data-module-start/end fehlen');
    assertTrue((bool)preg_match('/d\.m\.Y/', $panel), 'Z59: de-DE-Datumsformat (d.m.Y) im Panel fehlt');
    // Modul-Label mit konkretem Termin, z. B. „Pflege 1 — 12.03.2027, 08:00–13:00“
    assertTrue((bool)preg_match('/moduleTitle[\s\S]*?—[\s\S]*?format\(\'d\.m\.Y\'\)[\s\S]*?startsAt[\s\S]*?endsAt/', $panel)
        || (bool)preg_match('/—.*d\.m\.Y.*08:00/s', $panel) || str_contains($panel, "'d.m.Y'"), 'Z59: Label mit Modul + Datum + Uhrzeit fehlt');
    // Legacy-Run-Level-Kennzeichnung
    assertTrue(str_contains($panel, 'runLevel') || str_contains($panel, 'gesamter Durchlauf'), 'Z59: Run-Level-Kennzeichnung fehlt');
});
