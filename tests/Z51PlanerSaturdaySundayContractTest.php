<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

// Z51: (1) Dünne Sonntags-Marker auch im Run-Editor (wie im Vorlagen-Planer),
// (2) Samstags-Spalten in BEIDEN Planern farblich abgesetzt (Klasse bq-planer-day-saturday
// + data-day="sat"), Sonntag bleibt dünn/grau.

/** Template in die beiden Planer-Bereiche aufteilen (Run-Editor vs. Vorlagen-Tab). */
$planerSections = static function (): array {
    $template = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
    $runStart = strpos($template, 'data-run-editor=');
    $vorlagenStart = strpos($template, 'bq-planer-card');
    assertTrue($runStart !== false && $vorlagenStart !== false && $runStart < $vorlagenStart, 'Z51: Planer-Bereiche im Template nicht gefunden');
    return [
        'run' => substr($template, $runStart, $vorlagenStart - $runStart),
        'vorlagen' => substr($template, $vorlagenStart),
        'full' => $template,
    ];
};

TestRunner::test('Z51.1: Run-Editor rendert dünne Sonntags-Marker zwischen den Kurstagen (day_index null, 44px, disabled)', static function () use ($planerSections): void {
    $sections = $planerSections();
    $run = $sections['run'];
    // Sonntag wird als Marker in die Spaltenfolge aufgenommen (dayIndex null)
    assertTrue((bool)preg_match("/\\\$runColumns\[\] = \['weekday' => 7, 'dayIndex' => null,/", $run), 'Z51: Run-Editor nimmt Sonntag als Marker (dayIndex null) auf');
    // Grid: Sonntag-Spalte schmal (44px), Kurstage 140px
    assertTrue((bool)preg_match("/\\\$runGridColumns[\s\S]{0,200}?44px[\s\S]{0,100}?140px/", $run), 'Z51: Run-Grid hat 44px-Sonntagsspalten und 140px-Kurstage');
    // Header + Body tragen die Sonntags-Klasse im Run-Planer
    assertTrue((bool)preg_match('/bq-planer-day-sunday/', $run), 'Z51: Run-Editor rendert bq-planer-day-sunday (Header/Tag)');
    // Sonntags-Canvas ist deaktiviert und traegt keinen day_index
    assertTrue((bool)preg_match('/data-planer-disabled/', $run), 'Z51: Run-Editor-Sonntags-Canvas ist data-planer-disabled');
});

TestRunner::test('Z51.2: Vorlagen-Planer hat Samstags-Markierung (bq-planer-day-saturday + data-day="sat")', static function () use ($planerSections): void {
    $vorlagen = $planerSections()['vorlagen'];
    assertTrue(str_contains($vorlagen, 'bq-planer-day-saturday'), 'Z51: Vorlagen-Planer traegt Klasse bq-planer-day-saturday');
    assertTrue((bool)preg_match('/data-day="sat"/', $vorlagen), 'Z51: Vorlagen-Planer traegt data-day="sat" an Samstagsspalten');
});

TestRunner::test('Z51.3: Run-Editor hat ebenfalls Samstags-Markierung (bq-planer-day-saturday + data-day="sat")', static function () use ($planerSections): void {
    $run = $planerSections()['run'];
    assertTrue(str_contains($run, 'bq-planer-day-saturday'), 'Z51: Run-Editor traegt Klasse bq-planer-day-saturday');
    assertTrue((bool)preg_match('/data-day="sat"/', $run), 'Z51: Run-Editor traegt data-day="sat" an Samstagsspalten');
});

TestRunner::test('Z51.4: CSS — Samstags-Regel vorhanden und dezent, Sonntags-Regel bleibt dünn/grau', static function (): void {
    $css = (string)file_get_contents(dirname(__DIR__) . '/css/style.css');
    assertTrue((bool)preg_match('/\.bq-planer-day-saturday\b/', $css), 'Z51: CSS-Regel .bq-planer-day-saturday fehlt');
    assertTrue((bool)preg_match('/\.bq-planer-day-sunday\b/', $css), 'Z51: Sonntags-Regel .bq-planer-day-sunday fehlt (Regression)');
    // Samstag-Tönung soll sich von der Sonntags-Optik unterscheiden
    assertTrue((bool)preg_match('/\.bq-planer-day-saturday[\s\S]{0,400}?background/', $css), 'Z51: Samstags-Regel setzt Hintergrundfarbe');
});

TestRunner::test('Z51.5: JS — Sonntags-Marker bleiben in beiden Scopes nicht belegbar (zoneOf/isDroppable unveraendert)', static function (): void {
    $script = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
    assertTrue(str_contains($script, "zone.dataset.planerDisabled !== '1'"), 'Z51: zoneOf ignoriert deaktivierte Sonntags-Zonen weiterhin');
    assertTrue(str_contains($script, "isDroppableZone = (zone) => !!zone && zone.dataset.planerDisabled !== '1'"), 'Z51: isDroppableZone schliesst Sonntags-Marker aus');
});
