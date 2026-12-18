<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

/**
 * Z57: Tab „Dozentinnen" — Umstrukturierung auf Overlays.
 *  1. Die beiden Aufnahme-Karten (.bq-grid mit zwei Formularen) entfallen; stattdessen
 *     EIN Button „Neu PFK / Extern“ (data-open-overlay="lecturer-new") + Overlay mit
 *     Umschalter Interne PFK / Externe Dozentin (data-lecturer-new-kind + Panels).
 *  2. Pro Zeile Edit-/Status-Overlay (data-overlay="lecturer-edit-<id>") mit beiden
 *     bestehenden Formularen (POST /api/lecturers/<id> und .../status).
 *  3. Die Status-Spalte der Übersicht entfällt (nur noch Bearbeiten-Spalte).
 *  4. Info als echtes Overlay (role="dialog", data-overlay="lecturer-info-<id>"),
 *     NICHT als Tooltip-Span in der Tabellenzelle und ohne hidden-Ancestor.
 */

TestRunner::test('Z57 Template: keine Aufnahme-Karten (.bq-grid) mehr, ein Neu-Button + Neu-Overlay mit PFK/Extern-Umschalter', static function (): void {
    $template = (string)file_get_contents(__DIR__ . '/../templates/index.php');
    $panelStart = strpos($template, 'id="bq-panel-lecturers"');
    assertTrue($panelStart !== false, 'Z57: Dozentinnen-Panel fehlt');
    $panel = substr($template, $panelStart);

    // (1) alte Karten-Struktur entfernt
    assertTrue(!str_contains($panel, 'class="bq-grid"'), 'Z57: Aufnahme-Karten (.bq-grid) müssen entfernt sein');
    $newOverlayPos = strpos($panel, 'data-overlay="lecturer-new"');
    $firstCreateForm = strpos($panel, 'data-endpoint="/api/lecturers"');
    assertTrue($newOverlayPos !== false && $firstCreateForm !== false && $firstCreateForm > $newOverlayPos, 'Z57: Aufnahme-Formular (POST /api/lecturers) muss ins Neu-Overlay wandern, nicht als Karte direkt im Panel stehen');

    // ein Neu-Button + Overlay
    assertTrue((bool)preg_match('/data-open-overlay="lecturer-new"/', $panel), 'Z57: Neu-Button (data-open-overlay="lecturer-new") fehlt');
    assertTrue(str_contains($panel, '$l->t(\'Neu PFK / Extern\')'), 'Z57: l10n-Key „Neu PFK / Extern“ fehlt');
    assertTrue((bool)preg_match('/data-overlay="lecturer-new"[\s\S]*?role="dialog"[\s\S]*?hidden/', $panel), 'Z57: Neu-Overlay (role=dialog, hidden) fehlt');

    // Umschalter + Panels + bestehende Endpunkte im Overlay
    assertTrue(str_contains($panel, 'data-lecturer-new-kind="internal"'), 'Z57: Umschalter „Interne PFK“ fehlt');
    assertTrue(str_contains($panel, 'data-lecturer-new-kind="external"'), 'Z57: Umschalter „Externe Dozentin“ fehlt');
    assertTrue(str_contains($panel, 'data-lecturer-new-panel="internal"'), 'Z57: Panel „internal“ fehlt');
    assertTrue(str_contains($panel, 'data-lecturer-new-panel="external"'), 'Z57: Panel „external“ fehlt');
    assertTrue((bool)preg_match('#data-overlay="lecturer-new"[\s\S]*?data-endpoint="/api/lecturers"#', $panel), 'Z57: Neu-Overlay muss das bestehende POST /api/lecturers-Formular enthalten');
    assertTrue((bool)preg_match('#data-lecturer-new-panel="internal"[\s\S]*?data-pfk-search#', $panel), 'Z57: internes Panel muss die PFK-Suche (data-pfk-search) enthalten');
    assertTrue((bool)preg_match('#data-lecturer-new-panel="external"[\s\S]*?name="phone"#', $panel), 'Z57: externes Panel muss das Telefonfeld (name="phone") enthalten');
});

