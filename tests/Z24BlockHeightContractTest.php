<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

/**
 * Z24: Modul-Blöcke im Vorlagen-Planer bekommen eine Höhe proportional zur Dauer
 * (Ende = Startzeit + Minuten, auf die Pixel-Skala der Spalte umgerechnet, mit
 * Mindesthöhe und Clamp am Tagesende). Im Block ist Start- UND Endzeit sichtbar
 * ("08:30–11:30 · 300 Min."), die Zeit wird nicht abgeschnitten (steht vor dem Titel).
 */
final class Z24BlockHeightContractTest {
    public static function register(): void {
        TestRunner::test('Z24 Template: Block-Label rendert Start–Ende (blockStart + blockMinutes) + Dauer', static function (): void {
            $tpl = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
            assertTrue(
                (bool)preg_match('/bq-planer-module-time"><\?php p\(\$planerClockOf\(\$blockStart\) \. \'–\' \. \$planerClockOf\(\$blockStart \+ \$blockMinutes\)/', $tpl),
                'Z24: Zeit-Label im Block muss "Start–Ende · Min." rendern (Ende = blockStart + blockMinutes)'
            );
        });

        TestRunner::test('Z24 CSS: Block-Mindesthöhe 40px als Bedienbarkeits-Floor', static function (): void {
            $css = (string)file_get_contents(dirname(__DIR__) . '/css/style.css');
            assertTrue(
                (bool)preg_match('/\.bq-planer-module\.bq-planer-block\s*\{[^}]*min-height:\s*52px/s', $css),
                'Z24: .bq-planer-module.bq-planer-block braucht min-height: 52px (zwei Zeilen)'
            );
        });

        TestRunner::test('Z24 JS: Höhe = Dauer * pxPerMin (min 40), Clamp am Tagesende, cursor = top + height + gap, Endzeit im Label', static function (): void {
            $js = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
            assertTrue((bool)preg_match('/chip\.style\.height = height \+ \'px\'/', $js), 'Z24: layoutZone muss chip.style.height setzen');
            assertTrue((bool)preg_match('/Math\.max\(minBlockHeight, Number\(chip\.dataset\?\.minutes \|\| 0\) \* planerPxPerMin\)/', $js), 'Z24: Höhe = max(minBlockHeight, minuten * pxPerMin) fehlt');
            assertTrue((bool)preg_match('/zoneHeight - top/', $js), 'Z24: Clamp am Tagesende fehlt');
            assertTrue((bool)preg_match('/cursor = top \+ height \+ 2/', $js), 'Z24: cursor = top + height + gap fehlt');
            assertTrue((bool)preg_match('/clockOfMinutes\(start \+ minutes\)/', $js), 'Z24: Endzeit = Start + Minuten fehlt in setChipTimeLabel');
        });
    }
}

Z24BlockHeightContractTest::register();
