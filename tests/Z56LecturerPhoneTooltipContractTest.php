<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use DomainException;
use OCA\FlzBqPlanning\Controller\TeachingController;
use OCA\FlzBqPlanning\Repository\TeachingRepository;
use OCA\FlzBqPlanning\Service\TeachingService;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;

/**
 * Z56: (1) Telefonnummer für externe Dozent*innen (Migration phone-Spalte, Aufnahme-/Edit-Formular,
 * Validierung, Persistenz) — (2) Dozentinnen-Übersicht zeigt nur den Namen, Details (inkl. Telefon)
 * per Info-Tooltipp (ⓘ, hover/fokus/tastatur, aria-describedby, ESC schließt).
 */

/** Z56-eigener Store-Fake mit phone-Unterstützung. */
final class Z56MemoryTeachingStore implements \OCA\FlzBqPlanning\Contract\TeachingStore {
    public array $lecturerRows = [];
    public array $runRows = [1 => ['id' => 1, 'status' => 'draft', 'version' => 1]];
    public array $requestRows = [];
    private int $nextId = 1;

    public function createLecturer(array $lecturer): int {
        $id = $this->nextId++;
        $this->lecturerRows[$id] = ['id' => $id, 'version' => 1, 'active' => true] + $lecturer;
        return $id;
    }
    public function lecturers(?string $kind = null): array { $rows = array_values($this->lecturerRows); return $kind === null ? $rows : array_values(array_filter($rows, static fn (array $r): bool => ($r['kind'] ?? null) === $kind)); }
    public function lecturer(int $lecturerId): array { if (!isset($this->lecturerRows[$lecturerId])) throw new DomainException('unbekannte Dozentin'); return $this->lecturerRows[$lecturerId]; }
    public function updateLecturerStatus(int $lecturerId, bool $fromActive, bool $toActive, int $expectedVersion, string $actorUid): array { throw new DomainException('not implemented'); }
    public function updateLecturer(int $lecturerId, array $fields, int $expectedVersion, string $actorUid): array {
        $row = $this->lecturerRows[$lecturerId];
        if ((int)$row['version'] !== $expectedVersion) throw new DomainException('stale');
        foreach ($fields as $k => $v) { $row[$k] = $v; }
        $row['version']++;
        $this->lecturerRows[$lecturerId] = $row;
        return $row;
    }
    public function run(int $runId): array { return $this->runRows[$runId]; }
    public function module(int $moduleId): array { return []; }
    public function setLead(int $runId, int $lecturerId, int $expectedVersion, string $actorUid): array { throw new DomainException('not implemented'); }
    public function setLeadOnModules(int $runId, int $lecturerId): int { return 0; }
    public function activeRequestForModule(int $moduleId): ?array { return null; }
    public function createRequest(array $request, int $expectedRunVersion, int $expectedModuleVersion, string $actorUid): int { throw new DomainException('not implemented'); }
    public function request(int $requestId): array { return $this->requestRows[$requestId]; }
    public function requests(): array { return array_values($this->requestRows); }
    public function transitionRequest(int $requestId, string $from, string $to, int $expectedVersion, string $actorUid, string $assignmentAction): array { throw new DomainException('not implemented'); }
    public function setRunAssignment(int $runId, int $lecturerId, string $status, ?string $comment, string $actorUid): array { throw new DomainException('not implemented'); }
    public function setModuleAssignment(int $moduleId, int $lecturerId, string $status, ?string $comment, string $actorUid): array { throw new DomainException('not implemented'); }
}

TestRunner::test('Z56 Migration Version000020 ergänzt phone an flz_bq_lecturers (idempotent) und hebt die App-Version', static function (): void {
    $migration = __DIR__ . '/../lib/Migration/Version000020Date202602160001.php';
    assertTrue(file_exists($migration), 'Z56: Migration Version000020 fehlt');
    $source = (string)file_get_contents($migration);
    assertTrue(str_contains($source, "'phone'"), 'Z56: Migration ergänzt phone');
    assertTrue(str_contains($source, 'flz_bq_lecturers'), 'Z56: Migration betrifft flz_bq_lecturers');
    assertTrue(str_contains($source, 'hasColumn'), 'Z56: Migration muss idempotent via hasColumn sein');
    $info = (string)file_get_contents(__DIR__ . '/../appinfo/info.xml');
    assertTrue((bool)preg_match('#<version>0\.5\.0-dev\.14</version>#', $info), 'Z56: info.xml-Version muss 0.5.0-dev.14 sein');
});

