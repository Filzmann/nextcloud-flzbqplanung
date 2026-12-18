<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

/**
 * Z27: Modul-Block zeigt TITEL und ZEIT als zwei Zeilen — beide immer lesbar
 * (Titel einzeilig mit Ellipsis, Zeit nowrap und nie abgeschnitten).
 */
final class Z27PlanerTwoLineBlockContractTest {
    public static function register(): void {
        TestRunner::test('Z27 Template: Titel-Span und Zeit-Span getrennt, TITEL vor ZEIT in der module-line', static function (): void {
            $tpl = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
            assertTrue(
                (bool)preg_match('/<span class="bq-planer-module-line"><span class="bq-planer-module-titlerow"><span class="bq-planer-module-title">[\s\S]{0,600}?<span class="bq-planer-module-time">/', $tpl),
                'Z27: Template muss TITEL-Span vor ZEIT-Span in .bq-planer-module-line rendern'
            );
            assertTrue(
                (bool)preg_match('/<span class="bq-planer-module-time"><\\?php p\(\$planerClockOf\(\$blockStart\) \. \'–\' \. \$planerClockOf\(\$blockStart \+ \$blockMinutes\) \. \' · \' \. \$blockMinutes/', $tpl),
                'Z27: Zeit-Span muss vollstaendiges Start–Ende + Dauer rendern'
            );
        });

        TestRunner::test('Z27 CSS: module-line als Spalte, Titel ellipsis, Zeit nowrap/clip, Block min-height 52px', static function (): void {
            $css = (string)file_get_contents(dirname(__DIR__) . '/css/style.css');
            assertTrue(
                (bool)preg_match('/\.bq-planer-block \.bq-planer-module-line\s*\{[^}]*flex-direction:\s*column/s', $css),
                'Z27: .bq-planer-module-line braucht flex-direction: column (zwei Zeilen)'
            );
            assertTrue(
                (bool)preg_match('/\.bq-planer-block \.bq-planer-module-title\s*\{[^}]*text-overflow:\s*ellipsis/s', $css),
                'Z27: Titel-Zeile braucht text-overflow: ellipsis'
            );
            assertTrue(
                (bool)preg_match('/\.bq-planer-block \.bq-planer-module-time\s*\{[^}]*white-space:\s*nowrap[^}]*text-overflow:\s*clip/s', $css),
                'Z27: Zeit-Zeile braucht white-space: nowrap + text-overflow: clip (nie abgeschnitten)'
            );
            assertTrue(
                (bool)preg_match('/\.bq-planer-module\.bq-planer-block\s*\{[^}]*min-height:\s*52px/s', $css),
                'Z27: Block braucht min-height: 52px (zwei Zeilen passen)'
            );
            assertTrue(
                !preg_match('/\.bq-planer-block \.bq-planer-module-title::before/', $css),
                'Z27: ::before-Separator darf nicht mehr existieren (getrennte Zeilen)'
            );
        });

        TestRunner::test('Z27 JS: buildPlanerChip baut Titel vor Zeit; minBlockHeight 52; Ghost-Zeit vollstaendig', static function (): void {
            $js = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
            assertTrue((bool)preg_match('/line\.append\(titleRow, timeLabel\)/', $js), 'Z27: buildPlanerChip muss line.append(titleRow, timeLabel) bauen');
            assertTrue((bool)preg_match('/minBlockHeight = 52/', $js), 'Z27: minBlockHeight muss 52 sein');
            assertTrue((bool)preg_match('/ghost\.textContent = timeLabelText\(snapped/', $js), 'Z27: Ghost muss die vollstaendige Vorsichts-Zeit zeigen');
        });
    }
}

Z27PlanerTwoLineBlockContractTest::register();
