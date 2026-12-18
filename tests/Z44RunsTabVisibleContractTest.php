<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    /**
     * Z44: Tab „Durchläufe“ darf nicht leer erscheinen. Regression: Das Run-Overlay
     * pro Durchlauf wurde im Template nicht geschlossen (ein </div> fehlte pro Run),
     * sodass alle nachfolgenden Elemente (u. a. die Jahrestabelle) IM versteckten
     * Overlay landeten und der Tab nur die Überschrift zeigte.
     */
    final class Z44RunsTabVisibleContractTest {
        public static function register(): void {
            TestRunner::test('Z44.1 Template: Run-Overlay wird pro Run vollstaendig geschlossen (div-Balance im Foreach)', static function (): void {
                $template = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
                // Block zwischen Overlays-Container und endforeach enthaelt das Run-Overlay;
                // dort muessen <div und </div> balanciert sein (sonst verschachtelt der Browser
                // alle folgenden Runs + die Jahrestabelle in das versteckte Overlay).
                $start = strpos($template, '<div class="bq-run-overlays">');
                $end = strpos($template, 'bq-year-table-title');
                assertTrue($start !== false && $end !== false && $end > $start, 'Run-Overlay-Region nicht gefunden');
                $blockCode = (string)preg_replace('/<\?php.*?\?>/s', '', substr($template, $start, $end - $start));
                $opens = preg_match_all('/<div\b/', $blockCode);
                $closes = preg_match_all('/<\/div>/', $blockCode);
                assertSame($opens, $closes, 'Z44: div-Balance in der Overlays-Region verletzt (open=' . $opens . ' close=' . $closes . ') — Jahrestabelle landet im hidden Overlay');
                // Konkret: nach dem Editor-Close muessen noch zwei </div> folgen (overlay-dialog + overlay)
                assertTrue((bool)preg_match('/<\/div><!-- \/data-run-editor -->\s*<\/div>\s*<\/div>/', $template), 'Z44: nach </div><!-- /data-run-editor --> fehlen zwei schliessende </div> (overlay-dialog, overlay)');
            });

            TestRunner::test('Z44.2 Template: Jahrestabelle liegt hinter dem Overlays-Container (nicht darin)', static function (): void {
                $template = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
                $posContainer = strpos($template, '<div class="bq-run-overlays">');
                $posForeachEnd = strpos($template, '<?php endforeach; ?>', $posContainer);
                $posCloseContainer = strpos($template, '</div>', $posForeachEnd); // schliesst bq-run-overlays
                $posYearTable = strpos($template, 'bq-year-table-title');
                assertTrue($posContainer !== false && $posYearTable !== false, 'Markante Stellen fehlen');
                assertTrue($posCloseContainer !== false && $posCloseContainer < $posYearTable, 'Z44: Jahrestabelle muss NACH dem schliessenden </div> des Overlays-Containers stehen');
            });

            TestRunner::test('Z44.3 Runs-Panel/Overlays: Panel hidden nur bei activeTab != runs; Overlays initial hidden; Container nicht hidden', static function (): void {
                $template = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
                assertTrue((bool)preg_match('/id="bq-panel-runs"[\s\S]{0,200}?\$activeTab !== \'runs\'\)\: \?> hidden/', $template), 'Runs-Panel darf nur bei activeTab != runs hidden sein');
                assertTrue((bool)preg_match('/<div class="bq-run-overlays">/', $template), 'Overlays-Container fehlt oder ist hidden');
                assertTrue((bool)preg_match('/data-run-overlay="<\?php[\s\S]{0,200}?hidden/', $template), 'Run-Overlays muessen initial hidden tragen');
            });

            TestRunner::test('Z44.4 PageController: Default-Tab ist „runs" bei Run-Zugriff (?tab= bleibt moeglich)', static function (): void {
                $controller = (string)file_get_contents(dirname(__DIR__) . '/lib/Controller/PageController.php');
                assertTrue((bool)preg_match('/if \\(in_array\(\'runs\', \\$allowed, true\\)\) \{\s*return \'runs\';/s', $controller), 'Default-Tab „runs" fehlt');
            });
        }
    }
}

namespace {
    \FlzBqPlanning\Tests\Z44RunsTabVisibleContractTest::register();
}