TestRunner::test('Z56 createLecturer persistiert Telefon (großzügiges Format, max 64) und validiert', static function (): void {
    $store = new Z56MemoryTeachingStore();
    $service = new TeachingService();
    $id = $service->createLecturer($store, 'external', '', 'Hans Matschuka', 'hama@hama.de', 'admin', '+49 30 123-456');
    assertSame('+49 30 123-456', $store->lecturerRows[$id]['phone'], 'Z56: phone wird persistiert');
    // leer ist zulässig
    $id2 = $service->createLecturer($store, 'external', '', 'Ohne Telefon', 'ohne@example.invalid', 'admin', '');
    assertSame('', $store->lecturerRows[$id2]['phone'] ?? '', 'Z56: leere Telefonnummer zulässig');
    // ungültig: Buchstaben/Zeichen außerhalb des generous Formats, zu kurz, zu lang
    assertThrows(static fn () => $service->createLecturer($store, 'external', '', 'A B', 'a@b.co', 'admin', 'abc'), DomainException::class, 'Z56: Buchstaben in Telefon abgelehnt');
    assertThrows(static fn () => $service->createLecturer($store, 'external', '', 'A B', 'a@b.co', 'admin', '+'), DomainException::class, 'Z56: zu kurze Telefon abgelehnt');
    assertThrows(static fn () => $service->createLecturer($store, 'external', '', 'A B', 'a@b.co', 'admin', str_repeat('1', 65)), DomainException::class, 'Z56: Telefon > 64 Zeichen abgelehnt');
    // interne PFK: kein Telefon
    assertThrows(static fn () => $service->createLecturer($store, 'internal', 'pfk-x', '', '', 'admin', '0123'), DomainException::class, 'Z56: interne PFK darf keine Telefonnummer haben');
});

TestRunner::test('Z56 updateLecturer bearbeitet Telefon (und Name/E-Mail) mit Versionsprüfung', static function (): void {
    $store = new Z56MemoryTeachingStore();
    $service = new TeachingService();
    $id = $service->createLecturer($store, 'external', '', 'Alt Name', 'alt@example.invalid', 'admin', '');
    $updated = $service->updateLecturer($store, $id, 'Neu Name', 'neu@example.invalid', '0151 234567', 1, 'admin');
    assertSame('Neu Name', $updated['displayName']);
    assertSame('0151 234567', $updated['phone']);
    assertSame(2, $updated['version']);
    assertThrows(static fn () => $service->updateLecturer($store, $id, 'X', 'x@y.zz', '01', 1, 'admin'), DomainException::class, 'Z56: stale version abgelehnt');
    assertThrows(static fn () => $service->updateLecturer($store, 999, 'X', 'x@y.zz', '', 1, 'admin'), DomainException::class, 'Z56: unbekannte Dozentin abgelehnt');
    assertThrows(static fn () => $service->updateLecturer($store, $id, 'X', 'x@y.zz', '??', 2, 'admin'), DomainException::class, 'Z56: ungültige Telefon abgelehnt');
});

TestRunner::test('Z56 Repository mapLecturer liefert phone; updateLecturer schreibt phone mit Version', static function (): void {
    $db = new Support\InMemoryDatabase();
    $repo = new TeachingRepository($db, new RepositoryClock());
    $id = $repo->createLecturer([
        'kind' => 'external', 'nextcloudUid' => null, 'displayName' => 'Externe Lehrkraft',
        'email' => 'l@example.invalid', 'phone' => '+49 30 1', 'createdBy' => 'admin',
    ]);
    $row = $repo->lecturer($id);
    assertSame('+49 30 1', $row['phone'], 'Z56: mapLecturer liefert phone');
    $updated = $repo->updateLecturer($id, ['displayName' => 'Neu', 'email' => 'n@example.invalid', 'phone' => '0170 9'], 1, 'admin');
    assertSame('0170 9', $updated['phone']);
    assertSame(2, $updated['version']);
});

