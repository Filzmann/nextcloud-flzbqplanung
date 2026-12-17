<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use FlzBqPlanning\Tests\Support\InMemoryDatabase;
    use OCA\FlzBqPlanning\Repository\IbfSyncRepository;
    use OCA\FlzBqPlanning\Service\IbfSyncService;

    /**
     * DELETE /api/ibf/fortbildungen/{wpPostId}: Löschen mit Konsequenz-Unterscheidung
     * (Vertrag ibf-wp-sync-v1, Lösch-Erweiterung). Aktuell/zukünftig -> mode
     * 'deleted' (Fortbildung + Termine + Anmeldungen/PB-Daten weg, signiertes
     * fortbildung.deleted an WP). Historisch -> mode 'archived' (Soft-Delete via
     * deleted_at, Anmeldungen bleiben als Archiv in der Gesamtübersicht).
     * Idempotent: erneutes Löschen -> already_deleted; unbekannt -> unknown_reference.
     */
    final class Z3IbfDeleteContractTest {
        private static function futureDate(): string {
            return gmdate('Y-m-d', time() + 86400);
        }

        private static function pastDate(): string {
            return gmdate('Y-m-d', time() - 86400);
        }

        private static function seededService(string $terminDatum, string $anmeldeschluss = ''): array {
            $repo = new IbfSyncRepository(new InMemoryDatabase(), new IbfTestClock());
            $service = new IbfSyncService($repo, new IbfTestLogger());
            $fb = $service->createFortbildung([
                'title' => 'FB Löschen',
                'kapazitaet' => 10,
                'anmeldeschluss' => $anmeldeschluss,
                'termine' => [['datum' => $terminDatum, 'beginn' => '09:00', 'ende' => '12:00']],
            ]);
            $wpPostId = (int)$fb['wp_post_id'];
            $service->applyEvent('anmeldung.created', [
                'wp_anmeldung_id' => 9501,
                'wp_post_id' => $wpPostId,
                'name' => 'Dora Beispiel',
                'email' => 'dora@example.invalid',
                'status' => 'angemeldet',
                'updated_at' => gmdate('c'),
            ]);
            return [$service, $repo, $wpPostId];
        }

        public static function run(): void {
            TestRunner::test('IBF-Delete: zukünftige Fortbildung -> mode deleted, Fortbildung+Termine+Anmeldungen weg', static function (): void {
                [$service, $repo, $wpPostId] = self::seededService(self::futureDate(), self::futureDate());
                assertSame(1, count($service->listAnmeldungen($wpPostId)), 'Anmeldung initial vorhanden');

                $result = $service->deleteFortbildung($wpPostId);
                assertTrue($result['ok'], 'Löschen ok');
                assertSame('deleted', $result['mode'], 'zukünftige Fortbildung wird total gelöscht');
                assertSame($wpPostId, $result['wp_post_id']);

                assertTrue($repo->findFortbildungByWpId($wpPostId) === null, 'Fortbildung hart entfernt');
                assertSame([], $service->listAnmeldungen($wpPostId), 'Anmeldungen (PB-Daten) mit entfernt');
                assertSame([], $service->listFortbildungen(), 'nicht mehr in der Übersicht');
            });

            TestRunner::test('IBF-Delete: historische Fortbildung -> mode archived, Anmeldungen bleiben als Archiv', static function (): void {
                [$service, $repo, $wpPostId] = self::seededService(self::pastDate(), self::pastDate());
                $result = $service->deleteFortbildung($wpPostId);
                assertTrue($result['ok']);
                assertSame('archived', $result['mode'], 'Vergangenheit -> nur archivieren');

                $fb = $repo->findFortbildungByWpId($wpPostId);
                assertTrue($fb !== null, 'Datensatz bleibt (Soft-Delete)');
                assertTrue(!empty($fb['deletedAt']), 'deleted_at gesetzt');
                $nichtSichtbar = array_filter($service->listFortbildungen(), static fn (array $f): bool => (int)$f['wpPostId'] === $wpPostId);
                assertSame(0, count($nichtSichtbar), 'aus aktiven Ansichten/Übersicht entfernt');

                $all = $service->listAnmeldungen();
                assertSame(1, count($all), 'Anmeldung bleibt in der Gesamtübersicht (Archiv)');
                assertSame(9501, (int)$all[0]['wpAnmeldungId']);
                assertTrue(!empty($all[0]['fortbildungArchived']), 'fortbildungArchived-Flag gesetzt');
                assertSame($wpPostId, (int)$all[0]['fortbildungWpPostId']);
                assertSame('FB Löschen', $all[0]['fortbildungTitle'], 'Titel des Archiv-Eintrags');
            });

            TestRunner::test('IBF-Delete: idempotent (erneutes Löschen -> already_deleted) und unbekannt -> unknown_reference', static function (): void {
                [$service, , $wpPostId] = self::seededService(self::pastDate());
                assertTrue($service->deleteFortbildung($wpPostId)['ok']);
                $again = $service->deleteFortbildung($wpPostId);
                assertTrue(!$again['ok']);
                assertSame('already_deleted', $again['error'], 'erneutes Löschen -> already_deleted (Controller: 410)');
                $unknown = $service->deleteFortbildung(999999);
                assertTrue(!$unknown['ok']);
                assertSame('unknown_reference', $unknown['error'], 'unbekannt -> unknown_reference (Controller: 404)');
            });

            TestRunner::test('IBF-Delete: isHistoricalFortbildung — Modus serverseitig aus Terminen/Anmeldeschluss vs. heute (UTC)', static function (): void {
                [$service] = self::seededService(self::futureDate());
                assertTrue(!$service->isHistoricalFortbildung(['termine' => [], 'anmeldeschluss' => null]), 'keine Daten -> nicht historisch (Vorsicht: Total-Löschung)');
                assertTrue(!$service->isHistoricalFortbildung(['termine' => [['datum' => self::pastDate()]], 'anmeldeschluss' => self::futureDate()]), 'Anmeldeschluss zukünftig -> nicht historisch');
                assertTrue(!$service->isHistoricalFortbildung(['termine' => [['datum' => self::futureDate()]], 'anmeldeschluss' => self::pastDate()]), 'Termin zukünftig -> nicht historisch');
                assertTrue($service->isHistoricalFortbildung(['termine' => [['datum' => self::pastDate()], ['datum' => gmdate('Y-m-d', time() - 2 * 86400)]], 'anmeldeschluss' => self::pastDate()]), 'alle Daten in der Vergangenheit -> historisch');
                assertTrue(!$service->isHistoricalFortbildung(['termine' => [['datum' => 'kein-datum']], 'anmeldeschluss' => 'auch-keins']), 'ungültige Formate zählen nicht');
            });

            TestRunner::test('IBF-Vertrag: DELETE-Route + deny-by-default + signiertes fortbildung.deleted + Migration deleted_at', static function (): void {
                $root = dirname(__DIR__);
                $routes = (string)file_get_contents($root . '/appinfo/routes.php');
                assertTrue(str_contains($routes, "'ibf#deleteFortbildung'"), 'Route DELETE registriert');
                assertTrue(str_contains($routes, "'/api/ibf/fortbildungen/{wpPostId}'"), 'URL mit wpPostId');
                assertTrue(str_contains($routes, "'verb' => 'DELETE'"), 'HTTP-Verb DELETE');

                $controller = (string)file_get_contents($root . '/lib/Controller/IbfController.php');
                $posMethod = strpos($controller, 'function deleteFortbildung(');
                assertTrue($posMethod !== false, 'Controller-Methode deleteFortbildung()');
                $posGuard = strpos($controller, '$this->requirePlanning();', $posMethod);
                assertTrue($posGuard !== false && $posGuard < $posMethod + 400, 'requirePlanning() am Anfang von deleteFortbildung() (deny by default)');
                assertTrue(str_contains($controller, "sendEvent('fortbildung.deleted'"), 'signiertes fortbildung.deleted an WP (Rückkanal)');
                assertTrue(str_contains($controller, "'mode' => \$result['mode']"), 'Modus (archived/deleted) geht an WP');
                assertTrue(str_contains($controller, "'already_deleted' ? 410 : 404"), 'Idempotenz-Mapping 410/404');
                assertTrue(!str_contains($controller, 'NoCSRFRequired'), 'IBF-API bleibt CSRF-geschützt');

                $migration = (string)file_get_contents($root . '/lib/Migration/Version000007Date202612200001.php');
                assertTrue(str_contains($migration, 'deleted_at'), 'Migration fügt deleted_at hinzu');
                assertTrue(str_contains($migration, 'hasColumn'), 'Migration ist idempotent (hasColumn-Guard)');

                $service = (string)file_get_contents($root . '/lib/Service/IbfSyncService.php');
                assertTrue(str_contains($service, 'function deleteFortbildung('), 'Service deleteFortbildung()');
                assertTrue(str_contains($service, 'function isHistoricalFortbildung('), 'Service isHistoricalFortbildung()');
                assertTrue(str_contains($service, 'markFortbildungDeleted'), 'Soft-Delete nutzt markFortbildungDeleted');
                assertTrue(str_contains($service, "markFortbildungDeleted(\$wpPostId, gmdate('Y-m-d H:i:s'))"), 'deleted_at im MySQL-DATETIME-Format (gmdate(\'c\') wäre ISO-8601 -> SQLSTATE 22007)');
                assertTrue(str_contains($service, 'deleteAnmeldungenByFortbildungId'), 'Hart-Löschung entfernt Anmeldungen (PB-Daten)');
            });
        }
    }

    Z3IbfDeleteContractTest::run();
}
