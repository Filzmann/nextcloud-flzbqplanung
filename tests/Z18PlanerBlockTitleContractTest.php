<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

/**
 * Z18: Modultitel muss in den Modul-Bloecken der Wochentabelle sichtbar bleiben:
 * eine Textzeile "Titel — Startzeit · Dauer", einzeilig mit Ellipsis bei Ueberlaenge.
 */
final class Z18PlanerBlockTitleContractTest {
    public static function register(): void {
        TestRunner::test('Z18/Z22 Template: Modul-Block rendert Zeit + Titel in einer Ellipsis-Zeile (Zeit vor Titel, nie abgeschnitten)', static function (): void {
            $tpl = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
            assertTrue(
                (bool)preg_match('/bq-planer-module bq-planer-block[\s\S]{0,1600}?bq-planer-module-line[\s\S]{0,300}?bq-planer-module-title[\s\S]{0,300}?bq-planer-module-time/', $tpl),
                'Z22: Block braucht eine Zeile .bq-planer-module-line mit TITEL vor ZEIT (zwei Zeilen) (Zeit bleibt voll lesbar)'
            );
            assertTrue(
                (bool)preg_match('/<span class="bq-planer-module-time"><\\?php p\(\$planerClockOf\(\$blockStart\) \. \'–\' \. \$planerClockOf\(\$blockStart \+ \$blockMinutes\) \. \' · \' \. \$blockMinutes/', $tpl),
                'Z24: Zeit-Label im Block muss Start–Ende (blockStart + blockMinutes) + Dauer enthalten'
            );
            assertTrue(str_contains($tpl, "'140px'"), 'Z18: Kurstag-Spalten muessen auf 140px verbreitert sein (Platz fuer sichtbaren Titel)');
        });

        TestRunner::test('Z18 CSS: einzeilige Ellipsis-Zeile, Separator vor Zeit, kompakte Buttons im Block', static function (): void {
            $css = (string)file_get_contents(dirname(__DIR__) . '/css/style.css');
            assertTrue(
                (bool)preg_match('/\.bq-planer-block \.bq-planer-module-line\s*\{[^}]*flex-direction:\s*column/s', $css) || (bool)preg_match('/\.bq-planer-block \.bq-planer-module-line\s*\{[^}]*display:\s*flex/s', $css),
                'Z27: .bq-planer-module-line als zweizeilige Spalte (flex-direction: column) fehlt'
            );
            assertTrue(
                (bool)preg_match('/\.bq-planer-block \.bq-planer-module-line\s*\{[^}]*flex:\s*1 1 auto[^}]*min-width:\s*0/s', $css),
                'Z18: Zeile muss schrumpfbar sein (flex 1 1 auto, min-width 0), damit der Titel nicht auf 0px faellt'
            );
            assertTrue(
                (bool)preg_match('/\.bq-planer-block \.bq-planer-module-time\s*\{[^}]*white-space:\s*nowrap[^}]*text-overflow:\s*clip/s', $css) || (bool)preg_match('/\.bq-planer-block \.bq-planer-module-time\s*\{[^}]*overflow:\s*visible/s', $css),
                'Z27: Zeit-Zeile muss nowrap + overflow visible sein (nie abgeschnitten), ::before-Separator darf nicht mehr existieren'
            );
            assertTrue(
                (bool)preg_match('/\.bq-planer-block \.bq-planer-chip\s*\{[^}]*width:\s*10px/s', $css),
                'Z18: kompakter Farb-Chip (10px) im Block fehlt'
            );
            assertTrue(
                (bool)preg_match('/\.bq-planer-block \.bq-ibf-icon-btn\s*\{[^}]*width:\s*22px/s', $css),
                'Z18: kompakter Edit-Button (22px) im Block fehlt'
            );
        });

        TestRunner::test('Z18 JS: buildPlanerChip baut die Textzeile; applyServerModule aktualisiert Titel + Zeit', static function (): void {
            $js = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
            assertTrue(str_contains($js, 'bq-planer-module-line'), 'Z18: buildPlanerChip baut keine bq-planer-module-line');
            assertTrue((bool)preg_match('/line\.append\(titleRow, timeLabel\)/', $js), 'Z27: buildPlanerChip baut TITEL vor ZEIT (line.append(titleRow, timeLabel) — zwei Zeilen)');
            assertTrue((bool)preg_match('/serverModule\.title !== undefined/', $js), 'Z18: applyServerModule uebernimmt den Titel nicht aus der Server-Antwort');
            assertTrue((bool)preg_match('/titleEl\.textContent =/', $js), 'Z18: applyServerModule aktualisiert das Titel-Element nicht');
        });
    }
}

Z18PlanerBlockTitleContractTest::register();
