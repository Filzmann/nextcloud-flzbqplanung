<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

/**
 * Z22: Vertikale Position der Modul-Bloecke im Vorlagen-Planer muss die Startzeit abbilden
 * (top = max(zeitbasierter Offset, bisheriges Block-Ende) — nie ueberlappend, aber spaetere
 * Starts sichtbar tiefer). Ausserdem: Startzeit im Block immer voll lesbar (ZEIT vor Titel,
 * Zeit nie per Ellipsis abgeschnitten) und workday_count-Default 10.
 */
final class Z22PlanerTimePositionContractTest {
    public static function register(): void {
        TestRunner::test('Z22 Service: workday_count-Default muss 10 sein', static function (): void {
            $svc = (string)file_get_contents(dirname(__DIR__) . '/lib/Service/PlanningSettingsService.php');
            assertTrue(
                (bool)preg_match("/getValueInt\(Application::APP_ID, 'workday_count', 10\)/", $svc),
                'Z22: PlanningSettingsService muss workday_count mit Default 10 lesen'
            );
        });

        TestRunner::test('Z22 Template: workdayCount-Default 10 (Planer + Settings-Feld)', static function (): void {
            $tpl = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
            assertTrue(
                substr_count($tpl, "\$settings['workdayCount'] ?? 10") >= 2,
                'Z22: Template braucht workdayCount-Default 10 an Planer UND Settings-Feld'
            );
        });

        TestRunner::test('Z22 Template: Block rendert ZEIT vor TITEL; Block-Buttons draggable="false"', static function (): void {
            $tpl = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
            assertTrue(
                (bool)preg_match('/bq-planer-module bq-planer-block[\s\S]{0,1600}?bq-planer-module-line[\s\S]{0,300}?bq-planer-module-title[\s\S]{0,300}?bq-planer-module-time/', $tpl),
                'Z27: Block-Zeile muss TITEL vor ZEIT rendern (zwei Zeilen, Zeit nie abgeschnitten)'
            );
            assertTrue((bool)preg_match('/data-planer-earlier[^>]*draggable="false"/', $tpl), 'Z22: Chevron oben braucht draggable="false"');
            assertTrue((bool)preg_match('/data-planer-later[^>]*draggable="false"/', $tpl), 'Z22: Chevron unten braucht draggable="false"');
            assertTrue((bool)preg_match('/data-planer-edit[^>]*draggable="false"/', $tpl), 'Z22: Edit-Button braucht draggable="false"');
        });

        TestRunner::test('Z22 CSS: Canvas als Anker (relative), Block absolute; Separator vor dem Titel', static function (): void {
            $css = (string)file_get_contents(dirname(__DIR__) . '/css/style.css');
            assertTrue(
                (bool)preg_match('/\.bq-planer-day-canvas\s*\{[^}]*position:\s*relative/s', $css),
                'Z22: .bq-planer-day-canvas braucht position: relative als Anker fuer die Bloecke'
            );
            assertTrue(
                (bool)preg_match('/\.bq-planer-module\.bq-planer-block\s*\{[^}]*position:\s*absolute[^}]*left:\s*2px[^}]*right:\s*2px/s', $css),
                'Z22: .bq-planer-module.bq-planer-block braucht position: absolute; left/right: 2px (top = Startzeit)'
            );
            assertTrue(
                (bool)preg_match('/\.bq-planer-block \.bq-planer-module-time\s*\{[^}]*white-space:\s*nowrap/s', $css),
                'Z27: Zeit-Zeile muss nowrap sein (nie per Ellipsis abgeschnitten); ::before-Separator darf nicht mehr existieren'
            );
            assertTrue(
                !preg_match('/\.bq-planer-block \.bq-planer-module-time::before/', $css),
                'Z22: time::before-Separator darf nicht mehr existieren'
            );
        });

        TestRunner::test('Z22 JS: layoutZone mit top = max(timeOffset, cursor); Zeit vor Titel; Buttons draggable=false; workdayCount-Default 10', static function (): void {
            $js = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
            assertTrue((bool)preg_match('/Math\.max\(timeOffset, cursor\)/', $js), 'Z22: Layout-Formel top = max(zeitbasierter Offset, bisheriges Block-Ende) fehlt');
            assertTrue((bool)preg_match('/for \(const zone of planerZones\) layoutZone\(zone\)/', $js), 'Z22: initiales layoutZone ueber alle Zonen fehlt (sonst top:auto=0 fuer serverseitig gerenderte Bloecke)');
            assertTrue((bool)preg_match('/chip\.style\.top = top \+ \'px\'/', $js), 'Z22: layoutZone muss chip.style.top = top + \'px\' setzen');
            assertTrue((bool)preg_match('/line\.append\(titleRow, timeLabel\)/', $js), 'Z27: buildPlanerChip muss line.append(titleRow, timeLabel) bauen (Titel Zeile 1, Zeit Zeile 2)');
            assertTrue((bool)preg_match("/setAttribute\('draggable', 'false'\)/", $js), 'Z22: Block-Buttons muessen draggable="false" bekommen');
            assertTrue((bool)preg_match('/dataset\.workdayCount \?\? 10/', $js), 'Z22: JS-Default workdayCount muss 10 sein');
        });
    }
}

Z22PlanerTimePositionContractTest::register();
