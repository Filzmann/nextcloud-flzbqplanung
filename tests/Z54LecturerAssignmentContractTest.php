<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use DomainException;
use OCA\FlzBqPlanning\Controller\TeachingController;
use OCA\FlzBqPlanning\Repository\TeachingRepository;
use OCA\FlzBqPlanning\Service\LecturerOverviewService;
use OCA\FlzBqPlanning\Service\PlanningSettingsService;
use OCA\FlzBqPlanning\Service\TeachingService;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;


/** Z54-eigener TeachingStore-Fake (MemoryTeachingStore wird erst spaeter geladen). */
final class Z54MemoryTeachingStore implements \OCA\FlzBqPlanning\Contract\TeachingStore {
    public array $lecturerRows = [];
    public array $runRows = [1 => ['id' => 1, 'status' => 'draft', 'version' => 1, 'leadLecturerId' => null]];
    public array $moduleRows = [];
    public array $requestRows = [];
    private int $nextId = 1;

    public function createLecturer(array $lecturer): int { $id = $this->nextId++; $this->lecturerRows[$id] = ['id' => $id, 'version' => 1, 'active' => true] + $lecturer; return $id; }
    public function lecturers(?string $kind = null): array { $rows = array_values($this->lecturerRows); return $kind === null ? $rows : array_values(array_filter($rows, static fn (array $r): bool => ($r['kind'] ?? null) === $kind)); }
    public function lecturer(int $lecturerId): array { if (!isset($this->lecturerRows[$lecturerId])) throw new \DomainException('unbekannte Dozentin'); return $this->lecturerRows[$lecturerId]; }
    public function updateLecturerStatus(int $lecturerId, bool $fromActive, bool $toActive, int $expectedVersion, string $actorUid): array { throw new \DomainException('not implemented'); }
    public function run(int $runId): array { if (!isset($this->runRows[$runId])) throw new \DomainException('unbekannter Run'); return $this->runRows[$runId]; }
    public function module(int $moduleId): array { return $this->moduleRows[$moduleId]; }
    public function setLead(int $runId, int $lecturerId, int $expectedVersion, string $actorUid): array { throw new \DomainException('not implemented'); }
    public function setLeadOnModules(int $runId, int $lecturerId): int { return 0; }
    public function activeRequestForModule(int $moduleId): ?array { return null; }
    public function createRequest(array $request, int $expectedRunVersion, int $expectedModuleVersion, string $actorUid): int { throw new \DomainException('not implemented'); }
    public function request(int $requestId): array { return $this->requestRows[$requestId]; }
    public function requests(): array { return array_values($this->requestRows); }
    public function transitionRequest(int $requestId, string $from, string $to, int $expectedVersion, string $actorUid, string $assignmentAction): array { throw new \DomainException('not implemented'); }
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
                $this->requestRows[$id]['version']++;
                return $this->requestRows[$id];
            }
        }
        $id = $this->nextId++;
        $row = ['id' => $id, 'moduleId' => null, 'runId' => $runId, 'lecturerId' => $lecturerId, 'status' => $status, 'comment' => $comment, 'version' => 1];
        $this->requestRows[$id] = $row;
        return $row;
    }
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

/** Z54-eigener IAppConfig-Fake. */
final class Z54MemoryAppConfig implements \OCP\IAppConfig {
    /** @var array<string,int|string> */
    public array $values = [];
    public function getValueInt(string $appId, string $key, int $default): int { return (int)($this->values[$key] ?? $default); }
    public function getValueString(string $appId, string $key, string $default): string { return (string)($this->values[$key] ?? $default); }
    public function setValueInt(string $appId, string $key, int $value): void { $this->values[$key] = $value; }
    public function setValueString(string $appId, string $key, string $value): void { $this->values[$key] = $value; }
}

/**
 * Z54: Dozentinnen-Übersicht —
 * (1) pro Dozentin×BQ Status planned/requested/confirmed serverseitig persistiert
 *     (run-level Teaching-Request, Modul-ID NULL, Kommentar-Spalte),
 * (2) Mail-Template in den Einstellungen (Platzhalter {dozentin} {bq} {termine} {kontakt} …),
 * (3) Freitext-Kommentar pro Dozentin×BQ.
 */