TestRunner::test('Z56 Route + Controller: createLecturer mit phone, updateLecturer POST /api/lecturers/{id} (CSRF, Capability)', static function (): void {
    $routes = (string)file_get_contents(__DIR__ . '/../appinfo/routes.php');
    assertTrue((bool)preg_match("#teaching\\#updateLecturer.*?/api/lecturers/\{id\}.*?verb' => 'POST'#s", $routes), 'Z56: Route POST /api/lecturers/{id} für updateLecturer fehlt');

    $create = new \ReflectionMethod(TeachingController::class, 'createLecturer');
    $params = array_map(static fn (\ReflectionParameter $p): string => $p->getName(), $create->getParameters());
    assertTrue(in_array('phone', $params, true), 'Z56: createLecturer muss phone-Parameter haben');

    $update = new \ReflectionMethod(TeachingController::class, 'updateLecturer');
    assertSame(1, count($update->getAttributes(NoAdminRequired::class)), 'Z56: updateLecturer benötigt NoAdminRequired');
    assertSame(0, count($update->getAttributes(NoCSRFRequired::class)), 'Z56: updateLecturer darf NICHT NoCSRFRequired sein');
    $source = (string)file_get_contents(__DIR__ . '/../lib/Controller/TeachingController.php');
    $body = substr($source, (int)strpos($source, 'function updateLecturer'));
    $body = substr($body, 0, (int)strpos($body, "\n    }\n"));
    assertTrue(str_contains($body, 'AuthorizationService::TEACHING') && str_contains($body, 'AuthorizationService::PFK_POOL'), 'Z56: updateLecturer prüft TEACHING/PFK_POOL je nach Dozentinnentyp');
});

TestRunner::test('Z56 Template: Telefonfeld im Aufnahme-/Edit-Overlay + Info-Overlay (ⓘ, data-open-overlay) in der Übersicht (Z57)', static function (): void {
    $template = (string)file_get_contents(__DIR__ . '/../templates/index.php');
    $panelStart = strpos($template, 'id="bq-panel-lecturers"');
    assertTrue($panelStart !== false, 'Z56: Dozentinnen-Panel fehlt');
    $panel = substr($template, $panelStart);
    // Aufnahme-Formular extern: Telefonfeld
    assertTrue((bool)preg_match('/name="phone"/', $panel), 'Z56: Telefonfeld (name="phone") im Dozentinnen-Panel fehlt');
    // Edit-Formular pro Zeile mit phone + version
    assertTrue((bool)preg_match('#data-endpoint="/api/lecturers/<\?php.*?\{id\}"#', $panel) || str_contains($panel, '/api/lecturers/<?php p((string)$lecturer['), 'Z56: Edit-Formular mit Dozentinnen-Endpunkt fehlt');
    // Info-Button in der Namensspalte oeffnet Info-Overlay (Z57: echtes Overlay role=dialog statt Tooltip)
    assertTrue(str_contains($panel, 'data-lecturer-info'), 'Z56: Info-Button (data-lecturer-info) fehlt');
    assertTrue((bool)preg_match('/data-lecturer-info="<\?php[\s\S]*?data-open-overlay="lecturer-info-</', $panel), 'Z57: Info-Button muss Info-Overlay oeffnen (data-open-overlay)');
    assertTrue((bool)preg_match('/data-overlay="lecturer-info-<\?php[\s\S]*?role="dialog"/', $panel), 'Z57: Info-Overlay (role=dialog) fehlt');
    assertTrue(str_contains($panel, 'data-lecturer-phone') || str_contains($panel, '$lecturer[\'phone\']'), 'Z56: Telefon muss im Info-Overlay/Daten verfügbar sein');
    // l10n-Keys für neue sichtbare Texte
    foreach (["'Telefonnummer'", "'Info'", "'Telefon'"] as $key) {
        assertTrue(str_contains($panel, '$l->t(' . $key . ')'), "Z56: l10n-Key {$key} fehlt im Panel");
    }
});
