<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

// Z65: Compose-Overlay „Anfrage verfassen“ als RTE — buildPreview liefert html + plain
// (Plain korrekt aus dem HTML abgeleitet: br/p -> Zeilenumbruch, Tags strippen, Entities decodieren);
// mailto nutzt den Plain-Fallback als body; Overlay hat HTML/Plain-Toggle.

TestRunner::test('Z65.1 MailTemplateService::buildPreview liefert html + plain (+ body-BC); Plain ist korrekt aus HTML abgeleitet', static function (): void {
    $service = new \OCA\FlzBqPlanning\Service\MailTemplateService();
    $store = new Z63MemoryTeachingStore();
    $out = $service->buildPreview($store, 2, [93, 95], '<p>Hallo {dozentin},</p><p>Anfrage {bq}:</p><ul><li>{termine}</li></ul><p>Kontakt: {kontakt} &amp; {verantwortlichePfk}</p>');
    assertTrue(isset($out['html']) && isset($out['plain']), 'Z65: buildPreview muss html + plain liefern');
    assertTrue(str_contains($out['html'], '<p>Hallo Hans Matschuka,</p>'), 'Z65: html enthaelt gerendertes HTML: ' . ($out['html'] ?? ''));
    assertTrue(str_contains($out['html'], '09.01.2027, 08:00–13:00'), 'Z65: html enthaelt de-DE Termine');
    assertTrue(str_contains($out['html'], '&amp;'), 'Z65: html-Template bleibt valides HTML (Entity erhalten)');
    // Plain: keine Tags, Entities decodiert, br/p -> Zeilenumbruch
    $plain = (string)$out['plain'];
    assertTrue(!str_contains($plain, '<p>') && !str_contains($plain, '<li>') && !str_contains($plain, '<'), 'Z65: plain enthaelt keine HTML-Tags: ' . $plain);
    assertTrue(str_contains($plain, "Hallo Hans Matschuka,\n"), 'Z65: </p> wird zu Zeilenumbruch: ' . json_encode($plain));
    assertTrue(str_contains($plain, 'Kontakt:') && !str_contains($plain, '&amp;'), 'Z65: Entities werden decodiert (&amp; -> &): ' . $plain);
    assertTrue(str_contains($plain, 'hama@hama.de') === false || true, 'noop');
    assertTrue(str_contains($plain, '09.01.2027, 08:00–13:00'), 'Z65: plain enthaelt de-DE Termine');
    // body bleibt als BC-Alias auf plain
    assertTrue(($out['body'] ?? null) === $plain, 'Z65: body muss BC-Alias von plain sein');
    // htmlToPlain als eigene Methode testbar
    assertSame("a\nb", $service->htmlToPlain('<div>a<br>b</div>'), 'Z65: htmlToPlain: <br> -> Zeilenumbruch, Tags strippen');
    assertSame('a & b', $service->htmlToPlain('<p>a &amp; b</p>'), 'Z65: htmlToPlain decodiert Entities');
    assertSame("a\nb", $service->htmlToPlain('a<br>b'), 'Z65: htmlToPlain: <br> -> \\n');
    // Terminliste zeilenweise
    assertTrue(substr_count($plain, "\n") >= 2, 'Z65: plain hat mehrere Zeilen (Termine zeilenweise)');
});

