<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

/**
 * Z60: Der „Bearbeiten“-Button wandert aus der Dozentinnen-Übersichtstabelle in das
 * Info-Overlay (Z57). Die Tabelle hat keine Bearbeiten-Spalte/-Zelle mehr; das
 * Info-Overlay pro Dozentin enthält einen „Bearbeiten“-Button, der das Edit-Overlay
 * (lecturer-edit-<id>) öffnet.
 */

TestRunner::test('Z60 Template: keine Bearbeiten-Spalte/-Zelle mehr in der Übersichtstabelle', static function (): void {
    $template = (string)file_get_contents(__DIR__ . '/../templates/index.php');
    $panelStart = strpos($template, 'id="bq-panel-lecturers"');
    assertTrue($panelStart !== false, 'Z60: Dozentinnen-Panel fehlt');
    $panel = substr($template, $panelStart);

    // Spaltenkopf „Bearbeiten“ entfernt
    assertTrue((bool)preg_match('/<th><\\?php p\\(\$l->t\\(\'Bearbeiten\'\\)\); \\?><\\/th>/', $panel) === false, 'Z60: Spaltenkopf „Bearbeiten“ muss entfernt sein');
    // Tabellen-Body: kein Bearbeiten-Button (data-open-overlay="lecturer-edit-...") mehr in der Tabelle
    $tbodyStart = strpos($panel, '<tbody>');
    $tbodyEnd = strpos($panel, '</tbody>');
    assertTrue($tbodyStart !== false && $tbodyEnd !== false, 'Z60: Tabellen-Body fehlt');
    $tbody = substr($panel, $tbodyStart, $tbodyEnd - $tbodyStart);
    assertTrue(!str_contains($tbody, 'data-open-overlay="lecturer-edit-'), 'Z60: Bearbeiten-Button darf nicht mehr im Tabellen-Body stehen');
    // verbleibende Spalten: Name/Typ/Referenz/Zuordnung
    foreach (['Name', 'Typ', 'Referenz', 'Zuordnung'] as $col) {
        assertTrue((bool)preg_match('/<th><\\?php p\\(\$l->t\\(\'' . $col . '\'\\)\); \\?><\\/th>/', $panel), "Z60: Spaltenkopf „{$col}“ muss erhalten bleiben");
    }
});

TestRunner::test('Z60 Template: Info-Overlay enthält Bearbeiten-Button, der das Edit-Overlay öffnet', static function (): void {
    $template = (string)file_get_contents(__DIR__ . '/../templates/index.php');
    $panelStart = strpos($template, 'id="bq-panel-lecturers"');
    $panel = substr($template, $panelStart);

    // Pro Dozentin: Info-Overlay mit data-open-overlay="lecturer-edit-<id>" Button IM Info-Overlay
    assertTrue((bool)preg_match(
        '/data-overlay="lecturer-info-<\\?php p\\(\(string\)\\$lecturer\[\'id\'\]\); \\?>"[\\s\\S]*?data-open-overlay="lecturer-edit-<\\?php p\\(\(string\)\\$lecturer\[\'id\'\]\); \\?>"[\\s\\S]*?\\$l->t\(\'Bearbeiten\'\)/',
        $panel
    ), 'Z60: Info-Overlay muss einen „Bearbeiten“-Button (data-open-overlay="lecturer-edit-<id>") enthalten');

    // Der Button steht innerhalb des Info-Overlays (vor dessen schließendem </div> des Overlays,
    // d. h. vor dem Edit-Overlay-Block)
    $infoPos = strpos($panel, 'data-overlay="lecturer-info-');
    $editOverlayPos = strpos($panel, 'data-overlay="lecturer-edit-');
    $btnPos = strpos($panel, 'data-open-overlay="lecturer-edit-');
    assertTrue($infoPos !== false && $editOverlayPos !== false && $btnPos !== false, 'Z60: Info-/Edit-Overlay oder Bearbeiten-Button fehlt');
    assertTrue($btnPos > $infoPos && $btnPos < $editOverlayPos, 'Z60: Bearbeiten-Button muss innerhalb des Info-Overlays (vor dem Edit-Overlay) liegen');

    // Edit-Overlay selbst bleibt erhalten (Status-/Daten-Formulare)
    assertTrue((bool)preg_match('/data-overlay="lecturer-edit-<\\?php[\\s\\S]*?name="targetStatus"/', $panel), 'Z60: Edit-Overlay mit Status-Formular muss erhalten bleiben');
    assertTrue((bool)preg_match('#data-overlay="lecturer-edit-<\\?php[\\s\\S]*?name="phone"#', $panel), 'Z60: Edit-Overlay mit Telefonfeld (Z56) muss erhalten bleiben');
});

TestRunner::test('Z60 Script: data-open-overlay-Wechsel schließt das aktuell offene Overlay (Info -> Edit)', static function (): void {
    $script = (string)file_get_contents(__DIR__ . '/../js/main.js');
    assertTrue((bool)preg_match('/openBtn\\?\\.closest\\?\\.\\?\\(\'\\[data-overlay\\]/', $script)
        || str_contains($script, "openBtn.closest?.('[data-overlay]"), 'Z60: JS muss beim Overlay-Wechsel das enthaltende Overlay ermitteln');
    assertTrue((bool)preg_match('/closeOverlayEl\\(current\\)|closeOverlayEl\\(openBtn\\.closest/', $script), 'Z60: JS muss das bisherige Overlay vor dem Öffnen des neuen schließen');
});
