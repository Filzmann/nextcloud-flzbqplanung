<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use DomainException;
use OCA\FlzBqPlanning\Exception\ConflictException;
use OCA\FlzBqPlanning\Service\MailTemplateService;
use OCA\FlzBqPlanning\Service\TeachingService;

/** Z63-eigener TeachingStore-Fake. */
final class Z63MemoryTeachingStore implements \OCA\FlzBqPlanning\Contract\TeachingStore {
    public array $lecturerRows = [
        1 => ['id' => 1, 'kind' => 'internal', 'active' => true, 'version' => 1],
        2 => ['id' => 2, 'kind' => 'external', 'active' => true, 'version' => 1, 'displayName' => 'Hans Matschuka', 'email' => 'hama@hama.de'],
        3 => ['id' => 3, 'kind' => 'external', 'active' => true, 'version' => 1],
    ];
    public array $runRows = [29 => ['id' => 29, 'status' => 'draft', 'version' => 1, 'leadLecturerId' => 1, 'label' => 'BQ 2027-01', 'startsOn' => '2027-01-08', 'endsOn' => '2027-01-22']];
    public array $moduleRows = [
        93 => ['id' => 93, 'runId' => 29, 'title' => 'Pflege 1', 'date' => '2027-01-09', 'startsAt' => '08:00', 'endsAt' => '13:00', 'version' => 1, 'lecturerMode' => 'none', 'lecturerId' => null],
        95 => ['id' => 95, 'runId' => 29, 'title' => 'Z46 Extern Modul', 'date' => '2027-01-12', 'startsAt' => '08:00', 'endsAt' => '08:45', 'version' => 1, 'lecturerMode' => 'external', 'lecturerId' => 2],
        96 => ['id' => 96, 'runId' => 29, 'title' => 'Z46 Lead Modul', 'date' => '2027-01-11', 'startsAt' => '08:00', 'endsAt' => '09:00', 'version' => 1, 'lecturerMode' => 'lead', 'lecturerId' => 1],
    ];
    public array $requestRows = [];
    private int $nextId = 1;