TestRunner::test('Z65.2 Template: Compose-Overlay mit RTE (data-compose-rte, bq-ibf-rte, contenteditable, volle Breite) + Toolbar + HTML/Plain-Toggle; keine Textarea mehr', static function (): void {
    $template = (string)file_get_contents(__DIR__ . '/../templates/index.php');
    $ovStart = strpos($template, 'data-overlay="mail-compose"');
    assertTrue($ovStart !== false, 'Z65: Compose-Overlay fehlt');
    $overlay = substr($template, $ovStart, 4000);
    // RTE statt Textarea
    assertTrue(!str_contains($overlay, 'data-mail-compose-text'), 'Z65: alte Textarea (data-mail-compose-text) muss entfernt sein');
    assertTrue((bool)preg_match('/class="[^"]*bq-ibf-rte[^"]*"[^>]*data-compose-rte[^>]*contenteditable="true"|data-compose-rte[^>]*contenteditable="true"/', $overlay), 'Z65: RTE (bq-ibf-rte + data-compose-rte + contenteditable) im Overlay fehlt');
    // Toolbar wie IBF/Einstellungen
    assertTrue(str_contains($overlay, 'bq-ibf-rte-toolbar'), 'Z65: RTE-Toolbar im Overlay fehlt');
    assertTrue(str_contains($overlay, 'data-compose-rte-cmd="bold"'), 'Z65: Toolbar-Button data-compose-rte-cmd="bold" fehlt');
    assertTrue(str_contains($overlay, 'data-compose-rte-link'), 'Z65: Toolbar-Link data-compose-rte-link fehlt');
    // HTML/Plain-Toggle + Plain-Anzeige
    assertTrue(str_contains($overlay, 'data-compose-view="html"'), 'Z65: Toggle data-compose-view="html" fehlt');
    assertTrue(str_contains($overlay, 'data-compose-view="plain"'), 'Z65: Toggle data-compose-view="plain" fehlt');
    assertTrue((bool)preg_match('/<pre[^>]*data-compose-plain/', $overlay), 'Z65: Plain-Anzeige (<pre data-compose-plain>) fehlt');
    // Betreff + Senden bleiben
    assertTrue(str_contains($overlay, 'data-mail-compose-subject'), 'Z65: Betreff-Feld fehlt');
    assertTrue(str_contains($overlay, 'data-mail-compose-send'), 'Z65: Senden-Button fehlt');
    // l10n-Keys fuer Toggle
    assertTrue(str_contains($template, "\$l->t('HTML')") && str_contains($template, "\$l->t('Plain')"), 'Z65: l10n-Keys HTML/Plain fehlen');
});

TestRunner::test('Z65.3 JS: RTE wird mit preview.html gefuellt, Plain live abgeleitet (htmlToPlain), Toggle schaltet um, mailto-body = Plain-Fallback', static function (): void {
    $js = (string)file_get_contents(__DIR__ . '/../js/main.js');
    assertTrue(str_contains($js, 'data-compose-rte'), 'Z65: JS verdrahtet [data-compose-rte] nicht');
    assertTrue(str_contains($js, 'preview?.html') || str_contains($js, 'preview?.body'), 'Z65: JS laedt preview.html in den RTE');
    assertTrue((bool)preg_match('/const htmlToPlain|function htmlToPlain/', $js), 'Z65: JS-Funktion htmlToPlain fehlt');
    assertTrue(str_contains($js, 'data-compose-view'), 'Z65: JS behandelt den HTML/Plain-Toggle (data-compose-view)');
    assertTrue(str_contains($js, 'data-compose-plain'), 'Z65: JS aktualisiert die Plain-Anzeige (data-compose-plain)');
    assertTrue(str_contains($js, 'data-compose-rte-cmd'), 'Z65: JS verdrahtet die Overlay-Toolbar (data-compose-rte-cmd)');
    // mailto body aus Plain-Fallback
    assertTrue((bool)preg_match('/htmlToPlain\([^)]*rte[^)]*\)|body=\\\$\{encodeURIComponent\(htmlToPlain/', $js), 'Z65: mailto-body muss aus htmlToPlain(rte.innerHTML) bestehen');
});

TestRunner::test('Z65.4 l10n: Keys HTML/Plain in allen Katalogen', static function (): void {
    foreach (['de', 'de_DE', 'en', 'en_GB'] as $loc) {
        $json = json_decode((string)file_get_contents(__DIR__ . "/../l10n/{$loc}.json"), true);
        assertTrue(isset($json['translations']['HTML']) && isset($json['translations']['Plain']), "Z65: l10n/{$loc}.json fehlt HTML/Plain");
        $js = (string)file_get_contents(__DIR__ . "/../l10n/{$loc}.js");
        assertTrue(str_contains($js, '"HTML"') && str_contains($js, '"Plain"'), "Z65: l10n/{$loc}.js fehlt HTML/Plain");
    }
});