TestRunner::test('Z54 setRunAssignment persistiert planned/requested/confirmed als Run-Level-Request inkl. Kommentar', static function (): void {
    $store = new Z54MemoryTeachingStore();
    $store->lecturerRows = [
        1 => ['id' => 1, 'kind' => 'internal', 'active' => true, 'version' => 1],
        2 => ['id' => 2, 'kind' => 'external', 'active' => true, 'version' => 1],
    ];
    $service = new TeachingService();

    // Z67: Run-Level nur für interne PFKs (externe nur Modul-Level) — Persistenzstest mit interner PFK, Status planned
    $planned = $service->setRunAssignment($store, 1, 1, 'planned', null, 'teacher-admin');
    assertSame(1, $planned['runId']);
    assertSame(1, $planned['lecturerId']);
    assertSame('planned', $planned['status']);
    assertSame(null, $planned['moduleId'], 'Z54: Run-Level-Requests haben moduleId = null');
    assertSame(null, $planned['comment']);

    $again = $service->setRunAssignment($store, 1, 1, 'planned', '  Verschiebungswunsch: erst ab 10 Uhr  ', 'teacher-admin');
    assertSame($planned['id'], $again['id'], 'Z54: Upsert auf derselben Zuordnungszeile');
    assertSame('planned', $again['status']);
    assertSame('Verschiebungswunsch: erst ab 10 Uhr', $again['comment'], 'Z54: Kommentar getrimmt persistiert');
    assertSame($planned['version'] + 1, $again['version']);

    $confirmed = $service->setRunAssignment($store, 1, 1, 'planned', '', 'teacher-admin');
    assertSame('planned', $confirmed['status']);
    assertSame(null, $confirmed['comment'], 'Z54: leerer Kommentar wird als null gespeichert');
    assertSame(1, count($store->requestRows), 'Z54: genau eine Zuordnungszeile pro Dozentin×Run');
});

TestRunner::test('Z54 setRunAssignment validiert Status, Dozentin und Run-Status', static function (): void {
    $store = new Z54MemoryTeachingStore();
    $store->lecturerRows = [
        1 => ['id' => 1, 'kind' => 'internal', 'active' => true, 'version' => 1],
        2 => ['id' => 2, 'kind' => 'external', 'active' => true, 'version' => 1],
        3 => ['id' => 3, 'kind' => 'external', 'active' => false, 'version' => 1],
    ];
    $store->runRows = [
        1 => ['id' => 1, 'status' => 'draft', 'version' => 1],
        5 => ['id' => 5, 'status' => 'published', 'version' => 1],
    ];
    $service = new TeachingService();

    assertThrows(static fn () => $service->setRunAssignment($store, 1, 2, 'eingetragen', null, 'teacher-admin'), DomainException::class, 'Z54: unbekannter Status abgelehnt');
    assertThrows(static fn () => $service->setRunAssignment($store, 1, 2, 'planned', null, 'teacher-admin'), DomainException::class, 'Z67: externe Dozentin darf generell kein Run-Level setzen');
    assertThrows(static fn () => $service->setRunAssignment($store, 1, 1, 'requested', null, 'teacher-admin'), DomainException::class, 'Z54: interne PFK darf nicht angefragt werden');
    assertThrows(static fn () => $service->setRunAssignment($store, 1, 3, 'requested', null, 'teacher-admin'), DomainException::class, 'Z54: inaktive Dozentin darf nicht angefragt werden');
    assertThrows(static fn () => $service->setRunAssignment($store, 5, 2, 'confirmed', null, 'teacher-admin'), DomainException::class, 'Z54: veröffentlichter Run darf nicht angefragt/bestätigt werden');
    assertThrows(static fn () => $service->setRunAssignment($store, 1, 999, 'planned', null, 'teacher-admin'), DomainException::class, 'Z54: unbekannte Dozentin abgelehnt');
    // interne PFK als "geplant" ist zulässig (geplante Zuordnung)
    $planned = $service->setRunAssignment($store, 1, 1, 'planned', null, 'teacher-admin');
    assertSame('planned', $planned['status']);
});

