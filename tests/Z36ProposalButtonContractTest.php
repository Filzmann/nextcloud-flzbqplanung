<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    /**
     * Z36.1: "Terminvorschlag prüfen und anlegen" ist ein Button IM Durchlauf-Anlageformular.
     * Das alte standalone Monats-Panel (data-proposal-form) darf nicht mehr existieren;
     * der accept-Endpoint (POST) bleibt der serverseitige Anlegepfad.
     */
    final class Z36ProposalButtonContractTest {
        public static function register(): void {
            TestRunner::test('Z36.1 Template: Vorschlag-Button sitzt im Anlageformular (data-endpoint=/api/runs), nicht in einem Extra-Panel', static function (): void {
                $root = dirname(__DIR__);
                $template = (string)file_get_contents($root . '/templates/index.php');

                assertTrue(!str_contains($template, 'data-proposal-form'), 'standalone Monats-Panel (data-proposal-form) entfernt');
                assertTrue((bool)preg_match(
                    '/<form[^>]*data-endpoint="\\/api\\/runs"[^>]*>(?:(?!<\\/form>)[\\s\\S])*?name="proposalMonth"(?:(?!<\\/form>)[\\s\\S])*?data-proposal-create(?:(?!<\\/form>)[\\s\\S])*?<\\/form>/',
                    $template
                ), 'Anlageformular enthaelt proposalMonth + data-proposal-create');
                assertTrue((bool)preg_match('/<button[^>]*type="button"[^>]*data-proposal-create/', $template), 'Vorschlag-Button ist type=button (kein Formular-Submit)');
            });

            TestRunner::test('Z36.1 Routes: POST accept-Endpoint fuer direkten Vorschlag bleibt bestehen', static function (): void {
                $routes = (string)file_get_contents(dirname(__DIR__) . '/appinfo/routes.php');
                assertTrue((bool)preg_match(
                    '/proposal#accept.*\\/api\\/proposals\\/\\{year\\}.*\\{month\\}.*accept/s',
                    $routes
                ), 'Route proposal#accept (POST /api/proposals/{year}/{month}/accept) vorhanden');
                assertTrue((bool)preg_match("/\\['name' => 'proposal#accept'[^]]*'verb' => 'POST'\\]/s", $routes), 'accept ist POST');
            });

            TestRunner::test('Z36.1 JS: Klick-Handler auf data-proposal-create feuert GET proposals + POST accept', static function (): void {
                $js = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
                assertTrue(str_contains($js, "[data-proposal-create]"), 'Handler an data-proposal-create verdrahtet');
                assertTrue(str_contains($js, '/accept`),'), 'Handler ruft accept-Endpoint');
                assertTrue(!str_contains($js, 'data-proposal-form]') && !str_contains($js, "querySelector('form[data-proposal-form]')"), 'kein Handler mehr am entfernten Monats-Panel');
            });
        }
    }
}

namespace {
    \FlzBqPlanning\Tests\Z36ProposalButtonContractTest::register();
}
