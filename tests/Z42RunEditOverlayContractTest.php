<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    /**
     * Z42: „BQ bearbeiten“-Button (data-run-edit) in der JS-gerenderten Run-Zeile
     * der Jahrestabelle oeffnet das Run-Overlay. Regression nach Z40: Der zentrale
     * Overlays-Container trug `hidden` — das Overlay bekam zwar hidden=false, blieb
     * aber ueber den versteckten Ancestor unsichtbar.
     */
    final class Z42RunEditOverlayContractTest {
        public static function register(): void {
            TestRunner::test('Z42.1 Overlays-Container ist NICHT hidden; jedes Run-Overlay traegt eigenes hidden', static function (): void {
                $template = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
                assertTrue((bool)preg_match('/<div class="bq-run-overlays">/', $template), 'Container bq-run-overlays fehlt oder ist hidden');
                assertTrue(!str_contains($template, '<div class="bq-run-overlays" hidden>'), 'Container hidden — Overlays waeren unsichtbar');
                assertTrue((bool)preg_match('/data-run-overlay="<\?php[\s\S]{0,200}?hidden/', $template), 'Run-Overlays muessen individuell hidden sein');
            });

            TestRunner::test('Z42.2 openOverlayEl hebt hidden-Ancestors auf (sichtbares Overlay trotz Container)', static function (): void {
                $script = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
                assertTrue((bool)preg_match('/let ancestor = overlay\.parentElement/', $script), 'Z42: Ancestor-Walk in openOverlayEl fehlt');
                assertTrue((bool)preg_match('/if \\(ancestor\\.hidden[\\s\\S]{0,120}?ancestor\\.hidden = false/', $script), 'Z42: hidden-Ancestor wird nicht aufgehoben');
                assertTrue((bool)preg_match('/overlay\\.hidden = false/', $script), 'overlay.hidden=false fehlt');
            });

            TestRunner::test('Z42.3 Delegation: Klick-Handler auf app loest data-run-edit auf und oeffnet [data-run-overlay="<id>"]', static function (): void {
                $script = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
                assertTrue(str_contains($script, "closest?.('[data-run-edit]')"), 'closest([data-run-edit]) fehlt');
                assertTrue((bool)preg_match('/data-run-overlay="\\$\{editBtn\.dataset\.runEdit\}"/', $script), 'Overlay-Oeffnung mit dynamischer run-id fehlt');
                // Run-Zeile wird JS-seitig gerendert (Z38/Z40) und traegt den Edit-Button
                assertTrue(str_contains($script, 'dataset.runEdit = String(run.id)'), 'Run-Zeile rendert keinen data-run-edit-Button');
            });
        }
    }
}

namespace {
    \FlzBqPlanning\Tests\Z42RunEditOverlayContractTest::register();
}
