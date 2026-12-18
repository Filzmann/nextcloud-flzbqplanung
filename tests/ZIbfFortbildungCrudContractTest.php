<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use FlzBqPlanning\Tests\Support\InMemoryDatabase;
    use OCA\FlzBqPlanning\Repository\IbfSyncRepository;
    use OCA\FlzBqPlanning\Service\IbfInitialSyncService;
    use OCA\FlzBqPlanning\Service\IbfOutboundSyncService;
    use OCA\FlzBqPlanning\Service\IbfSyncService;
    use OCA\FlzBqPlanning\Sync\IbfHtmlSanitizer;
    use OCA\FlzBqPlanning\Sync\IbfSyncConfig;

    /**
     * IBF-Stammdatenpflege aus NC (Vertrag ibf-wp-sync-v1 §11): create/update
     * Fortbildung inkl. Terminblöcke + Kurzbeschreibung, Platzhalter-wp_post_id,
     * Migration auf echte WP-ID, Rückkanal-Event, Pull-Feedback mit Anzahlen.
     */
    final class ZIbfFortbildungCrudContractTest {
        public static function run(): void {
            TestRunner::test('IBF-CRUD: createFortbildung persistiert mit negativem Platzhalter + kurzbeschreibung + Terminen', static function (): void {
                $db = new InMemoryDatabase();
                $repo = new IbfSyncRepository($db, new IbfTestClock());
                $service = new IbfSyncService($repo, new IbfTestLogger());

                $result = $service->createFortbildung([
                    'title' => 'NC-Training',
                    'kurzbeschreibung' => 'Kurztext',
                    'ort' => 'Raum 9',
                    'zielgruppe' => 'Alle',
                    'kapazitaet' => 8,
                    'anmeldeschluss' => '2027-04-01',
                    'sichtbar' => true,
                    'termine' => [
                        ['datum' => '2027-04-10', 'beginn' => '09:00', 'ende' => '12:00'],
                        ['datum' => 'kein-datum', 'beginn' => '09:00', 'ende' => '10:00'],
                    ],
                ]);
                assertTrue($result['ok'], 'create ok');
                assertSame(-1, $result['wp_post_id'], 'reservierter negativer Platzhalter');
                assertSame('NC-Training', $result['payload']['title']);
                assertSame('Kurztext', $result['payload']['kurzbeschreibung'], 'kurzbeschreibung im §4.1-Payload');
                assertSame(1, count($result['payload']['termine']), 'nur gültige Terminblöcke');

                $fb = $repo->findFortbildungByWpId(-1);
                assertTrue($fb !== null, 'Datensatz persistiert');
                assertSame('Kurztext', $fb['kurzbeschreibung'], 'kurzbeschreibung in NC persistiert');
                assertSame('Raum 9', $fb['ort']);
                assertSame(8, $fb['kapazitaet']);
                $termine = $repo->termine((int)$fb['id']);
                assertSame(1, count($termine));
                assertSame('2027-04-10', $termine[0]['datum']);

                // Zweite Anlage -> nächster Platzhalter -2.
                $r2 = $service->createFortbildung(['title' => 'Zweites', 'kapazitaet' => 5]);
                assertSame(-2, $r2['wp_post_id']);
            });

            TestRunner::test('IBF-CRUD: createFortbildung ohne Titel -> invalid_payload', static function (): void {
                $service = new IbfSyncService(new IbfSyncRepository(new InMemoryDatabase(), new IbfTestClock()), new IbfTestLogger());
                $result = $service->createFortbildung(['title' => '  ', 'kapazitaet' => 3]);
                assertTrue(!$result['ok']);
                assertSame('invalid_payload', $result['error']);
                $bad = $service->createFortbildung(['title' => 'X', 'anmeldeschluss' => '01.04.2027']);
                assertSame('invalid_payload', $bad['error'], 'Anmeldeschluss muss JJJJ-MM-TT sein');
            });

            TestRunner::test('IBF-CRUD: updateFortbildung aktualisiert Felder/Termine, unbekannt -> unknown_reference', static function (): void {
                $repo = new IbfSyncRepository(new InMemoryDatabase(), new IbfTestClock());
                $service = new IbfSyncService($repo, new IbfTestLogger());
                $service->createFortbildung(['title' => 'Alt', 'ort' => 'Raum 1', 'kapazitaet' => 4, 'termine' => [['datum' => '2027-04-10', 'beginn' => '09:00', 'ende' => '10:00']]]);

                $unknown = $service->updateFortbildung(999, ['title' => 'Neu']);
                assertTrue(!$unknown['ok']);
                assertSame('unknown_reference', $unknown['error']);

                $result = $service->updateFortbildung(-1, [
                    'title' => 'Neu',
                    'kurzbeschreibung' => 'Neu text',
                    'ort' => 'Raum 2',
                    'termine' => [
                        ['datum' => '2027-05-01', 'beginn' => '14:00', 'ende' => '16:00'],
                        ['datum' => '2027-05-02', 'beginn' => '14:00', 'ende' => '15:00'],
                    ],
                ]);
                assertTrue($result['ok']);
                $fb = $repo->findFortbildungByWpId(-1);
                assertSame('Neu', $fb['title']);
                assertSame('Neu text', $fb['kurzbeschreibung']);
                assertSame('Raum 2', $fb['ort']);
                assertSame(4, $fb['kapazitaet'], 'nicht übergebene Felder bleiben erhalten');
                $termine = $repo->termine((int)$fb['id']);
                assertSame(2, count($termine), 'Terminblöcke ersetzt');
                assertSame('2027-05-01', $termine[0]['datum']);
            });

            TestRunner::test('IBF-CRUD: Platzhalter-wp_post_id wird auf echte WP-ID migriert (Vertrag §11)', static function (): void {
                $repo = new IbfSyncRepository(new InMemoryDatabase(), new IbfTestClock());
                $service = new IbfSyncService($repo, new IbfTestLogger());
                $service->createFortbildung(['title' => 'Mig', 'kapazitaet' => 2]);
                assertTrue($service->migrateFortbildungWpId(-1, 4242), 'Migration meldet Erfolg');
                assertTrue($repo->findFortbildungByWpId(4242) !== null, 'echte ID ist Fremdschlüssel');
                assertTrue($repo->findFortbildungByWpId(-1) === null, 'Platzhalter entfernt');
                assertTrue(!$service->migrateFortbildungWpId(-9, 4242), 'Ziel bereits vorhanden -> kein Überschreiben');
            });

            TestRunner::test('IBF-Rückkanal: fortbildung.created wird signiert an WP gesendet, Antwort-wp_post_id wird übernommen', static function (): void {
                $config = ibfConfig();
                $clientService = new IbfFakeClientService();
                $clientService->client->queue = [new IbfFakeResponse(200, '{"ok":true,"wp_post_id":777}')];
                $outbound = new IbfOutboundSyncService(new IbfSyncConfig($config), $clientService, new IbfTestLogger());
                $result = $outbound->sendEvent('fortbildung.created', ['wp_post_id' => -1, 'title' => 'NC-Training', 'kurzbeschreibung' => 'Kurztext']);
                assertTrue($result['ok']);
                assertSame(777, $result['wp_post_id'] ?? 0, 'echte WP-ID aus Antwort');
                $req = $clientService->client->requests[0];
                assertSame('POST', $req['method']);
                assertSame('https://wp-dev.ddev.site/wp-json/flz-ibf/v1/sync/event', $req['url']);
                assertTrue(isset($req['options']['headers']['X-FLZ-Sync-Signature']), 'Signatur-Header gesetzt');
                $body = json_decode($req['options']['body'], true);
                assertSame('ibf-wp-sync-v1', $body['contract']);
                assertSame('nc', $body['source']);
                assertSame('Kurztext', $body['payload']['kurzbeschreibung']);
            });

            TestRunner::test('IBF-Pull: Vollabgleich-Antwort enthält Anzahlen (UI-Feedback)', static function (): void {
                $config = ibfConfig();
                $repo = new IbfSyncRepository(new InMemoryDatabase(), new IbfTestClock());
                $service = new IbfSyncService($repo, new IbfTestLogger());
                $service->createFortbildung(['title' => 'Pull-Test', 'kapazitaet' => 3]);
                $payload = ['fortbildungen' => [['wp_post_id' => 123, 'title' => 'WP-FB', 'kapazitaet' => 5, 'termine' => []]], 'anmeldungen' => []];
                $clientService = new IbfFakeClientService();
                $clientService->client->queue = [new IbfFakeResponse(200, (string)json_encode(['contract' => 'ibf-wp-sync-v1', 'payload' => $payload]))];
                $initial = new IbfInitialSyncService(new IbfSyncConfig($config), $clientService, $service, new IbfTestLogger());
                $result = $initial->pullFromWordPress();
                assertTrue($result['ok']);
                assertSame(2, $result['fortbildungen'], 'Anzahl Fortbildungen (NC-lokal + WP) im Ergebnis');
                assertSame(0, $result['anmeldungen']);
            });

            TestRunner::test('IBF-Pull: WP-REST-Adapter-Body (verschachtelt unter body) wird entpackt', static function (): void {
                $config = ibfConfig();
                $repo = new IbfSyncRepository(new InMemoryDatabase(), new IbfTestClock());
                $service = new IbfSyncService($repo, new IbfTestLogger());
                $payload = ['fortbildungen' => [['wp_post_id' => 123, 'title' => 'WP-FB', 'kapazitaet' => 5, 'termine' => []]], 'anmeldungen' => []];
                // WP liefert {"status":200,"body":{"ok":true,"contract":...,"payload":...}}
                $wrapped = (string)json_encode(['status' => 200, 'body' => ['ok' => true, 'contract' => 'ibf-wp-sync-v1', 'payload' => $payload]]);
                $clientService = new IbfFakeClientService();
                $clientService->client->queue = [new IbfFakeResponse(200, $wrapped)];
                $initial = new IbfInitialSyncService(new IbfSyncConfig($config), $clientService, $service, new IbfTestLogger());
                $result = $initial->pullFromWordPress();
                assertTrue($result['ok'], 'Pull mit WP-REST-Adapter-Body ok');
                assertSame(1, $result['fortbildungen']);
                assertTrue($repo->findFortbildungByWpId(123) !== null, 'Fortbildung wurde übernommen');
            });

            TestRunner::test('IBF-Vertrag §11 + Routen + Migration dokumentiert/registriert', static function (): void {
                $root = dirname(__DIR__);
                $contract = (string)file_get_contents($root . '/docs/ibf-wp-sync-v1.md');
                assertTrue(str_contains($contract, '## 11.'), 'Vertrag §11 vorhanden');
                assertTrue(str_contains($contract, 'kurzbeschreibung'), 'kurzbeschreibung im Vertrag');
                assertTrue(str_contains($contract, 'post_content'), 'Mapping auf post_content dokumentiert');
                assertTrue(str_contains($contract, 'wp_post_id'), 'Platzhalter-Mechanismus dokumentiert');
                $routes = (string)file_get_contents($root . '/appinfo/routes.php');
                assertTrue(str_contains($routes, "'ibf#createFortbildung'"), 'Route POST /api/ibf/fortbildungen');
                assertTrue(str_contains($routes, "'ibf#updateFortbildung'"), 'Route PUT /api/ibf/fortbildungen/{wpPostId}');
                assertTrue(str_contains($routes, "'/api/ibf/fortbildungen/{wpPostId}'"), 'PUT-URL mit wpPostId');
                $migration = $root . '/lib/Migration/Version000006Date202612190001.php';
                assertTrue(is_file($migration), 'Migration 000006 existiert');
                $migSrc = (string)file_get_contents($migration);
                assertTrue(str_contains($migSrc, 'kurzbeschreibung'), 'Migration ergänzt kurzbeschreibung');
                assertTrue(str_contains($migSrc, "hasColumn('kurzbeschreibung')"), 'Migration ist idempotent (hasColumn-Guard)');
                $controller = (string)file_get_contents($root . '/lib/Controller/IbfController.php');
                assertTrue(str_contains($controller, 'function createFortbildung('), 'Controller createFortbildung');
                assertTrue(str_contains($controller, 'function updateFortbildung('), 'Controller updateFortbildung');
                assertTrue(str_contains($controller, "sendEvent('fortbildung.created'"), 'Rückkanal created');
                assertTrue(str_contains($controller, "sendEvent('fortbildung.updated'"), 'Rückkanal updated');
                assertTrue(str_contains($controller, 'requirePlanning()'), 'deny by default (planning)');
                assertTrue(!str_contains($controller, 'NoCSRFRequired'), 'IBF-API bleibt CSRF-geschützt');
            });

            TestRunner::test('IBF-RTE: IbfHtmlSanitizer lässt nur Allowlist-HTML durch (kein script/onerror/javascript:)', static function (): void {
                $dirty = '<p onclick="evil()">Hallo <b>fett</b> <i>kursiv</i> <script>alert(1)</script>'
                    . '<img src=x onerror="evil()">'
                    . '<a href="https://example.org" target="_blank">ok</a>'
                    . '<a href="javascript:evil()">bad</a>'
                    . '<a href="mailto:team@example.org">mail</a>'
                    . '<ul><li>Punkt</li></ul></p><style>body{display:none}</style>';
                $clean = IbfHtmlSanitizer::sanitize($dirty);
                assertTrue(!str_contains($clean, '<script'), 'script-Tag entfernt');
                assertTrue(!str_contains($clean, 'alert(1)'), 'script-Inhalt entfernt');
                assertTrue(!str_contains($clean, '<style'), 'style-Tag entfernt');
                assertTrue(!str_contains($clean, 'display:none'), 'style-Inhalt entfernt');
                assertTrue(!str_contains($clean, 'onerror'), 'onerror-Attribut entfernt');
                assertTrue(!str_contains($clean, 'onclick'), 'onclick-Attribut entfernt');
                assertTrue(!str_contains($clean, '<img'), 'img nicht in Allowlist -> entfernt');
                assertTrue(!str_contains($clean, 'javascript:'), 'javascript:-URL entfernt');
                assertTrue(!str_contains($clean, 'target='), 'target-Attribut entfernt');
                assertTrue(str_contains($clean, '<b>fett</b>'), 'b erlaubt');
                assertTrue(str_contains($clean, '<i>kursiv</i>'), 'i erlaubt');
                assertTrue(str_contains($clean, '<a href="https://example.org">ok</a>'), 'https-Link erlaubt (href bleibt)');
                assertTrue(str_contains($clean, '<a href="mailto:team@example.org">mail</a>'), 'mailto erlaubt');
                assertTrue(str_contains($clean, '<ul><li>Punkt</li></ul>'), 'Liste erlaubt');
                assertTrue(str_contains($clean, 'Hallo'), 'Text bleibt erhalten');
                assertSame('', IbfHtmlSanitizer::sanitize(null), 'null -> leer');
                assertSame('', IbfHtmlSanitizer::sanitize(''), 'leer -> leer');
                $plain = IbfHtmlSanitizer::sanitize('Nur < Klartext & „Text“');
                assertTrue(!str_contains($plain, '<script'), 'keinMarkup bleibt ohne Tags');
            });

            TestRunner::test('IBF-RTE: createFortbildung sanitizt kurzbeschreibung vor Persistenz und im Rückkanal-Payload', static function (): void {
                $repo = new IbfSyncRepository(new InMemoryDatabase(), new IbfTestClock());
                $service = new IbfSyncService($repo, new IbfTestLogger());
                $result = $service->createFortbildung([
                    'title' => 'RTE-Test',
                    'kurzbeschreibung' => '<p>Guten <b>Tag</b></p><script>alert(1)</script><a href="javascript:x">b</a>',
                    'kapazitaet' => 3,
                ]);
                assertTrue($result['ok']);
                assertSame('<p>Guten <b>Tag</b></p><a>b</a>', $result['payload']['kurzbeschreibung'], 'Payload sanitiziert');
                $fb = $repo->findFortbildungByWpId(-1);
                assertSame('<p>Guten <b>Tag</b></p><a>b</a>', $fb['kurzbeschreibung'], 'Persistenz sanitiziert');

                $upd = $service->updateFortbildung(-1, ['title' => 'RTE-Test', 'kurzbeschreibung' => '<em>neu</em><img src=x onerror=alert(1)>']);
                assertTrue($upd['ok']);
                assertSame('<em>neu</em>', $upd['payload']['kurzbeschreibung'], 'Update-Payload sanitiziert');
            });
        }
    }

    ZIbfFortbildungCrudContractTest::run();
}