TestRunner::test('Z57 Template: keine Status-Spalte mehr in der Übersicht, stattdessen Bearbeiten-Button + Edit-Overlay pro Zeile', static function (): void {
    $template = (string)file_get_contents(__DIR__ . '/../templates/index.php');
    $panelStart = strpos($template, 'id="bq-panel-lecturers"');
    $panel = substr($template, $panelStart);

    // (3) Status-Spaltenkopf entfernt
    assertTrue((bool)preg_match('/<th><\?php p\(\$l->t\(\'Status\'\)\); \?><\/th>/', $panel) === false, 'Z57: Status-Spaltenkopf (<th>) muss entfernt sein');
    // Bearbeiten-Spalte + Button pro Zeile
    assertTrue(str_contains($panel, '$l->t(\'Bearbeiten\')'), 'Z57: Bearbeiten-Spalte/-Button fehlt');
    assertTrue((bool)preg_match('/data-open-overlay="lecturer-edit-<\?php/', $panel), 'Z57: Bearbeiten-Button (data-open-overlay="lecturer-edit-<id>") pro Zeile fehlt');
    // Edit-Formulare (Status + Daten) duerfen nicht mehr als Inline-Formulare im Tabellen-Body stehen
    $tbodyStart = strpos($panel, '<tbody>');
    $tbodyEnd = strpos($panel, '</tbody>');
    assertTrue($tbodyStart !== false && $tbodyEnd !== false, 'Z57: Tabellen-Body fehlt');
    $tbody = substr($panel, $tbodyStart, $tbodyEnd - $tbodyStart);
    assertTrue(!str_contains($tbody, '<form'), 'Z57: keine Inline-Formulare mehr im Übersichtstabellen-Body (alles über Overlays)');

    // (2) Edit-Overlay pro Zeile mit beiden bestehenden Endpunkten
    assertTrue((bool)preg_match('/data-overlay="lecturer-edit-<\?php[\s\S]*?role="dialog"/', $panel), 'Z57: Edit-Overlay (role=dialog) pro Zeile fehlt');
    assertTrue((bool)preg_match('#data-overlay="lecturer-edit-<\?php[\s\S]*?/api/lecturers/<\?php p\(\(string\)\$lecturer\[\'id\'\]\); \?>/status#', $panel), 'Z57: Edit-Overlay muss das Status-Formular (POST .../status) enthalten');
    assertTrue((bool)preg_match('#data-overlay="lecturer-edit-<\?php[\s\S]*?data-endpoint="/api/lecturers/<\?php p\(\(string\)\$lecturer\[\'id\'\]\); \?>"#', $panel), 'Z57: Edit-Overlay muss das Daten-Formular (POST /api/lecturers/<id>) enthalten');
    assertTrue((bool)preg_match('#data-overlay="lecturer-edit-<\?php[\s\S]*?name="phone"#', $panel), 'Z57: Edit-Overlay muss das Telefonfeld enthalten (Z56)');
    assertTrue((bool)preg_match('#data-overlay="lecturer-edit-<\?php[\s\S]*?name="targetStatus"#', $panel), 'Z57: Edit-Overlay muss den Status-Umschalter (targetStatus) enthalten');
});

TestRunner::test('Z57 Template: Info als echtes Overlay (role=dialog) außerhalb der Tabelle, kein Tooltip-Span in der Zelle, kein hidden-Ancestor', static function (): void {
    $template = (string)file_get_contents(__DIR__ . '/../templates/index.php');
    $panelStart = strpos($template, 'id="bq-panel-lecturers"');
    $panel = substr($template, $panelStart);

    // (4) Tooltip-Span in der Zelle entfernt
    assertTrue(!str_contains($panel, 'role="tooltip"'), 'Z57: role="tooltip"-Span darf nicht mehr in der Übersicht stehen (echtes Overlay statt Tooltip)');
    assertTrue(!str_contains($panel, 'bq-lecturer-tooltip'), 'Z57: .bq-lecturer-tooltip-Markup muss entfernt sein');
    // Info-Button oeffnet Overlay
    assertTrue((bool)preg_match('/data-lecturer-info="<\?php[\s\S]*?data-open-overlay="lecturer-info-</', $panel)
        || (bool)preg_match('/data-open-overlay="lecturer-info-<\?php[\s\S]*?data-lecturer-info="</', $panel), 'Z57: Info-Button muss data-open-overlay="lecturer-info-<id>" tragen');
    // Info-Overlay: role=dialog, hidden, MIT Schliessen-Button, nach der Tabelle (kein hidden-Ancestor in der Zelle)
    assertTrue((bool)preg_match('/data-overlay="lecturer-info-<\?php[\s\S]*?role="dialog"[\s\S]*?hidden/', $panel), 'Z57: Info-Overlay (role=dialog, hidden) pro Zeile fehlt');
    $tableEnd = strpos($panel, '</table>');
    $infoOverlay = strpos($panel, 'data-overlay="lecturer-info-');
    assertTrue($tableEnd !== false && $infoOverlay !== false && $infoOverlay > $tableEnd, 'Z57: Info-Overlays müssen nach der Tabelle liegen (kein hidden-Ancestor in der Tabellenzelle)');
    assertTrue((bool)preg_match('#data-overlay="lecturer-info-<\?php[\s\S]*?data-close-overlay#', $panel), 'Z57: Info-Overlay braucht einen Schließen-Button (data-close-overlay)');
    assertTrue((bool)preg_match('#data-overlay="lecturer-info-<\?php[\s\S]*?\$lecturer\[\'phone\'\]#', $panel), 'Z57: Info-Overlay muss die Telefonnummer anzeigen (Z56)');
});

TestRunner::test('Z57 l10n: neue sichtbare Texte sind über Kataloge abgedeckt', static function (): void {
    $template = (string)file_get_contents(__DIR__ . '/../templates/index.php');
    $panelStart = strpos($template, 'id="bq-panel-lecturers"');
    $panel = substr($template, $panelStart);
    foreach (["'Neu PFK / Extern'", "'Art der Dozentin'", "'Interne PFK'", "'Externe Dozentin'", "'Bearbeiten'", "'Aktiv'", "'Inaktiv'"] as $key) {
        assertTrue(str_contains($panel, '$l->t(' . $key . ')'), "Z57: l10n-Key {$key} fehlt im Panel");
    }
    foreach (['de', 'de_DE', 'en', 'en_GB'] as $locale) {
        $json = (string)file_get_contents(__DIR__ . '/../l10n/' . $locale . '.json');
        foreach (['Neu PFK / Extern', 'Art der Dozentin', 'Externe Dozentin', 'Aktiv', 'Inaktiv'] as $text) {
            assertTrue(str_contains($json, $text), "Z57: l10n/{$locale}.json fehlt „{$text}“");
        }
    }
});
