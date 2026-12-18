<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

/**
 * Z19: Preset-Farb-Swatches (NC-Office-Stil) fuer Modul-Farbe (Vorlagen-Planer)
 * und IBF-Kurs-Farbe — gemeinsames Widget js/color-swatches.js in der App.
 */
final class Z19ColorSwatchesContractTest {
    public static function register(): void {
        TestRunner::test('Z19 Widget: js/color-swatches.js mit PRESETS, attach/sync, aria-pressed, input+change-Events', static function (): void {
            $file = dirname(__DIR__) . '/js/color-swatches.js';
            assertTrue(is_file($file), 'Z19: js/color-swatches.js fehlt');
            $js = (string)file_get_contents($file);
            assertTrue((bool)preg_match('/PRESETS\s*=\s*\[/', $js), 'Z19: PRESETS-Palette fehlt');
            assertTrue(substr_count($js, "hex:") >= 6, 'Z19: mindestens 6 Preset-Farben erwartet');
            assertTrue(str_contains($js, 'ColorSwatches'), 'Z19: OCA.FlzBqPlanning.ColorSwatches Export fehlt');
            assertTrue((bool)preg_match('/function attach|const attach|attach\s*=/', $js), 'Z19: attach() fehlt');
            assertTrue((bool)preg_match('/function sync|const sync|sync\s*=/', $js), 'Z19: sync() fehlt');
            assertTrue(str_contains($js, "'Farbe {name} ({hex})'"), 'Z19: aria-label-Key fehlt');
            assertTrue(str_contains($js, 'aria-pressed'), 'Z19: aria-pressed fehlt');
            assertTrue(str_contains($js, "dispatchEvent(new Event('input'"), 'Z19: input-Event nach Swatch-Klick fehlt');
            assertTrue(str_contains($js, "dispatchEvent(new Event('change'"), 'Z19: change-Event nach Swatch-Klick fehlt');
        });

        TestRunner::test('Z19 Template: color-swatches.js vor main/ibf geladen; Farbe-Inputs erhalten', static function (): void {
            $tpl = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
            $posSw = strpos($tpl, "'color-swatches'");
            assertTrue($posSw !== false, 'Z19: script(color-swatches) fehlt');
            $posMain = strpos($tpl, "'js/main.js'") !== false ? strpos($tpl, "'js/main.js'") : strpos($tpl, "'main'"); // Z66: main.js wird versioniert via linkTo geladen
            assertTrue($posSw < $posMain && $posSw < strpos($tpl, "'ibf'"), 'Z19: color-swatches muss vor main/ibf geladen werden');
            assertTrue((bool)preg_match('/id="bq-planer-new-color"[^>]*name="color"/', $tpl), 'Z19: Planer-Farb-Input fehlt');
            assertTrue((bool)preg_match('/id="bq-ibf-fb-farbe"[^>]*name="farbe"/', $tpl), 'Z19: IBF-Farb-Input fehlt');
        });

        TestRunner::test('Z19 Wiring: main.js und ibf.js attachen das Widget; CSS mit Swatch/Selected/Fokus', static function (): void {
            $main = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
            $ibf = (string)file_get_contents(dirname(__DIR__) . '/js/ibf.js');
            assertTrue((bool)preg_match('/ColorSwatches[\s\S]{0,20}?attach/', $main), 'Z19: main.js attacht ColorSwatches nicht');
            assertTrue((bool)preg_match('/ColorSwatches[\s\S]{0,20}?attach/', $ibf), 'Z19: ibf.js attacht ColorSwatches nicht');
            $css = (string)file_get_contents(dirname(__DIR__) . '/css/style.css');
            assertTrue((bool)preg_match('/\.bq-color-swatches\s*\{[^}]*display:\s*inline-flex/s', $css), 'Z19: .bq-color-swatches fehlt (CSS)');
            assertTrue((bool)preg_match('/\.bq-color-swatch-selected\s*\{[^}]*outline:\s*\d+px solid/s', $css), 'Z19: selected-Ring fehlt (CSS)');
            assertTrue((bool)preg_match('/\.bq-color-swatch:focus-visible\s*\{[^}]*outline/s', $css), 'Z19: :focus-visible fehlt (CSS)');
        });

        TestRunner::test('Z19 l10n: neue Swatch-Keys in allen 8 Katalogen', static function (): void {
            $keys = ['Blau', 'Grün', 'Gelb', 'Orange', 'Rot', 'Lila', 'Braun', 'Grau', 'Farbauswahl', 'Farbe {name} ({hex})'];
            foreach (['de', 'de_DE', 'en', 'en_GB'] as $locale) {
                foreach (['json', 'js'] as $ext) {
                    $file = dirname(__DIR__) . "/l10n/{$locale}.{$ext}";
                    assertTrue(is_file($file), "Z19: l10n/{$locale}.{$ext} fehlt");
                    $content = (string)file_get_contents($file);
                    foreach ($keys as $key) {
                        assertTrue(str_contains($content, '"' . $key . '"'), "Z19: Key \"{$key}\" fehlt in l10n/{$locale}.{$ext}");
                    }
                }
            }
        });
    }
}

Z19ColorSwatchesContractTest::register();
