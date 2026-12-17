<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use FlzBqPlanning\Tests\Support\InMemoryDatabase;
    use OCA\FlzBqPlanning\Repository\IbfSyncRepository;
    use OCA\FlzBqPlanning\Service\IbfSyncService;

    /**
     * GET /api/ibf/anmeldungen (Gesamtübersicht IBF-Tab): flache Liste über alle
     * Fortbildungen inkl. Titel/wp_post_id, Filter nach fortbildung + status,
     * deny by default (Planung), invalid_status/invalid_filter -> 422.
     */
    final class Z2IbfAnmeldungenListContractTest {
        private static function seededService(): array {
            $repo = new IbfSyncRepository(new InMemoryDatabase(), new IbfTestClock());
            $service = new IbfSyncService($repo, new IbfTestLogger());
            $service->createFortbildung(['title' => 'FB Eins', 'kapazitaet' => 10, 'termine' => [['datum' => '2027-04-10', 'beginn' => '09:00', 'ende' => '12:00']]]);
            $service->createFortbildung(['title' => 'FB Zwei', 'kapazitaet' => 5]);
            $service->applyEvent('anmeldung.created', [
                'wp_anmeldung_id' => 9001,
                'wp_post_id' => -1,
                'name' => 'Anna Beispiel',
                'email' => 'anna@example.invalid',
                'status' => 'angemeldet',
                'notiz' => 'Notiz A',
                'updated_at' => '2027-01-01T10:00:00+00:00',
            ]);
            $service->applyEvent('anmeldung.created', [
                'wp_anmeldung_id' => 9002,
                'wp_post_id' => -1,
                'name' => 'Ben Beispiel',
                'email' => 'ben@example.invalid',
                'status' => 'bestaetigt',
                'updated_at' => '2027-01-02T10:00:00+00:00',
            ]);
            $service->applyEvent('anmeldung.created', [
                'wp_anmeldung_id' => 9003,
                'wp_post_id' => -2,
                'name' => 'Clara Beispiel',
                'email' => 'clara@example.invalid',
                'status' => 'warteliste',
                'updated_at' => '2027-01-03T10:00:00+00:00',
            ]);
            return [$service, $repo];
        }

        public static function run(): void {
            TestRunner::test('IBF-Anmeldungsliste: listAnmeldungen liefert flache Liste über alle Fortbildungen mit Titel + wp_post_id', static function (): void {
                [$service] = self::seededService();
                $all = $service->listAnmeldungen();
                assertSame(3, count($all), 'alle Anmeldungen aller Fortbildungen');
                $byId = [];
                foreach ($all as $an) {
                    $byId[$an['wpAnmeldungId']] = $an;
                }
                assertSame('FB Eins', $byId[9001]['fortbildungTitle']);
                assertSame(-1, $byId[9001]['fortbildungWpPostId']);
                assertSame('FB Zwei', $byId[9003]['fortbildungTitle']);
                assertSame('Notiz A', $byId[9001]['notiz']);
            });

            TestRunner::test('IBF-Anmeldungsliste: Filter nach fortbildung (wp_post_id) und status', static function (): void {
                [$service] = self::seededService();
                $fb1 = $service->listAnmeldungen(-1);
                assertSame(2, count($fb1), 'zwei Anmeldungen für FB Eins');
                assertSame([9001, 9002], array_map(static fn (array $an): int => (int)$an['wpAnmeldungId'], $fb1));
                $angemeldet = $service->listAnmeldungen(null, 'angemeldet');
                assertSame(1, count($angemeldet));
                assertSame(9001, (int)$angemeldet[0]['wpAnmeldungId']);
                $kombi = $service->listAnmeldungen(-1, 'bestaetigt');
                assertSame(1, count($kombi));
                assertSame(9002, (int)$kombi[0]['wpAnmeldungId']);
                // Fremdobjekt: unbekannte wp_post_id -> leere Liste, kein Fehler.
                assertSame([], $service->listAnmeldungen(999999));
                // Ungültiger Status -> InvalidArgumentException (Controller -> 422 invalid_status).
                $threw = false;
                try {
                    $service->listAnmeldungen(null, 'gehackt');
                } catch (\InvalidArgumentException $e) {
                    $threw = true;
                }
                assertTrue($threw, 'invalid_status wird abgelehnt');
            });

            TestRunner::test('IBF-Vertrag: Endpoint + Route + deny-by-default + PageController-Daten dokumentiert/registriert', static function (): void {
                $root = dirname(__DIR__);
                $routes = (string)file_get_contents($root . '/appinfo/routes.php');
                assertTrue(str_contains($routes, "'ibf#anmeldungen'"), 'Route GET /api/ibf/anmeldungen registriert');
                assertTrue(str_contains($routes, "'/api/ibf/anmeldungen'"), 'URL ohne Pfadparameter (Filter per Query)');
                $controller = (string)file_get_contents($root . '/lib/Controller/IbfController.php');
                assertTrue(str_contains($controller, 'function anmeldungen('), 'Controller-Methode anmeldungen()');
                assertTrue(str_contains($controller, "public function anmeldungen(string \$fortbildung = '', string \$status = '')"), 'Filter-Parameter fortbildung/status');
                assertTrue(str_contains($controller, "IbfSyncService::STATUS_MAP[\$status]"), 'Status gegen STATUS_MAP validiert');
                assertTrue(str_contains($controller, "'invalid_status'"), 'invalid_status -> 422');
                assertTrue(str_contains($controller, "'invalid_filter'"), 'invalid_filter -> 422');
                // deny by default: requirePlanning vor jeder Verarbeitung.
                $posMethod = strpos($controller, 'function anmeldungen(');
                $posGuard = strpos($controller, '$this->requirePlanning();', $posMethod);
                assertTrue($posGuard !== false && $posGuard < $posMethod + 400, 'requirePlanning() am Anfang von anmeldungen()');
                assertTrue(!str_contains($controller, 'NoCSRFRequired'), 'IBF-API bleibt CSRF-geschützt');
                $page = (string)file_get_contents($root . '/lib/Controller/PageController.php');
                assertTrue(str_contains($page, 'listAnmeldungen()'), 'PageController liefert ibfAnmeldungen für die Gesamtübersicht');
                $service = (string)file_get_contents($root . '/lib/Service/IbfSyncService.php');
                assertTrue(str_contains($service, 'function listAnmeldungen('), 'Service listAnmeldungen()');
            });
        }
    }

    Z2IbfAnmeldungenListContractTest::run();
}
