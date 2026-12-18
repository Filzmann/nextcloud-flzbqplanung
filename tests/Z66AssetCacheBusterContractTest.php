<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

// Z66: Regression nach Z65 — main.js/style.css wurden ohne Cache-Buster ausgeliefert
// (custom_apps-Assets ohne ?v=), gecachte alte JS lief gegen das neue RTE-Template ->
// Compose-Overlay blieb leer. Fix: Template rendert main.js + style.css mit versionierter
// URL (?v=<filemtime>), damit jede Aenderung an den Assets den Browser-Cache bricht.

TestRunner::test('Z66.1 Template: main.js wird mit Cache-Buster (?v=) geladen, nicht nacktes script()', static function (): void {
    $template = (string)file_get_contents(__DIR__ . '/../templates/index.php');
    // nacktes script(Application::APP_ID, 'main') ohne Version darf nicht mehr vorkommen
    assertTrue(!str_contains($template, "script(Application::APP_ID, 'main')"), 'Z66: script(Application::APP_ID, \'main\') ohne Cache-Buster ist die Regression — versioniertes Script-Tag noetig');
    // versioniertes Script-Tag: linkTo(APP_ID, 'js/main.js') . '?v=' . filemtime
    assertTrue((bool)preg_match("#<script[\\s\\S]{0,300}?link_to\\(Application::APP_ID, 'js/main\\.js'\\)\\s*\\.\\s*'\\?v='#", $template), 'Z66: <script src="...js/main.js?v=<filemtime>"> fehlt im Template');
});

TestRunner::test('Z66.2 Template: style.css wird mit Cache-Buster (?v=) geladen', static function (): void {
    $template = (string)file_get_contents(__DIR__ . '/../templates/index.php');
    assertTrue(!str_contains($template, "style(Application::APP_ID, 'style')"), 'Z66: style(Application::APP_ID, \'style\') ohne Cache-Buster muss durch versioniertes link-Tag ersetzt werden');
    assertTrue((bool)preg_match("#<link[\\s\\S]{0,300}?link_to\\(Application::APP_ID, 'css/style\\.css'\\)\\s*\\.\\s*'\\?v='#", $template), 'Z66: <link rel="stylesheet" href="...css/style.css?v=<filemtime>"> fehlt im Template');
});

TestRunner::test('Z66.3 JS: Overlay-Open befuellt RTE mit preview.html als HTML (innerHTML, nicht escaped) und spiegelt Plain', static function (): void {
    $js = (string)file_get_contents(__DIR__ . '/../js/main.js');
    // Open-Handler setzt innerHTML aus preview.html (nicht textContent, nicht escaped)
    assertTrue((bool)preg_match('/rteEl\.innerHTML\s*=\s*String\(preview\?\.html/', $js), 'Z66: Open-Handler muss rteEl.innerHTML = preview.html setzen');
    // danach Plain spiegeln
    assertTrue((bool)preg_match('/plainEl\.textContent\s*=\s*String\(preview\?\.plain/', $js), 'Z66: Open-Handler muss plainEl.textContent = preview.plain setzen');
    // Reihenfolge: innerHTML vor openOverlayEl
    $posFill = strpos($js, 'rteEl.innerHTML = String(preview?.html');
    $posOpen = strpos($js, 'openOverlayEl(overlay)');
    assertTrue($posFill !== false && $posOpen !== false && $posFill < $posOpen, 'Z66: RTE muss VOR openOverlayEl befuellt werden');
    // kein Pfad darf den RTE danach leeren (kein rteEl.innerHTML = '' / textContent = '' nach dem Befuellen)
    $after = substr($js, $posFill);
    assertTrue(!str_contains($after, "rteEl.innerHTML = ''") && !str_contains($after, "rteEl.textContent = ''"), 'Z66: kein Code darf den RTE nach dem Befuellen leeren');
});
