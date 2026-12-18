<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

// Z52: (1) „Haupt-PFK festlegen" reagiert sichtbar — eigener Submit-Pfad ohne Reload,
// „Aktuell:"-Anzeige wird aktualisiert; (2) durchgängiges Naming „Verantwortliche PFK“
// statt „Haupt-PFK“ in allen sichtbaren Texten (Templates, JS, Fehlermeldungen, l10n).

/** Kommentare aus PHP/JS-Quellen entfernen (für Rohtext-Scan). */
$stripComments = static function (string $src): string {
    $src = (string)preg_replace('/\/\*[\s\S]*?\*\//', '', $src);
    $src = (string)preg_replace('/\/\/[^\n]*/', '', $src);
    return $src;
};

TestRunner::test('Z52.1: keine sichtbaren „Haupt-PFK“-Rohtexte mehr in Template und JS (nur noch Kommentare) — überall „Verantwortliche PFK“', static function () use ($stripComments): void {
    $root = dirname(__DIR__);
    $template = $stripComments((string)file_get_contents($root . '/templates/index.php'));
    assertTrue(!str_contains($template, 'Haupt-PFK'), 'Z52: Template enthaelt noch sichtbaren Rohtext „Haupt-PFK“');
    assertTrue(str_contains($template, 'Verantwortliche PFK'), 'Z52: Template nutzt „Verantwortliche PFK“');
    foreach (glob($root . '/js/*.js') ?: [] as $jsFile) {
        if (basename($jsFile) === 'l10n.js') continue;
        $src = $stripComments((string)file_get_contents($jsFile));
        assertTrue(!str_contains($src, 'Haupt-PFK'), 'Z52: ' . basename($jsFile) . ' enthaelt noch sichtbaren Rohtext „Haupt-PFK“');
    }
});

TestRunner::test('Z52.2: Button-Label „Verantwortliche PFK festlegen“ + Label „Verantwortliche PFK“ im Run-Editor-Template', static function (): void {
    $template = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
    assertTrue((bool)preg_match("/\\\$l->t\('Verantwortliche PFK festlegen'\)/", $template), 'Z52: Button-Label „Verantwortliche PFK festlegen“ fehlt');
    assertTrue((bool)preg_match("/\\\$l->t\('Verantwortliche PFK'\)/", $template), 'Z52: Label „Verantwortliche PFK“ fehlt');
    assertTrue(!str_contains($template, "\$l->t('Haupt-PFK"), 'Z52: alte t()-Keys „Haupt-PFK“ noch im Template');
});

TestRunner::test('Z52.3: serverseitige Fehlertexte (TeachingService) ohne „Haupt-PFK“', static function (): void {
    $service = (string)file_get_contents(dirname(__DIR__) . '/lib/Service/TeachingService.php');
    $code = preg_replace('/\/\*[\s\S]*?\*\//', '', $service);
    $code = preg_replace('/\/\/[^\n]*/', '', (string)$code);
    assertTrue(!str_contains((string)$code, 'Haupt-PFK'), 'Z52: TeachingService meldet noch „Haupt-PFK“ (DomainException-Texte sind sichtbar)');
    assertTrue(str_contains((string)$code, 'verantwortliche PFK'), 'Z52: TeachingService nutzt „verantwortliche PFK“');
});

TestRunner::test('Z52.4: l10n-Kataloge — neue Keys vorhanden, alte „Haupt-PFK“-Keys entfernt (de + en)', static function (): void {
    foreach (['de', 'en'] as $locale) {
        $catalog = json_decode((string)file_get_contents(dirname(__DIR__) . "/l10n/{$locale}.json"), true, 512, JSON_THROW_ON_ERROR)['translations'];
        foreach (['Verantwortliche PFK', 'Verantwortliche PFK festlegen', 'Verantwortliche PFK offen', 'Verantwortliche PFK gespeichert.'] as $key) {
            assertTrue(array_key_exists($key, $catalog), "Z52: l10n/{$locale}.json fehlt Key „{$key}“");
        }
        foreach (['Haupt-PFK', 'Haupt-PFK festlegen', 'Haupt-PFK offen', 'Die Haupt-PFK kann nur im BQ-Entwurf geändert werden.', 'Als Haupt-PFK ist nur eine aktive interne PFK zulässig.'] as $old) {
            assertTrue(!array_key_exists($old, $catalog), "Z52: l10n/{$locale}.json enthaelt noch alten Key „{$old}“");
        }
    }
});

TestRunner::test('Z52.5: JS — eigener Submit-Pfad für form[data-run-lead-form]: fetch mit requesttoken, „Aktuell:"-Update, KEIN location.reload im Branch', static function (): void {
    $script = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
    assertTrue((bool)preg_match("/form\.matches\('form\[data-run-lead-form\]'\)/", $script), 'Z52: Submit-Branch für data-run-lead-form fehlt');
    // Branch darf nicht reloaden und muss die Aktuell-Anzeige aktualisieren
    assertTrue((bool)preg_match("/data-run-lead-form[\s\S]{0,2500}?data-run-lead-current/", $script), 'Z52: Branch aktualisiert [data-run-lead-current]');
    assertTrue((bool)preg_match("/data-run-lead-form[\s\S]{0,2500}?requesttoken/", $script), 'Z52: Branch sendet requesttoken (CSRF)');
    // kein location.reload innerhalb des Branches (naechste 2500 Zeichen nach data-run-lead-form)
    $branch = '';
    if (preg_match("/form\.matches\('form\[data-run-lead-form\]'\)([\s\S]{0,3000})/", $script, $m)) {
        $branch = $m[1];
    }
    assertTrue($branch !== '' && !str_contains($branch, 'location.reload()'), 'Z52: Branch darf nicht per location.reload() neu laden (Overlay klappt sonst zu, wirkt „tot“)');
});
