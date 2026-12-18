<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    /**
     * Z39: Tab „Durchläufe" — integrierte Jahresübersicht. Die Jahrestabelle lädt
     * automatisch das aktuelle Jahr (Auto-Load im JS, Default serverseitig aus
     * Datum) und ist nie leer, solange Daten vorhanden sind. BQ-Durchläufe und
     * Jahresvorschau verschmelzen zu einer Sektion „Jahresübersicht“.
     */
    final class Z39YearOverviewContractTest {
        public static function register(): void {
            TestRunner::test('Z39.1 Template: eine integrierte Sektion „Jahresübersicht“ mit Run-Liste + Jahrestabelle, keine getrennten Abschnitte', static function (): void {
                $template = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
                $posPanel = strpos($template, 'id="bq-panel-runs"');
                $posOverview = strpos($template, 'id="bq-year-overview"');
                $posOverlays = strpos($template, 'class="bq-run-overlays"');
                $posYearForm = strpos($template, 'data-year-proposal-form');
                $posRows = strpos($template, 'id="bq-year-proposal-rows"');
                assertTrue($posPanel !== false && $posOverview !== false, 'Jahresübersicht-Sektion fehlt');
                assertTrue($posOverview > $posPanel, 'Jahresübersicht liegt im Runs-Panel');
                assertTrue($posOverlays > $posOverview && $posYearForm > $posOverlays && $posRows > $posYearForm, 'Run-Overlays und Jahrestabelle liegen innerhalb der einen Sektion (in dieser Reihenfolge)');
                assertTrue(!str_contains($template, '<article class="bq-run">'), 'Z40: Run-Karten (article.bq-run) entfernt — Jahrestabelle ist einzige Darstellung');
                assertTrue(!str_contains($template, 'id="bq-runs-title"'), 'getrennter Abschnitt „BQ-Durchläufe“ entfernt');
                assertTrue(!str_contains($template, 'bq-planning-title'), 'getrennter Abschnitt „Planung“ entfernt');
                assertTrue(!str_contains($template, 'bq-year-proposal-title'), 'getrennte „Jahresvorschau“-Überschrift entfernt');
                // Run-Overlays (Z37/Z38) bleiben erhalten, Edit nur noch in Tabellenzeile/Listen-Button
                assertTrue((bool)preg_match('/data-run-overlay="<\?php[\s\S]{0,200}?hidden/', $template), 'Run-Overlays bleiben hidden im Panel erhalten');
                // Overlay-Öffner (Z37) bleiben
                assertTrue(str_contains($template, 'data-open-overlay="bq-create-overlay"'), '„Neuen Durchlauf anlegen“ bleibt Overlay-Öffner');
                assertTrue(str_contains($template, 'data-open-overlay="bq-info-overlay"'), '„Weitere Informationen“ bleibt Overlay-Öffner');
            });

            TestRunner::test('Z39.2 Jahresformular traegt id="bq-year-proposal-form" (Auto-Load-Anker) und Default-Jahr aus Datum', static function (): void {
                $template = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
                assertTrue((bool)preg_match('/<form[^>]*id="bq-year-proposal-form"[^>]*data-year-proposal-form/', $template), 'Jahresformular mit id + data-year-proposal-form fehlt');
                assertTrue(str_contains($template, "\$_['currentYear'] ?? date('Y')"), 'Default-Jahr serverseitig aus Datum, nicht hartkodiert');
                assertTrue(str_contains($template, 'Noch keine Jahresvorschau erstellt.'), 'initialer Platzhalter-Status vorhanden (wird durch Auto-Load ersetzt)');
                assertTrue(str_contains($template, 'Jahr vollständig prüfen'), 'manuelle Vollprüfung bleibt als Button erhalten');
            });

            TestRunner::test('Z39.3 main.js lädt die Jahrestabelle automatisch (Auto-Load via requestSubmit), ohne manuelles Prüfen', static function (): void {
                $script = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
                assertTrue(str_contains($script, "getElementById('bq-year-proposal-form')"), 'Auto-Load liest das Jahresformular per id');
                assertTrue((bool)preg_match('/yearForm\\.requestSubmit\\?\\.\\(\\)/', $script), 'Auto-Load feuert requestSubmit auf dem Jahresformular');
                // Auto-Load nur, solange die Tabelle noch leer ist
                assertTrue((bool)preg_match('/yearProposalRows\\.children\\.length === 0/', $script), 'Auto-Load nur bei leerer Tabelle (kein Überschreiben)');
            });

            TestRunner::test('Z39.4 Jahres-Endpunkt liefert Monate + Runs sofort (ohne manuelles Prüfen, Route vorhanden)', static function (): void {
                $routes = (string)file_get_contents(dirname(__DIR__) . '/appinfo/routes.php');
                assertTrue(str_contains($routes, '/api/proposals/year'), 'Jahres-Route fehlt');
                $controller = (string)file_get_contents(dirname(__DIR__) . '/lib/Controller/ProposalController.php');
                assertTrue((bool)preg_match('/function suggestYear/', $controller), 'suggestYear fehlt');
                assertTrue(str_contains($controller, 'runForMonth'), 'Jahresdaten enthalten vorhandene Runs (Z38) sofort mit');
            });
        }
    }
}

namespace {
    \FlzBqPlanning\Tests\Z39YearOverviewContractTest::register();
}
