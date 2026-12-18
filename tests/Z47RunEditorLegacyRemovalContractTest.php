<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

// Z47: Run-Editor (Durchlauf bearbeiten) — Legacy-Bereich unter dem Wochenplaner entfernt.
// Modul-Bearbeitung passiert ausschliesslich ueber den Planer (Drag&Drop + Edit-Overlay, Z43/Z46).
// Haupt-PFK bleibt als kompakte Zeile in der Kopfzeile des Run-Editors (Z45.4).

$runOverlayRegion = static function (string $tpl): string {
    $start = strpos($tpl, 'class="bq-run-overlays"');
    $end = strpos($tpl, 'bq-planning-actions');
    assertTrue($start !== false && $end !== false && $end > $start, 'Z47: Run-Overlays-Region im Template nicht gefunden');
    return substr($tpl, $start, $end - $start);
};

TestRunner::test('Z47a: Run-Overlay ohne Legacy-Modul-Tabelle (bq-table-wrap + reorder-Formulare)', static function () use ($runOverlayRegion): void {
    $tpl = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
    $region = $runOverlayRegion($tpl);
    assertTrue(!str_contains($region, '<div class="bq-table-wrap">'), 'Z47: Legacy-Modul-Tabelle (bq-table-wrap) im Run-Overlay noch vorhanden');
    assertTrue(!str_contains($region, '/modules/reorder'), 'Z47: reorder-Formular (Nach oben/unten) im Run-Overlay noch vorhanden');
    assertTrue(!str_contains($region, 'Nach oben') && !str_contains($region, 'Nach unten'), 'Z47: Nach-oben/unten-Buttons noch vorhanden');
});

TestRunner::test('Z47b: Run-Overlay ohne gestapelte "Modul bearbeiten"-Karten (bq-module-editor)', static function () use ($runOverlayRegion): void {
    $tpl = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
    $region = $runOverlayRegion($tpl);
    assertTrue(!str_contains($region, 'class="bq-module-editor"'), 'Z47: bq-module-editor-Karten noch im Run-Overlay');
    assertTrue(!str_contains($region, "Modul bearbeiten:"), 'Z47: "Modul bearbeiten:"-Ueberschriften noch im Run-Overlay');
    assertTrue(!str_contains($region, 'Änderungen speichern'), 'Z47: Legacy-Save-Button "Änderungen speichern" noch im Run-Overlay');
});

TestRunner::test('Z47c: Run-Overlay ohne Legacy-"Modul hinzufügen"-Formular (Modulschlüssel) und ohne teaching-requests-Formulare', static function () use ($runOverlayRegion): void {
    $tpl = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
    $region = $runOverlayRegion($tpl);
    assertTrue(!str_contains($region, 'name="moduleKey"'), 'Z47: Legacy-Modulschlüssel-Formular noch im Run-Overlay');
    assertTrue(!str_contains($region, 'Modul hinzufügen'), 'Z47: Legacy-"Modul hinzufügen"-Button noch im Run-Overlay');
    assertTrue(!str_contains($region, '/teaching-requests"'), 'Z47: teaching-requests-Formular noch im Run-Overlay');
    assertTrue(!str_contains($region, 'Externe Dozentin für'), 'Z47: Legacy-Externe-Dozentin-Formulare noch im Run-Overlay');
});

TestRunner::test('Z47d: Haupt-PFK-Form in der Kopfzeile des Run-Editors (neben Schliessen), nicht unter dem Planer', static function () use ($runOverlayRegion): void {
    $tpl = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
    $region = $runOverlayRegion($tpl);
    // Kopfzeile mit Schliessen-Button + PFK-Form
    assertTrue((bool)preg_match('/class="bq-run-overlay-head"[\\s\\S]{0,2000}?data-close-overlay[\\s\\S]{0,2000}?data-run-lead-form=/', $region)
        || (bool)preg_match('/data-close-overlay[\\s\\S]{0,2000}?data-run-lead-form=/', $region), 'Z47: Haupt-PFK-Form nicht in der Kopfzeile neben data-close-overlay');
    // PFK-Form steht VOR dem Run-Editor/Planer (nicht als Block darunter)
    $posLead = strpos($region, 'data-run-lead-form=');
    $posEditor = strpos($region, 'data-run-editor=');
    assertTrue($posLead !== false && $posEditor !== false && $posLead < $posEditor, 'Z47: data-run-lead-form muss vor data-run-editor (Kopfzeile) liegen');
    // "Aktuell:"-Anzeige bleibt erhalten (Z45.4)
    assertTrue((bool)preg_match('/data-run-lead-current="<\\?php/', $region), 'Z47/Z45.4: data-run-lead-current fehlt');
    assertTrue((bool)preg_match('/data-run-lead-select="<\\?php/', $region), 'Z47/Z45.4: data-run-lead-select fehlt');
    // statische alte "Haupt-PFK:"-Zeile entfällt (wird durch Aktuell:-Anzeige ersetzt)
    assertTrue(!str_contains($region, '<p>Haupt-PFK:'), 'Z47: statische Haupt-PFK-Zeile noch vorhanden');
});

TestRunner::test('Z47e: Planer bleibt im Run-Editor (data-run-planer + Planer-Dialog + Edit-Hooks)', static function () use ($runOverlayRegion): void {
    $tpl = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
    $region = $runOverlayRegion($tpl);
    assertTrue((bool)preg_match('/data-run-planer="<\\?php/', $region), 'Z47: data-run-planer fehlt im Run-Overlay');
    assertTrue((bool)preg_match('/data-planer-dialog/', $region), 'Z47: Planer-Edit-Dialog fehlt im Run-Overlay');
    assertTrue(str_contains($region, 'data-planer-lecturer-select'), 'Z47/Z46: Dozentinnen-Dropdown im Run-Planer-Dialog fehlt');
    assertTrue(str_contains($region, 'data-planer-edit'), 'Z47: Planer-Edit-Buttons fehlen im Run-Overlay');
});

TestRunner::test('Z47f: serverseitige Endpunkte bleiben erhalten (reorder/teaching-requests/lead-lecturer Routen)', static function (): void {
    $routes = (string)file_get_contents(dirname(__DIR__) . '/appinfo/routes.php');
    assertTrue(str_contains($routes, 'run#moveModule'), 'Z47: Route run#moveModule (reorder) soll serverseitig bleiben');
    assertTrue(str_contains($routes, 'teaching#createRequest'), 'Z47: Route teaching#createRequest soll serverseitig bleiben');
    assertTrue(str_contains($routes, 'teaching#setLead'), 'Z47: Route teaching#setLead (Haupt-PFK) fehlt');
});