TestRunner::test('Z54 Repository setRunAssignment schreibt run_id/comment und mappt runId/comment', static function (): void {
    $db = new Support\InMemoryDatabase();
    $clock = new RepositoryClock();
    $repo = new TeachingRepository($db, $clock);
    $runId = 42;
    $db->rows['flz_bq_runs'][] = ['id' => $runId, 'status' => 'draft', 'version' => 1];
    $lecturerId = $repo->createLecturer([
        'kind' => 'external', 'nextcloudUid' => null, 'displayName' => 'Externe Lehrkraft',
        'email' => 'lehrkraft@example.invalid', 'createdBy' => 'teacher-admin',
    ]);
    $row = $repo->setRunAssignment($runId, $lecturerId, 'requested', 'Nachmittags bevorzugt', 'teacher-admin');
    assertSame($runId, $row['runId']);
    assertSame(null, $row['moduleId']);
    assertSame('requested', $row['status']);
    assertSame('Nachmittags bevorzugt', $row['comment']);
    $again = $repo->setRunAssignment($runId, $lecturerId, 'confirmed', null, 'teacher-admin');
    assertSame($row['id'], $again['id'], 'Z54: Upsert statt zweiter Zeile');
    assertSame('confirmed', $again['status']);
    assertSame(1, count($repo->requests()), 'Z54: requests() liefert genau eine Zeile');
    $listed = $repo->requests()[0];
    assertSame($runId, $listed['runId']);
    assertSame(null, $listed['comment']);
});

TestRunner::test('Z54 LecturerOverviewService aggregiert Run-Level-Zuordnungen inkl. Kommentar', static function (): void {
    $service = new LecturerOverviewService();
    $lecturers = [
        ['id' => 2, 'kind' => 'external', 'nextcloudUid' => null, 'displayName' => 'Hans Matschuka', 'email' => 'hama@hama.de', 'active' => true],
    ];
    $runs = [
        ['id' => 29, 'label' => 'BQ 2027-01', 'leadLecturerId' => 1, 'modules' => [['id' => 501, 'lecturerId' => 2, 'lecturerMode' => 'none']]],
        ['id' => 30, 'label' => 'BQ 2027-03', 'leadLecturerId' => 1, 'modules' => []],
    ];
    $requests = [
        ['id' => 7, 'moduleId' => null, 'runId' => 29, 'lecturerId' => 2, 'status' => 'requested', 'comment' => 'gerne vormittags', 'version' => 2],
        ['id' => 8, 'moduleId' => null, 'runId' => 30, 'lecturerId' => 2, 'status' => 'confirmed', 'comment' => null, 'version' => 1],
    ];
    $overview = $service->build($lecturers, $runs, $requests);
    assertSame(1, count($overview));
    $row = $overview[0];
    // Z55: kein planned-Feld mehr — Modul-Zuordnungen sind ueber assignments/Run-Planer sichtbar
    assertTrue(!array_key_exists('planned', $row), 'Z55: overview row enthaelt kein planned mehr');
    assertSame(['BQ 2027-01'], $row['requested'], 'Z54: Run-Level requested erscheint in angefragt');
    assertSame(['BQ 2027-03'], $row['confirmed'], 'Z54: Run-Level confirmed erscheint in bestätigt');
    $assignments = $row['assignments'] ?? [];
    assertSame(2, count($assignments), 'Z54: assignments listet beide Run-Zuordnungen');
    $byRun = [];
    foreach ($assignments as $assignment) {
        $byRun[(int)$assignment['runId']] = $assignment;
    }
    assertSame('BQ 2027-01', $byRun[29]['label']);
    assertSame('requested', $byRun[29]['status']);
    assertSame('gerne vormittags', $byRun[29]['comment'], 'Z54: Kommentar in der Übersicht sichtbar');
    assertSame('confirmed', $byRun[30]['status']);
});

TestRunner::test('Z54 Mail-Template wird in den Planungs-Einstellungen gespeichert', static function (): void {
    $config = new Z54MemoryAppConfig();
    $service = new PlanningSettingsService($config);
    assertSame('', $service->current()['mailTemplate'], 'Z54: Default-Mail-Template ist leer');
    $template = "Hallo {dozentin},\nfür {bq} ({termine}) ...\n{kontakt}";
    $updated = $service->update(10, 5, 10, [1, 3, 4], [], $template);
    assertSame($template, $updated['mailTemplate'], 'Z54: mailTemplate in current() nach update');
    assertSame($template, (new PlanningSettingsService($config))->current()['mailTemplate'], 'Z54: mailTemplate persistent im AppConfig');
    // alte Aufrufe ohne mailTemplate bleiben kompatibel (Default '')
    $again = $service->update(10, 5, 10, [1, 3, 4], []);
    assertSame('', $again['mailTemplate'], 'Z54: update() ohne mailTemplate setzt leeren Default');
});

