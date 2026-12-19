<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use OCA\FlzBqPlanning\Service\LecturerOverviewService;

/**
 * Z58: Dozentinnen-Übersicht — Spalten „Kontakt“, „Angefragt“, „Bestätigt“ entfallen
 * (Inhalte sind über die Info-/Edit-Overlays erreichbar, Z57). Übrig: Name (+Info),
 * Typ, Referenz, Zuordnung, Bearbeiten. Alle Zellen oben ausgerichtet (vertical-align: top).
 * Service-Daten ohne tote Keys: requested/confirmed/assignments bleiben über die Overlays konsumiert.
 */

TestRunner::test('Z58 Template: Übersicht hat nur noch Name/Typ/Referenz/Zuordnung/Bearbeiten — keine Kontakt/Angefragt/Bestätigt-Spalten', static function (): void {
    $template = (string)flz_bq_template_source();
    $panelStart = strpos($template, 'id="bq-panel-lecturers"');
    assertTrue($panelStart !== false, 'Z58: Dozentinnen-Panel fehlt');
    $panel = substr($template, $panelStart);

    // entfernte Spaltenköpfe
    foreach (['Kontakt', 'Angefragt', 'Bestätigt'] as $col) {
        assertTrue((bool)preg_match('/<th><\?php p\(\$l->t\(\'' . $col . '\'\)\); \?><\/th>/', $panel) === false, "Z58: Spaltenkopf „{$col}“ muss entfernt sein");
    }
    // verbleibende Spaltenköpfe
    foreach (['Name', 'Typ', 'Referenz', 'Zuordnung'] as $col) {
        assertTrue((bool)preg_match('/<th><\?php p\(\$l->t\(\'' . $col . '\'\)\); \?><\/th>/', $panel), "Z58: Spaltenkopf „{$col}“ fehlt");
    }
    // Z60: „Bearbeiten“ ist keine Spalte mehr — der Button liegt im Info-Overlay
    assertTrue((bool)preg_match('/<th><\\?php p\\(\\$l->t\\(\'Bearbeiten\'\\)\\); \\?><\\/th>/', $panel) === false, 'Z60: Spaltenkopf „Bearbeiten“ muss entfernt sein');
    // Tabellen-Body: keine entfernten Zellen mehr (data-requested/data-confirmed/E-Mail-Zelle)
    $tbodyStart = strpos($panel, '<tbody>');
    $tbodyEnd = strpos($panel, '</tbody>');
    assertTrue($tbodyStart !== false && $tbodyEnd !== false, 'Z58: Tabellen-Body fehlt');
    $tbody = substr($panel, $tbodyStart, $tbodyEnd - $tbodyStart);
    assertTrue(!str_contains($tbody, 'data-requested'), 'Z58: Zelle data-requested muss aus dem Body entfernt sein');
    assertTrue(!str_contains($tbody, 'data-confirmed'), 'Z58: Zelle data-confirmed muss aus dem Body entfernt sein');
    // E-Mail darf nicht mehr als eigene Zelle gerendert werden ($lecturer['email'] nur noch in data-Attribut/Overlays)
    assertTrue((bool)preg_match('/<td><\?php p\(\(string\)\(\$lecturer\[\'email\'\]/', $tbody) === false, 'Z58: E-Mail-Zelle muss aus dem Body entfernt sein');
    // Name + Info bleiben, Referenz als eigene Spalte, Zuordnung + Bearbeiten bleiben
    assertTrue(str_contains($tbody, 'bq-lecturer-cell') && str_contains($tbody, 'data-lecturer-info'), 'Z58: Namenszelle mit Info-Button fehlt');
    assertTrue(str_contains($tbody, "data-lecturer-overview"), 'Z58: data-lecturer-overview fehlt');
    assertTrue(str_contains($tbody, 'data-assignments'), 'Z58: Zuordnungs-Spalte fehlt');
    assertTrue(!str_contains($tbody, 'data-open-overlay="lecturer-edit-'), 'Z60: Bearbeiten-Button darf nicht mehr im Tabellen-Body stehen (liegt im Info-Overlay)');
    // Tabelle traegt die Klasse fuer vertical-align
    assertTrue((bool)preg_match('/<table class="[^"]*\bbq-lecturers-table\b[^"]*"/', $panel), 'Z58: Tabelle braucht class="bq-lecturers-table"');
    assertTrue((bool)preg_match('/<table class="[^"]*\bflz-table\b[^"]*"/', $panel), 'Z58: Tabelle traegt die Shared-Basis-Klasse flz-table');
});

TestRunner::test('Z58 CSS: Zellen der Dozentinnen-Übersicht oben ausgerichtet (vertical-align: top für th/td)', static function (): void {
    $css = (string)file_get_contents(__DIR__ . '/../css/style.css');
    // vertical-align: top kommt ueber die Shared-Basis (.flz-table th/td) — die Tabelle muss flz-table tragen
    $panel = (string)file_get_contents(__DIR__ . '/../templates/partials/frontend/panel-lecturers.php');
    assertTrue((bool)preg_match('/<table class="[^"]*\bflz-table\b[^"]*"/', $panel), 'Z58: flz-table auf der Uebersichtstabelle fehlt (vertical-align: top via Shared-Basis)');
});

TestRunner::test('Z58 Service: keine toten Keys — requested/confirmed/assignments werden weiterhin von den Overlays konsumiert', static function (): void {
    $service = new LecturerOverviewService();
    $lecturers = [
        ['id' => 2, 'kind' => 'external', 'nextcloudUid' => null, 'displayName' => 'Hans Matschuka', 'email' => 'hama@hama.de', 'active' => true, 'version' => 1],
    ];
    $runs = [
        ['id' => 29, 'label' => 'BQ 2027-01', 'leadLecturerId' => 1, 'modules' => [['id' => 501, 'lecturerId' => 2, 'lecturerMode' => 'external']]],
    ];
    $requests = [
        ['id' => 7, 'moduleId' => null, 'runId' => 29, 'lecturerId' => 2, 'status' => 'confirmed', 'comment' => null, 'version' => 1],
    ];
    $overview = $service->build($lecturers, $runs, $requests);
    assertSame(1, count($overview));
    // Keys existieren weiterhin …
    assertTrue(array_key_exists('requested', $overview[0]) && array_key_exists('confirmed', $overview[0]), 'Z58: requested/confirmed müssen im Service-Vertrag bleiben');
    assertSame([], $overview[0]['requested']);
    assertSame(['BQ 2027-01'], $overview[0]['confirmed']);
    assertSame(1, count($overview[0]['assignments']));
    // … und werden im Template (Info-Overlay) konsumiert — sonst wären sie tote Keys
    $template = (string)flz_bq_template_source();
    assertTrue(str_contains($template, "\$ov['requested']"), 'Z58: Info-Overlay konsumiert requested — Key ist nicht tot');
    assertTrue(str_contains($template, "\$ov['confirmed']"), 'Z58: Info-Overlay konsumiert confirmed — Key ist nicht tot');
});
