<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

// Z64: Rückbau/Korrektur zu Z63 — der eigene Tab „Mailvorlagen“ wird entfernt; das Mail-Template
// lebt wieder im Tab „Einstellungen“, dort als breiter RTE (contenteditable + Toolbar wie die
// IBF-Kurzbeschreibung, volle Kartenbreite). Speichern unverändert: PUT /api/settings/mail-template
// mit IbfHtmlSanitizer, AppConfig-Schlüssel mail_template.

TestRunner::test('Z64.1 Kein Mailvorlagen-Tab mehr: Template ohne bq-tab/bq-panel-mailtemplates, PageController ohne mailtemplates', static function (): void {
    $template = (string)file_get_contents(__DIR__ . '/../templates/index.php');
    assertTrue(!str_contains($template, 'bq-tab-mailtemplates'), 'Z64: Tab-Button bq-tab-mailtemplates darf nicht mehr existieren');
    assertTrue(!str_contains($template, 'bq-panel-mailtemplates'), 'Z64: Panel bq-panel-mailtemplates darf nicht mehr existieren');
    $page = (string)file_get_contents(__DIR__ . '/../lib/Controller/PageController.php');
    assertTrue(!str_contains($page, "'mailtemplates'"), 'Z64: PageController.activeTab darf „mailtemplates“ nicht mehr erlauben');
    // Default-Tab bleibt „runs“ (Z40)
    assertTrue((bool)preg_match("/allowed\\s*=\\s*\\[[^\\]]*'runs'/", $page) || str_contains($page, "'runs'"), 'Z64: Default-Tab runs muss erhalten bleiben');
});

TestRunner::test('Z64.2 Einstellungen-Panel enthält den breiten RTE mit Toolbar, hidden Input, Platzhalter-Doku und PUT-Endpunkt', static function (): void {
    $template = (string)file_get_contents(__DIR__ . '/../templates/index.php');
    $settingsStart = strpos($template, 'id="bq-panel-settings"');
    assertTrue($settingsStart !== false, 'Z64: Settings-Panel fehlt');
    $nextPanel = strpos($template, '<section id="bq-panel-', $settingsStart + 10);
    $settings = substr($template, $settingsStart, ($nextPanel !== false ? $nextPanel : strlen($template)) - $settingsStart);
    // RTE im Settings-Panel
    assertTrue((bool)preg_match('/data-mail-rte[\s\S]*?contenteditable="true"/', $settings), 'Z64: RTE (data-mail-rte contenteditable) im Einstellungen-Panel fehlt');
    assertTrue(str_contains($settings, 'name="mailTemplate"'), 'Z64: hidden Input name="mailTemplate" im Settings-Panel fehlt');
    // Toolbar wie IBF-Kurzbeschreibung
    assertTrue(str_contains($settings, 'bq-ibf-rte-toolbar'), 'Z64: RTE-Toolbar (bq-ibf-rte-toolbar) im Settings-Panel fehlt');
    assertTrue(str_contains($settings, 'data-mail-rte-cmd="bold"'), 'Z64: Toolbar-Button data-mail-rte-cmd="bold" fehlt');
    assertTrue(str_contains($settings, 'data-mail-rte-link'), 'Z64: Toolbar-Button data-mail-rte-link fehlt');
    // eigener Save-Endpunkt unverändert
    assertTrue(str_contains($settings, 'data-endpoint="/api/settings/mail-template"'), 'Z64: Form-Endpunkt /api/settings/mail-template fehlt');
    assertTrue(str_contains($settings, 'data-method="PUT"'), 'Z64: Form-Methode PUT fehlt');
    // Platzhalter-Doku bleibt
    assertTrue(str_contains($settings, '{dozentin}') && str_contains($settings, '{dozentinEmail}') && str_contains($settings, '{bq}')
        && str_contains($settings, '{termine}') && str_contains($settings, '{kontakt}') && str_contains($settings, '{verantwortlichePfk}'), 'Z64: Platzhalter-Doku fehlt im Settings-Panel');
});

TestRunner::test('Z64.3 CSS: RTE volle Breite per Klasse — NC-Core setzt div[contenteditable]{width:130px}, Klassen-Regel muss greifen', static function (): void {
    $css = (string)file_get_contents(__DIR__ . '/../css/style.css');
    assertTrue((bool)preg_match('/\.bq-ibf-rte[\[\{][^}]*width:\s*100%/m', $css), 'Z64: klassenbasierte width:100%-Regel für .bq-ibf-rte fehlt (nur ID-Scope reicht nicht, Z63-RTE war 130px breit)');
    assertTrue((bool)preg_match('/\.bq-ibf-rte[\[\{][^}]*min-height:/m', $css), 'Z64: .bq-ibf-rte braucht min-height');
    assertTrue((bool)preg_match('/div\.bq-ibf-rte\[contenteditable="true"\]/', $css), 'Z64: Spezifitaet (0,2,1) gegen NC-Core div[contenteditable]{width:130px} fehlt');
    assertTrue(str_contains($css, '130px'), 'Z64: Doku-Kommentar zum NC-Core-Override (130px) sollte erhalten bleiben');
});

TestRunner::test('Z64.4 JS: RTE-Init + Toolbar-Delegation (data-mail-rte-cmd/link) in main.js', static function (): void {
    $js = (string)file_get_contents(__DIR__ . '/../js/main.js');
    assertTrue(str_contains($js, 'data-mail-rte'), 'Z64: RTE-Init ([data-mail-rte]) fehlt in main.js');
    assertTrue(str_contains($js, 'name="mailTemplate"'), 'Z64: RTE-Spiegelung in hidden Input mailTemplate fehlt');
    assertTrue(str_contains($js, 'data-mail-rte-cmd'), 'Z64: Toolbar-Delegation [data-mail-rte-cmd] fehlt in main.js');
    assertTrue(str_contains($js, 'data-mail-rte-link'), 'Z64: Toolbar-Link [data-mail-rte-link] fehlt in main.js');
    assertTrue(str_contains($js, 'execCommand'), 'Z64: execCommand für Toolbar-Befehle fehlt');
});

TestRunner::test('Z64.5 Serverseitig unverändert: PUT /api/settings/mail-template + IbfHtmlSanitizer + AppConfig mail_template', static function (): void {
    $routes = (string)file_get_contents(__DIR__ . '/../appinfo/routes.php');
    assertTrue((bool)preg_match("#run\\#updateMailTemplate.*?/api/settings/mail-template.*?verb' => 'PUT'#s", $routes), 'Z64: Route PUT /api/settings/mail-template muss erhalten bleiben');
    $run = (string)file_get_contents(__DIR__ . '/../lib/Controller/RunController.php');
    assertTrue(str_contains($run, 'updateMailTemplate'), 'Z64: RunController::updateMailTemplate fehlt');
    assertTrue(str_contains($run, 'IbfHtmlSanitizer'), 'Z64: Sanitizer (IbfHtmlSanitizer) muss erhalten bleiben');
    $service = (string)file_get_contents(__DIR__ . '/../lib/Service/PlanningSettingsService.php');
    assertTrue(str_contains($service, 'updateMailTemplate') && str_contains($service, 'getMailTemplate'), 'Z64: PlanningSettingsService update/getMailTemplate fehlen');
    assertTrue((bool)preg_match("/updateMailTemplate[\s\S]*?'mail_template'/", $service), 'Z64: AppConfig-Schlüssel mail_template muss geschrieben werden');
});
