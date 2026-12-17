<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

/**
 * Z21 Regression: vertikales Verschieben (Tastatur/Drop), Spalten-Mapping
 * (workdayCount buchbare Tage ab startWeekday, Sonntage als Marker) und
 * Klick-Select der Modul-Bloecke.
 */
final class Z21PlanerRegressionContractTest {
    public static function register(): void {
        TestRunner::test('Z21 Template: Kurstag-Folge ab startWeekday, workdayCount buchbare Tage, Sonntage als Marker ohne day_index', static function (): void {
            $tpl = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
            assertTrue((bool)preg_match('/\$planerStartWeekday = max\(1, min\(6,/', $tpl), 'Z21: startWeekday-Clamp 1..6 fehlt (Sonntag kein Start)');
            assertTrue((bool)preg_match('/\$planerWorkdayCount = max\(1, min\(30,/', $tpl), 'Z21: workdayCount-Clamp fehlt');
            assertTrue(
                (bool)preg_match('/while \(\$planerIdx < \$planerWorkdayCount\)[\s\S]{0,300}?if \(\$planerWd === 7\)[\s\S]{0,150}?dayIndex\' => null[\s\S]{0,250}?\$planerIdx\+\+/s', $tpl),
                'Z21: Sonntage duerfen nicht als Kurstag zaehlen (Marker dayIndex null, workdayCount buchbare Tage)'
            );
            assertTrue(str_contains($tpl, "'44px' : '140px'"), 'Z21: Sonntag-Marker 44px / Kurstag 140px erwartet');
        });

        TestRunner::test('Z21 JS: vertikales Verschieben per Pfeiltasten UND per Drop (clientY -> 15er-Raster) bleibt verdrahtet', static function (): void {
            $js = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
            assertTrue((bool)preg_match("/event\\.key === 'ArrowUp' \|\| event\\.key === 'ArrowDown'/", $js), 'Z21: Pfeiltasten ↑/↓ fehlen');
            assertTrue(str_contains($js, 'snapQuarter(current + delta)'), 'Z21: 15-Minuten-Raster per Tastatur fehlt');
            assertTrue((bool)preg_match('/dayIndex !== \'\' && typeof event\.clientY === \'number\'[\s\S]{0,800}?snapQuarter\(raw\)/', $js), 'Z21: vertikaler Drop (clientY -> startsAt) fehlt');
            assertTrue((bool)preg_match('/const blockTop = event\.clientY - planerDragOffsetY[\s\S]{0,200}?\(blockTop - rect\.top\)/', $js), 'Z25: Drop muss die Block-OBERKANTE (blockTop = clientY - dragOffset) nutzen, nicht den Mauszeiger');
            assertTrue(str_contains($js, "closest?.('[data-planer-module]')"), 'Z21: Chip-Findung per closest (auch von inneren Elementen) fehlt');
        });

        TestRunner::test('Z21 JS/CSS: Klick-Select der Modul-Bloecke (exklusiver Ring)', static function (): void {
            $js = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
            assertTrue(str_contains($js, 'bq-planer-module-selected'), 'Z21: selected-Klasse fehlt in main.js');
            assertTrue((bool)preg_match("/closest\\?\\.\\('button'\\)/", $js), 'Z21: Klicks auf Buttons duerfen Select nicht aendern (closest button)');
            $css = (string)file_get_contents(dirname(__DIR__) . '/css/style.css');
            assertTrue((bool)preg_match('/\.bq-planer-module-selected\s*\{[^}]*outline:\s*\d+px solid/s', $css), 'Z21: sichtbarer Selected-Ring fehlt (CSS)');
        });
    }
}

Z21PlanerRegressionContractTest::register();
