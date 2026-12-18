<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use OCA\FlzBqPlanning\Controller\ProposalController;
    use OCA\FlzBqPlanning\Domain\Scheduling\BlockedCalendar;
    use OCA\FlzBqPlanning\Domain\Scheduling\CalendarCoverage;
    use OCA\FlzBqPlanning\Domain\Scheduling\DateProposalService;
    use OCA\FlzBqPlanning\Domain\Scheduling\PlanningRules;
    use OCA\FlzBqPlanning\Service\AuthorizationService;
    use OCA\FlzBqPlanning\Service\CalendarProposalService;
    use OCA\FlzBqPlanning\Service\PlanningSettingsService;
    use OCA\FlzBqPlanning\Service\RunService;

    /**
     * POST /api/proposals/{year}/{month}/accept (Vorschlag uebernehmen) +
     * automatische BQ-Bezeichnung "BQ JJJJ-MM" mit Kollisions-Hochzaehlen.
     */
    final class Z4ProposalAcceptContractTest {
        public static function run(): void {
            TestRunner::test('RunService generateLabel: Schema "BQ JJJJ-MM" aus Startdatum, Kollision zaehlt hoch', static function (): void {
                $store = new ProposalControllerRunStore();
                $service = new RunService();
                assertSame('BQ 2026-09', $service->generateLabel($store, '2026-09-11'), 'Basis-Schema');
                assertSame('BQ 2027-01', $service->generateLabel($store, '2027-01-08'), 'Monat zweistellig');
                // Kollision: vorhandene Labels simulieren
                $store->createRun(['label' => 'BQ 2026-09', 'startsOn' => '2026-09-04', 'endsOn' => '2026-09-14', 'capacity' => 10, 'createdBy' => 'a']);
                assertSame('BQ 2026-09-2', $service->generateLabel($store, '2026-09-11'), 'erste Kollision -> -2');
                $store->createRun(['label' => 'BQ 2026-09-2', 'startsOn' => '2026-09-18', 'endsOn' => '2026-09-28', 'capacity' => 10, 'createdBy' => 'a']);
                assertSame('BQ 2026-09-3', $service->generateLabel($store, '2026-09-25'), 'zweite Kollision -> -3');
            });

            TestRunner::test('RunService createRun generiert die Bezeichnung serverseitig (Uebergabe-Label wird ignoriert)', static function (): void {
                $store = new ProposalControllerRunStore();
                $service = new RunService();
                $id = $service->createRun($store, 'Manuell XYZ', '2026-09-11', '2026-09-18', 10, new PlanningRules(), 'planner');
                assertSame('BQ 2026-09', $store->runRows[$id]['label'], 'Label kommt aus dem Startdatum, nicht aus dem Request');
                $id2 = $service->createRun($store, '', '2026-09-11', '2026-09-18', 8, new PlanningRules(), 'planner');
                assertSame('BQ 2026-09-2', $store->runRows[$id2]['label'], 'Kollision wird hochgezaehlt');
            });

            TestRunner::test('acceptProposal legt Run mit Vorschlags-Daten an und ist idempotent (kein Doppel-Anlegen)', static function (): void {
                $store = new ProposalControllerRunStore();
                $service = new RunService();
                // Z45.1: 7 Kurstage ab Fr 04.09. enden am Fr 11.09. (Sa 05.09. zählt, So 06./13. nicht)
                $proposal = ['startsOn' => '2026-09-04', 'endsOn' => '2026-09-11', 'courseDays' => [], 'rejectedCandidates' => []];
                $first = $service->acceptProposal($store, $proposal, 10, new PlanningRules(), 'planner');
                assertTrue($first['created']);
                assertSame('2026-09-04', $first['run']['startsOn'], 'Startdatum des Vorschlags');
                assertSame('2026-09-11', $first['run']['endsOn']);
                assertSame(10, $first['run']['capacity'], 'Kapazitaet aus den Settings');
                assertSame('BQ 2026-09', $first['run']['label'], 'auto-generierte Bezeichnung');
                $second = $service->acceptProposal($store, $proposal, 10, new PlanningRules(), 'planner');
                assertTrue(!$second['created'], 'erneute Uebernahme legt nichts neu an');
                assertSame($first['run']['id'], $second['run']['id'], 'derselbe Run wird zurueckgegeben');
                assertSame(1, count($store->runs()), 'kein Doppel-Anlegen bei Doppelklick');
            });

            TestRunner::test('ProposalController accept: 201 mit neuem Run, Wiederholung 200 idempotent, 403 ohne planning, 422 ohne Vorschlag', static function (): void {
                $provider = new ControllerBlockedPeriodProvider();
                $store = new ProposalControllerRunStore();
                $mk = static fn (?AuthorizationService $auth = null): ProposalController => new ProposalController(
                    new class implements \OCP\IRequest {},
                    new CalendarProposalService($provider, new DateProposalService()),
                    new PlanningSettingsService(new ProposalControllerConfig()),
                    $auth ?? adminAuthorization(),
                    new ProposalControllerLogger(),
                    new RunService(),
                    $store,
                );

                $controller = $mk();
                $created = $controller->accept(2026, 9);
                assertSame(201, $created->status, 'erstes Anlegen -> 201');
                assertSame('2026-09-04', $created->data['data']['run']['startsOn']);
                assertSame('2026-09-11', $created->data['data']['run']['endsOn']);
                assertSame('BQ 2026-09', $created->data['data']['run']['label']);
                assertTrue($created->data['data']['created']);

                $again = $controller->accept(2026, 9);
                assertSame(200, $again->status, 'erneutes Anlegen -> 200');
                assertTrue(!$again->data['data']['created']);
                assertSame($created->data['data']['run']['id'], $again->data['data']['run']['id']);
                assertSame(1, count($store->runs()), 'idempotent: nur ein Run');

                // deny by default: ohne Planungs-Capability 403 und kein Run
                $denied = $mk(new AuthorizationService(
                    new FrameworkSession(new FrameworkUser('user-a')),
                    new FrameworkGroups(false),
                    new FrameworkConfig(),
                ));
                $before = count($store->runs());
                $response = $denied->accept(2026, 10);
                assertSame(403, $response->status);
                assertSame($before, count($store->runs()), 'bei 403 wird nichts angelegt');

                // Kein Vorschlag (Kalender nicht nutzbar) -> 422 mit begruendetem Fehler
                $unavailable = new class implements \OCA\FlzBqPlanning\Contract\BlockedPeriodProvider {
                    public function forProposalMonth(int $year, int $month, array $bridgeDays): CalendarCoverage {
                        return new CalendarCoverage('unavailable', false, false, new BlockedCalendar([]));
                    }
                };
                $noProposal = new ProposalController(
                    new class implements \OCP\IRequest {},
                    new CalendarProposalService($unavailable, new DateProposalService()),
                    new PlanningSettingsService(new ProposalControllerConfig()),
                    adminAuthorization(),
                    new ProposalControllerLogger(),
                    new RunService(),
                    $store,
                );
                $res = $noProposal->accept(2026, 9);
                assertSame(422, $res->status);
                assertTrue(isset($res->data['error']));
            });

            TestRunner::test('Vertrag: Route registriert, CSRF aktiv (kein NoCSRFRequired), Planungs-Capability, Idempotenz im Service', static function (): void {
                $root = dirname(__DIR__);
                $routes = (string)file_get_contents($root . '/appinfo/routes.php');
                assertTrue(str_contains($routes, "'proposal#accept'"), 'Route proposal#accept registriert');
                assertTrue(str_contains($routes, "'/api/proposals/{year}/{month}/accept'"), 'URL mit year/month');
                assertTrue(str_contains($routes, "'verb' => 'POST'"), 'HTTP POST');

                $controller = (string)file_get_contents($root . '/lib/Controller/ProposalController.php');
                $posMethod = strpos($controller, 'function accept(');
                assertTrue($posMethod !== false, 'accept() vorhanden');
                $posAttr = strrpos(substr($controller, 0, $posMethod), '#[NoAdminRequired]');
                assertTrue($posAttr !== false, 'NoAdminRequired Attribut direkt vor accept()');
                assertTrue(strpos(substr($controller, $posAttr, $posMethod - $posAttr), 'NoCSRFRequired') === false, 'accept() ist CSRF-geschuetzt (kein NoCSRFRequired)');
                assertTrue(str_contains($controller, 'AuthorizationService::PLANNING'), 'deny by default via Planungs-Capability');

                $service = (string)file_get_contents($root . '/lib/Service/RunService.php');
                assertTrue(str_contains($service, 'function generateLabel('), 'generateLabel() kanonisch im RunService');
                assertTrue(str_contains($service, "'BQ ' . \$date->format('Y') . '-' . \$date->format('m')"), 'Schema BQ JJJJ-MM');
                assertTrue(str_contains($service, 'function acceptProposal('), 'acceptProposal() idempotent im Service');
            });
        }
    }

    Z4ProposalAcceptContractTest::run();
}
