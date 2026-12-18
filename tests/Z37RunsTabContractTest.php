<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    /**
     * Z37: Tab „Durchläufe" umstrukturiert — BQ-Liste zuerst mit Edit-Buttons,
     * Jahres-Tabelle mit Default = aktuelles Jahr + Jahresnavigation,
     * weitere Optionen (Anlegen/Details) in Overlays.
     */
    final class Z37RunsTabContractTest {
        public static function register(): void {
            TestRunner::test('Z37.1 BQ-Liste steht an erster Stelle des Runs-Panels und traegt Edit-Icon-Buttons', static function (): void {
                $template = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
                $posPanel = strpos($template, 'id="bq-panel-runs"');
                // Z39: eine integrierte Sektion „Jahresübersicht" (statt getrennter Abschnitte)
                $posRuns = strpos($template, 'id="bq-year-overview"');
                $posPlanning = strpos($template, 'data-year-proposal-form');
                assertTrue($posPanel !== false && $posRuns !== false && $posPlanning !== false);
                assertTrue($posRuns < $posPlanning, 'Jahresübersicht-Sektion enthaelt Run-Liste und Jahrestabelle');
                assertTrue(!str_contains($template, 'id="bq-runs-title"'), 'Z39: getrennter Abschnitt „BQ-Durchläufe“ entfernt');
                // Z40: keine Run-Karten mehr — Edit-Button (data-run-edit) wird JS-seitig in der Jahrestabelle gerendert
                assertTrue(!str_contains($template, 'data-run-edit="<?php'), 'Z40: kein data-run-edit mehr im Template (nur noch JS-Tabellenzeile)');
                $script = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
                assertTrue(str_contains($script, 'dataset.runEdit = String(run.id)'), 'Z40: main.js rendert data-run-edit in der Run-Zeile');
                assertTrue((bool)preg_match('/data-run-overlay="<\?php p\(\(string\)\$run\[\'id\'\]\); \?>"[\s\S]{0,120}?aria-label="<\?php[\s\S]{0,120}?Durchlauf bearbeiten/', $template), 'Run-Overlay pro Run mit aria-label „Durchlauf bearbeiten“ fehlt');
            });

            TestRunner::test('Z37.1 Run-Curriculum-Editor liegt in einem Overlay (role=dialog) pro Run, nicht als sichtbarer details-Block', static function (): void {
                $template = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
                assertTrue((bool)preg_match('/class="bq-overlay"[\s\S]{0,120}?data-run-overlay="<\?php[\s\S]{0,200}?role="dialog"/', $template), 'Run-Overlay mit role=dialog fehlt');
                assertTrue((bool)preg_match('/data-run-overlay="<\?php[\s\S]{0,200}?hidden/', $template), 'Run-Overlay ist initial hidden');
                assertTrue((bool)preg_match('/data-run-overlay[^>]*>.*?data-run-planer="/s', $template), 'Run-Planer (Z36.2) liegt im Overlay');
                assertTrue(!str_contains($template, '<details class="bq-module-editor"'), 'sichtbarer details-Block im Runs-Panel entfernt');
            });

            TestRunner::test('Z37.2 Jahresvorschau: Default-Jahr ist das aktuelle Jahr (serverseitig aus Datum), plus Vor/Zurueck-Navigation', static function (): void {
                $template = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
                assertTrue(str_contains($template, "date('Y')") && str_contains($template, "\$_['currentYear']"), 'Default-Jahr serverseitig aus Datum (currentYear/date(Y)), nicht hartkodiert');
                assertTrue(str_contains($template, 'data-year-prev'), 'Zurueck-Button (data-year-prev) fehlt');
                assertTrue(str_contains($template, 'data-year-next'), 'Vor-Button (data-year-next) fehlt');
            });

            TestRunner::test('Z37.3 Weitere Optionen in Overlays: Anlageformular + Notices hinter data-open-overlay-Buttons', static function (): void {
                $template = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
                assertTrue((bool)preg_match('/data-open-overlay="bq-create-overlay"/', $template), 'Button zum Oeffnen des Anlage-Overlays fehlt');
                assertTrue((bool)preg_match('/data-overlay="bq-create-overlay"[\s\S]{0,200}?role="dialog"/', $template), 'Anlage-Overlay (dialog) fehlt');
                assertTrue((bool)preg_match('/data-overlay="bq-create-overlay"[\s\S]{0,300}?hidden/', $template), 'Anlage-Overlay ist initial hidden');
                assertTrue((bool)preg_match('/data-overlay="bq-create-overlay"[\s\S]*?id="bq-run-create-form"/', $template), 'Anlageformular liegt im Overlay');
                assertTrue((bool)preg_match('/data-open-overlay="bq-info-overlay"/', $template), 'Info-Overlay-Button fehlt');
            });

            TestRunner::test('Z37.4 Bestehende Endpunkte unveraendert: proposal accept + place + year proposals vorhanden', static function (): void {
                $routes = (string)file_get_contents(dirname(__DIR__) . '/appinfo/routes.php');
                assertTrue((bool)preg_match('/proposal#accept/', $routes), 'accept-Route fehlt');
                assertTrue(str_contains($routes, 'run#placeModule'), 'place-Route fehlt');
                assertTrue(str_contains($routes, '/api/proposals/year'), 'Jahres-Route fehlt');
            });

            TestRunner::test('Z37.5 PageController: Jahr-Parameter wird validiert (Default aktuelles Jahr)', static function (): void {
                $controller = (string)file_get_contents(dirname(__DIR__) . '/lib/Controller/PageController.php');
                assertTrue(str_contains($controller, "date('Y')") || str_contains($controller, 'gmdate'), 'PageController liefert aktuelles Jahr als Default');
            });
        }
    }
}

namespace {
    \FlzBqPlanning\Tests\Z37RunsTabContractTest::register();
}