    public function createLecturer(array $lecturer): int { throw new DomainException('ni'); }
    public function lecturers(?string $kind = null): array { return array_values($this->lecturerRows); }
    public function lecturer(int $lecturerId): array { if (!isset($this->lecturerRows[$lecturerId])) throw new DomainException('unbekannte Dozentin'); return $this->lecturerRows[$lecturerId]; }
    public function updateLecturerStatus(int $l, bool $f, bool $t, int $v, string $a): array { throw new DomainException('ni'); }
    public function updateLecturer(int $l, array $f, int $v, string $a): array { throw new DomainException('ni'); }
    public function run(int $runId): array { if (!isset($this->runRows[$runId])) throw new DomainException('unbekannter Run'); return $this->runRows[$runId]; }
    public function module(int $moduleId): array { if (!isset($this->moduleRows[$moduleId])) throw new DomainException('unbekanntes Modul'); return $this->moduleRows[$moduleId]; }
    public function setLead(int $r, int $l, int $v, string $a): array { throw new DomainException('ni'); }
    public function setLeadOnModules(int $r, int $l): int { return 0; }
    public function activeRequestForModule(int $m): ?array { return null; }
    public function createRequest(array $r, int $v1, int $v2, string $a): int { throw new DomainException('ni'); }
    public function request(int $r): array { return $this->requestRows[$r]; }
    public function requests(): array { return array_values($this->requestRows); }
    public function transitionRequest(int $r, string $f, string $t, int $v, string $a, string $asg): array { throw new DomainException('ni'); }
    public function setRunAssignment(int $r, int $l, string $s, ?string $c, string $a): array { throw new DomainException('ni'); }
    public function setModuleAssignment(int $moduleId, int $lecturerId, string $status, ?string $comment, string $actorUid): array {
        foreach ($this->requestRows as $id => $row) {
            if (($row['moduleId'] ?? null) === $moduleId && (int)$row['lecturerId'] !== $lecturerId) {
                throw new ConflictException('bereits anderer Dozentin zugeordnet');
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
 * Z63: (1) Mail-Template als breiter RTE in neuem Tab „Mailvorlagen“ (AppConfig mail_template
 * unverändert, serverseitig sanitized); (2) eine Anfrage über mehrere Module (pluraler
 * Endpoint, Z62-Regel pro Modul enforced); (3) Mail-Render mit mehreren Modul-Terminen (de-DE).
 */

TestRunner::test('Z63.1 Neuer Tab „Mailvorlagen“: PageController erlaubt mailtemplates, Template hat Tab+Panel mit breitem RTE, Settings ohne Mail-Template', static function (): void {
    $page = (string)file_get_contents(__DIR__ . '/../lib/Controller/PageController.php');
    assertTrue(str_contains($page, "'mailtemplates'"), 'Z63: PageController.activeTab muss „mailtemplates“ erlauben');
    $template = (string)file_get_contents(__DIR__ . '/../templates/index.php');
    assertTrue(str_contains($template, 'bq-tab-mailtemplates'), 'Z63: Tab-Button bq-tab-mailtemplates fehlt');
    assertTrue(str_contains($template, 'bq-panel-mailtemplates'), 'Z63: Panel bq-panel-mailtemplates fehlt');
    assertTrue((bool)preg_match('/bq-panel-mailtemplates[\s\S]*?data-mail-rte[\s\S]*?contenteditable="true"/', $template), 'Z63: breiter RTE (data-mail-rte contenteditable) im Mailvorlagen-Tab fehlt');
    assertTrue((bool)preg_match('/data-mail-rte[\s\S]*?name="mailTemplate"/', $template) || (bool)preg_match('/name="mailTemplate"[\s\S]*?data-mail-rte/', $template), 'Z63: verstecktes Input name="mailTemplate" am RTE fehlt');
    // Settings-Panel ohne Mail-Template mehr (Slice bis zum Mailvorlagen-Panel)
    $settingsStart = strpos($template, 'id="bq-panel-settings"');
    $settingsEnd = strpos($template, 'id="bq-panel-mailtemplates"');
    $settings = substr($template, $settingsStart, ($settingsEnd > $settingsStart ? $settingsEnd : strlen($template)) - $settingsStart);
    assertTrue(!str_contains($settings, 'name="mailTemplate"'), 'Z63: Settings-Panel darf kein mailTemplate-Feld mehr enthalten');
});

TestRunner::test('Z63.1 Serverseitig: dedizierter Mail-Template-Endpoint (PUT), sanitize via IbfHtmlSanitizer, AppConfig mail_template', static function (): void {
    $routes = (string)file_get_contents(__DIR__ . '/../appinfo/routes.php');
    assertTrue((bool)preg_match("#run\\#updateMailTemplate.*?/api/settings/mail-template.*?verb' => 'PUT'#s", $routes), 'Z63: Route PUT /api/settings/mail-template fehlt');
    $run = (string)file_get_contents(__DIR__ . '/../lib/Controller/RunController.php');
    assertTrue(str_contains($run, 'updateMailTemplate'), 'Z63: RunController::updateMailTemplate fehlt');
    assertTrue(str_contains($run, 'IbfHtmlSanitizer'), 'Z63: Mail-Template muss serverseitig sanitized werden (IbfHtmlSanitizer)');
    $service = (string)file_get_contents(__DIR__ . '/../lib/Service/PlanningSettingsService.php');
    assertTrue(str_contains($service, 'updateMailTemplate'), 'Z63: PlanningSettingsService::updateMailTemplate fehlt');
    assertTrue((bool)preg_match("/updateMailTemplate[\s\S]*?'mail_template'/", $service), 'Z63: updateMailTemplate muss AppConfig-Schlüssel mail_template schreiben');
});

TestRunner::test('Z63.2 Pluraler Modul-Assignment-Endpoint + Service: eine Anfrage über mehrere Module, Z62-Regel pro Modul', static function (): void {
    $routes = (string)file_get_contents(__DIR__ . '/../appinfo/routes.php');
    assertTrue((bool)preg_match("#teaching\\#setModuleAssignments.*?/api/runs/\{id\}/modules/assignment.*?verb' => 'POST'#s", $routes), 'Z63: Route POST /api/runs/{id}/modules/assignment (plural) fehlt');
    $controller = (string)file_get_contents(__DIR__ . '/../lib/Controller/TeachingController.php');
    assertTrue(str_contains($controller, 'setModuleAssignments'), 'Z63: TeachingController::setModuleAssignments fehlt');

    $store = new Z63MemoryTeachingStore();
    $service = new TeachingService();
    // Eine Anfrage über zwei unbelegte/ eigene Module: 93 (frei) + 95 (lecturer 2) für lecturer 2
    $rows = $service->setModuleAssignments($store, [93, 95], 2, 'requested', 'Sammelanfrage', 'admin');
    assertSame(2, count($rows), 'Z63: pluraler Setter muss beide Module persistieren');
    assertSame(93, $rows[0]['moduleId']);
    assertSame(95, $rows[1]['moduleId']);
    assertSame('requested', $rows[0]['status']);
    // Z62: Modul 96 ist lead -> Run-PFK 1; lecturer 2 darf nicht -> Conflict
    assertThrows(static fn () => $service->setModuleAssignments($store, [93, 96], 2, 'requested', null, 'admin'), ConflictException::class, 'Z63/Z62: pluraler Setter muss Konflikt pro Modul werfen');
    // Unbekanntes Modul in der Liste -> DomainException
    assertThrows(static fn () => $service->setModuleAssignments($store, [93, 999], 2, 'requested', null, 'admin'), DomainException::class, 'Z63: unbekanntes Modul in moduleIds muss ablehnen');
});

TestRunner::test('Z63.3 MailTemplateService: Render mit mehreren Modul-Terminen (de-DE), Platzhalter-Substitution', static function (): void {
    assertTrue(class_exists(MailTemplateService::class), 'Z63: MailTemplateService fehlt');
    $service = new MailTemplateService();
    $store = new Z63MemoryTeachingStore();
    $out = $service->buildPreview($store, 2, [93, 95], 'Hallo {dozentin}, {bq}: {termine} Kontakt: {kontakt}');
    assertTrue(str_contains($out['body'], 'Hans Matschuka'), 'Z63: {dozentin} fehlt');
    assertTrue(str_contains($out['body'], 'BQ 2027-01'), 'Z63: {bq} fehlt');
    assertTrue(str_contains($out['body'], '09.01.2027, 08:00–13:00'), 'Z63: Termin Modul 93 de-DE fehlt: ' . $out['body']);
    assertTrue(str_contains($out['body'], '12.01.2027, 08:00–08:45'), 'Z63: Termin Modul 95 de-DE fehlt');
    assertTrue(str_contains($out['body'], 'Pflege 1') && str_contains($out['body'], 'Z46 Extern Modul'), 'Z63: Modul-Titel in {termine} fehlen');
    assertTrue(!str_contains($out['body'], '{termine}'), 'Z63: {termine} muss substituiert sein');
    // mailPreview-Route
    $routes = (string)file_get_contents(__DIR__ . '/../appinfo/routes.php');
    assertTrue(str_contains($routes, 'teaching#mailPreview'), 'Z63: Route mailPreview fehlt');
    // {bq} kommt aus dem Run-Label: TeachingRepository::run() muss 'label' mappen
    $repo = (string)file_get_contents(__DIR__ . '/../lib/Repository/TeachingRepository.php');
    assertTrue((bool)preg_match('/flz_bq_runs[\s\S]{0,400}?\'label\' => \(string\)\(\$row\[\'label\'\]/', $repo), 'Z63: TeachingRepository::run() muss das Run-Label mappen (sonst {bq} leer)');
    // Leerer Template-Parameter -> gespeichertes AppConfig-Template (Tab Mailvorlagen) als Fallback
    $controller = (string)file_get_contents(__DIR__ . '/../lib/Controller/TeachingController.php');
    assertTrue(str_contains($controller, 'getMailTemplate()'), 'Z63: mailPreview muss bei leerem template das gespeicherte AppConfig-Template (getMailTemplate) nutzen');
    assertTrue((bool)preg_match('/mailPreview[\s\S]{0,500}?settings\?->getMailTemplate\(\)/', $controller), 'Z63: mailPreview-Fallback auf gespeichertes Template fehlt');
});

TestRunner::test('Z63.3 Template: Compose-Overlay mit editierbarem Mailtext + Checkbox-Mehrfachauswahl in der Zuordnung', static function (): void {
    $template = (string)file_get_contents(__DIR__ . '/../templates/index.php');
    $panelStart = strpos($template, 'id="bq-panel-lecturers"');
    $panel = substr($template, $panelStart);
    // Compose-Overlay (einmalig) mit editierbarem Textfeld + mailto-Button
    assertTrue(str_contains($panel, 'data-overlay="mail-compose"'), 'Z63: Compose-Overlay (data-overlay="mail-compose") fehlt');
    assertTrue((bool)preg_match('/data-overlay="mail-compose"[\s\S]*?data-mail-compose-text/', $panel), 'Z63: editierbares Mailtext-Feld (data-mail-compose-text) im Overlay fehlt');
    assertTrue((bool)preg_match('/data-overlay="mail-compose"[\s\S]*?data-mail-compose-send/', $panel), 'Z63: mailto-Senden-Button (data-mail-compose-send) fehlt');
    // Checkbox pro Modul-Zeile für Mehrfachauswahl
    assertTrue((bool)preg_match('/data-assignment-select/', $panel), 'Z63: Checkbox data-assignment-select pro Modul-Zeile fehlt');
    // Mail-Button öffnet Compose-Overlay (bleibt data-assignment-mail)
    assertTrue(str_contains($panel, 'data-assignment-mail'), 'Z63: Anfragen-Button (data-assignment-mail) muss erhalten bleiben');
});