TestRunner::test('Z54 Route + Controller: POST /api/runs/{id}/assignment mit CSRF und TEACHING-Capability', static function (): void {
    $routes = file_get_contents(__DIR__ . '/../appinfo/routes.php');
    assertTrue(str_contains($routes, "'name' => 'teaching#setAssignment'"), 'Z54: Route teaching#setAssignment fehlt');
    assertTrue((bool)preg_match("#teaching\\#setAssignment.*?/api/runs/\{id\}/assignment.*?verb' => 'POST'#s", $routes), 'Z54: Route muss POST /api/runs/{id}/assignment sein');

    $method = new \ReflectionMethod(TeachingController::class, 'setAssignment');
    $attributes = $method->getAttributes(NoAdminRequired::class);
    assertSame(1, count($attributes), 'Z54: setAssignment benötigt NoAdminRequired');
    assertSame(0, count($method->getAttributes(NoCSRFRequired::class)), 'Z54: setAssignment darf NICHT NoCSRFRequired sein (Schreibzugriff)');
    $source = file_get_contents(__DIR__ . '/../lib/Controller/TeachingController.php');
    $body = (string)preg_replace('/^[\s\S]*?function setAssignment/', '', $source);
    $body = substr($body, 0, (int)strpos($body, "\n    }\n"));
    assertTrue(str_contains($body, 'AuthorizationService::TEACHING'), 'Z54: setAssignment erfordert TEACHING-Capability');
});

TestRunner::test('Z54 Migration Version000019 ergänzt run_id + comment idempotent und hebt die App-Version', static function (): void {
    $migration = __DIR__ . '/../lib/Migration/Version000019Date202602150001.php';
    assertTrue(file_exists($migration), 'Z54: Migration Version000019 fehlt');
    $source = (string)file_get_contents($migration);
    assertTrue(str_contains($source, "'run_id'"), 'Z54: Migration ergänzt run_id');
    assertTrue(str_contains($source, "'comment'"), 'Z54: Migration ergänzt comment');
    assertTrue(str_contains($source, 'hasColumn'), 'Z54: Migration muss idempotent via hasColumn sein');
    $info = (string)file_get_contents(__DIR__ . '/../appinfo/info.xml');
    assertTrue((bool)preg_match('#<version>0\.5\.0-dev\.14</version>#', $info), 'Z54: info.xml-Version muss 0.5.0-dev.14 sein (Z56)');
});

TestRunner::test('Z54 Template: Zuordnungs-Spalte (Status-Select, Kommentar, Mailto) + Mail-Template in den Einstellungen', static function (): void {
    $template = (string)file_get_contents(__DIR__ . '/../templates/index.php');
    $panelStart = strpos($template, 'id="bq-panel-lecturers"');
    assertTrue($panelStart !== false, 'Z54: Dozentinnen-Panel fehlt');
    $panel = substr($template, $panelStart);
    assertTrue(str_contains($panel, 'data-assignment-status'), 'Z54: Status-Select pro Dozentin×BQ fehlt');
    assertTrue(str_contains($panel, 'data-assignment-comment'), 'Z54: Kommentarfeld pro Dozentin×BQ fehlt');
    assertTrue(str_contains($panel, 'data-assignment-mail'), 'Z54: Mailto-/Anfragen-Button fehlt');
    assertTrue(str_contains($panel, 'data-assignment-run'), 'Z54: Run-Bezug pro Zuordnung fehlt');
    foreach (["'Geplant'", "'Angefragt'", "'Eingebucht'", "'Kommentar'", "'Anfragen'"] as $key) {
        assertTrue(str_contains($panel, '$l->t(' . $key . ')'), "Z54: l10n-Key {$key} fehlt im Panel");
    }
    // Z63/Z64: Mail-Template liegt wieder im Einstellungen-Tab als breiter RTE (kein eigener Tab mehr)
    assertTrue(!str_contains($template, 'bq-panel-mailtemplates'), 'Z64: Mailvorlagen-Panel darf nicht mehr existieren');
    $settingsStart = strpos($template, 'id="bq-panel-settings"');
    $nextPanel = strpos($template, '<section id="bq-panel-', $settingsStart + 10);
    $settings = substr($template, $settingsStart, ($nextPanel !== false ? $nextPanel : strlen($template)) - $settingsStart);
    assertTrue(str_contains($settings, 'name="mailTemplate"'), 'Z64: Mail-Template-Feld (RTE) im Settings-Panel fehlt');
    assertTrue((bool)preg_match('/data-mail-rte[\s\S]*?contenteditable="true"/', $settings), 'Z64: RTE im Settings-Panel fehlt');
    assertTrue(str_contains($settings, '{dozentin}') && str_contains($settings, '{termine}'), 'Z64: Platzhalter-Dokumentation fehlt im Settings-Panel');
});
