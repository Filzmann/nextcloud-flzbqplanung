<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    /**
     * Z40: Tab „Durchläufe“ — Run-Karten entfernt (Jahrestabelle ist die einzige
     * Darstellung der Durchläufe, Edit/Löschen nur über die Run-Zeile in der
     * Tabelle), Run-Overlays zentral im Template, und „Durchläufe“ ist immer der
     * Default-Tab (Aufruf ohne ?tab=), sofern Run-Zugriff besteht.
     */
    final class Z40RunsTabContractTest {
        public static function register(): void {
            TestRunner::test('Z40.1 Template: keine Run-Karten (article.bq-run) mehr, Jahrestabelle einzige Darstellung', static function (): void {
                $template = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
                assertTrue(!str_contains($template, '<article class="bq-run">'), 'Run-Karten noch vorhanden');
                assertTrue(!str_contains($template, 'data-run-edit="<?php'), 'Edit-Button noch serverseitig im Template (nur JS-Tabellenzeile erlaubt)');
                assertTrue(str_contains($template, 'id="bq-year-overview"'), 'Jahresübersicht-Sektion fehlt');
                assertTrue(str_contains($template, 'id="bq-year-proposal-rows"'), 'Jahrestabelle fehlt');
            });

            TestRunner::test('Z40.2 Run-Overlays zentral pro Run im Template (data-run-overlay, hidden, role=dialog)', static function (): void {
                $template = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
                // Z42: Container darf NICHT hidden sein (sonst bleibt das geoeffnete Overlay unsichtbar)
                assertTrue((bool)preg_match('/<div class="bq-run-overlays">/', $template), 'Zentraler Overlays-Container (bq-run-overlays) fehlt');
                assertTrue(!str_contains($template, '<div class="bq-run-overlays" hidden>'), 'Z42: Overlays-Container ist hidden — geoeffnete Overlays waeren unsichtbar');
                assertTrue((bool)preg_match('/data-run-overlay="<\?php p\(\(string\)\$run\[\'id\'\]\); \?>" role="dialog" aria-modal="true"/', $template), 'Run-Overlay pro Run mit role=dialog fehlt');
                assertTrue((bool)preg_match('/data-run-overlay="<\?php[\s\S]{0,200}?hidden/', $template), 'Run-Overlay ist initial hidden');
                // Overlay-Öffnung weiterhin ueber data-run-edit in der Tabellenzeile (JS)
                $script = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
                assertTrue(str_contains($script, 'dataset.runEdit = String(run.id)'), 'JS rendert data-run-edit in der Run-Zeile der Jahrestabelle');
                assertTrue(str_contains($script, "closest?.('[data-run-edit]')"), 'JS-Click-Handler loest data-run-edit auf');
                assertTrue(str_contains($script, '[data-run-overlay="'), 'JS oeffnet Overlay ueber [data-run-overlay="<id>"]');
            });

            TestRunner::test('Z40.3 PageController: Default-Tab ohne ?tab= ist „runs“, sobald Run-Zugriff besteht; ?tab= bleibt für Direktlinks', static function (): void {
                $controller = (string)file_get_contents(dirname(__DIR__) . '/lib/Controller/PageController.php');
                assertTrue((bool)preg_match('/if \\(in_array\(\'runs\', \\$allowed, true\\)\) \{\s*return \'runs\';/s', $controller), 'Expliziter Default „runs" fehlt');
                assertTrue((bool)preg_match('/getParam\(\'tab\', \'\'\)/', $controller), '?tab=-Parameter fehlt');
                assertTrue((bool)preg_match('/in_array\(\$requested, \$allowed, true\)/', $controller), '?tab=-Validierung gegen Berechtigungen fehlt');
            });

            TestRunner::test('Z40.4 Template: Runs-Panel/Tab aus activeTab gesteuert (Default runs, hidden nur bedingt)', static function (): void {
                $template = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
                assertTrue((bool)preg_match('/id="bq-panel-runs"[\s\S]{0,200}?\$activeTab !== \'runs\'\)\: \?> hidden/', $template), 'Runs-Panel hidden nur wenn activeTab != runs (Default ist runs)');
                assertTrue((bool)preg_match('/id="bq-tab-runs"[^>]*aria-selected="<\?php p\(\$activeTab === \'runs\'/', $template), 'Tab runs aria-selected aus activeTab');
            });
        }
    }
}

namespace {
    \FlzBqPlanning\Tests\Z40RunsTabContractTest::register();
}
