<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    /**
     * Z41: Das gewählte Planungsjahr bleibt über Reloads erhalten — serverseitig
     * wird ?year=<jjjj> validiert (2000-2200) und als currentYear an das Template
     * durchgereicht, clientseitig schreibt main.js das Jahr in die URL
     * (?year=), sobald die Jahrestabelle geladen oder ein Vorschlag übernommen wird.
     */
    final class Z41YearParamContractTest {
        public static function register(): void {
            TestRunner::test('Z41.1 PageController liest und validiert ?year= (2000-2200) und reicht es als currentYear durch', static function (): void {
                $controller = (string)file_get_contents(dirname(__DIR__) . '/lib/Controller/PageController.php');
                assertTrue(str_contains($controller, "getParam('year', 0)"), '?year=-Parameter wird nicht gelesen');
                assertTrue((bool)preg_match('/function requestedYear\(\)/', $controller), 'requestedYear() fehlt');
                assertTrue((bool)preg_match('/\$year >= 2000 && \$year <= 2200/', $controller), 'Jahres-Validierung (2000-2200) fehlt');
                assertTrue((bool)preg_match('/\'currentYear\' => \$this->requestedYear\(\)/', $controller), 'currentYear nutzt nicht requestedYear()');
                assertTrue((bool)preg_match('/gmdate\(\'Y\'\)/', $controller), 'Fallback aktuelles Jahr (gmdate) fehlt');
            });

            TestRunner::test('Z41.2 Template befuellt das Jahresfeld aus currentYear (serverseitig, nicht hartkodiert)', static function (): void {
                $template = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
                assertTrue(str_contains($template, "\$_['currentYear'] ?? date('Y')"), 'Jahresfeld nutzt nicht currentYear aus dem Controller');
            });

            TestRunner::test('Z41.3 main.js schreibt das Jahr in die URL (?year=) bei Jahres-Submit und accept, Auto-Load respektiert ?year=', static function (): void {
                $script = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
                $setCalls = preg_match_all("/url\\.searchParams\\.set\\('year', String\\(year\\)\\)/", $script, $m);
                assertTrue($setCalls >= 2, 'Z41: ?year= muss sowohl beim Jahres-Submit als auch beim accept in die URL geschrieben werden (found ' . $setCalls . ')');
                assertTrue(str_contains($script, "searchParams.get('year')"), 'Z41: Auto-Load respektiert ?year= aus der URL nicht');
                assertTrue((bool)preg_match('/history\\?\\.replaceState\\?\\.\\(/', $script), 'Z41: history.replaceState fehlt');
            });

            TestRunner::test('Z41.4 Reload-Pfade (accept, Löschen) bleiben im Jahr: accept schreibt ?year= vor location.reload', static function (): void {
                $script = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
                $posSet = strpos($script, "url.searchParams.set('year', String(year))");
                $posReload = strpos($script, 'location.reload()');
                assertTrue($posSet !== false && $posReload !== false, 'accept-Pfad mit ?year= + reload fehlt');
                assertTrue($posSet < $posReload, 'Z41: ?year= muss VOR dem Reload in die URL geschrieben werden');
            });
        }
    }
}

namespace {
    \FlzBqPlanning\Tests\Z41YearParamContractTest::register();
}
