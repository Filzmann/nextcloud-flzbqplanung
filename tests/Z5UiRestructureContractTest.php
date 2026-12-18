<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use OCA\FlzBqPlanning\Controller\ProposalController;
    use OCA\FlzBqPlanning\Domain\Scheduling\PlanningRules;
    use OCA\FlzBqPlanning\Exception\ConflictException;
    use OCA\FlzBqPlanning\Service\AuthorizationService;
    use OCA\FlzBqPlanning\Service\CalendarProposalService;
    use OCA\FlzBqPlanning\Service\PlanningSettingsService;
    use OCA\FlzBqPlanning\Service\RunService;
    use OCA\FlzBqPlanning\Domain\Scheduling\DateProposalService;

    /**
     * UI-Restrukturierung BQ-Planer:
     * - accept nur fuer Monate ohne vorhandenen BQ-Durchlauf (sonst 409),
     *   Idempotenz fuer exakt denselben Vorschlag bleibt erhalten (200 created=false).
     * - Jahresvorschau kennzeichnet Monate mit vorhandenem Run (runExists).
     * - Vorlagen-Tab: CurriculumTemplateStore::list() als Uebersicht aller Vorlagen.
     * - Template-Vertrag: Tabs Durchlaeufe|Vorlagen|Dozentinnen|IBF|Einstellungen,
     *   Default-Tab Durchlaeufe mit Uebersicht zuerst, Zuordnungen im Dozentinnen-Tab.
     */
    final class Z5UiRestructureContractTest {
        public static function run(): void {
            TestRunner::test('acceptProposal: Monat mit vorhandenem Run (anderer Start) -> ConflictException, idempotenter Fall bleibt created=false', static function (): void {
                $store = new ProposalControllerRunStore();
                $service = new RunService();
                // Vorhandener Run im selben Monat, aber anderer Starttermin
                $store->createRun(['label' => 'BQ 2026-09', 'startsOn' => '2026-09-18', 'endsOn' => '2026-09-28', 'capacity' => 10, 'createdBy' => 'a']);
                // Z45.1: 7 Kurstage ab Fr 04.09. enden am Fr 11.09.
                $proposal = ['startsOn' => '2026-09-04', 'endsOn' => '2026-09-11', 'courseDays' => [], 'rejectedCandidates' => []];
                $thrown = null;
                try {
                    $service->acceptProposal($store, $proposal, 10, new PlanningRules(), 'planner');
                } catch (ConflictException $error) {
                    $thrown = $error;
                }
                assertTrue($thrown instanceof ConflictException, '409-Grund: Monat bereits belegt');
                assertSame(1, count($store->runs()), 'kein weiterer Run angelegt');

                // Idempotenz: exakt derselbe Vorschlag (gleicher Start wie getaner Run) -> created=false, kein Konflikt
                $store2 = new ProposalControllerRunStore();
                $first = $service->acceptProposal($store2, $proposal, 10, new PlanningRules(), 'planner');
                assertTrue($first['created']);
                $second = $service->acceptProposal($store2, $proposal, 10, new PlanningRules(), 'planner');
                assertTrue(!$second['created'], 'gleicher Vorschlag bleibt idempotent (kein 409)');
                assertSame($first['run']['id'], $second['run']['id']);
            });

            TestRunner::test('RunService monthsWithRuns: map "JJJJ-MM" -> Run fuer UI-Markierung', static function (): void {
                $store = new ProposalControllerRunStore();
                $store->createRun(['label' => 'BQ 2026-09', 'startsOn' => '2026-09-18', 'endsOn' => '2026-09-28', 'capacity' => 10, 'createdBy' => 'a']);
                $store->createRun(['label' => 'BQ 2027-01', 'startsOn' => '2027-01-08', 'endsOn' => '2027-01-18', 'capacity' => 10, 'createdBy' => 'a']);
                $service = new RunService();
                $months = $service->monthsWithRuns($store);
                assertSame(['2026-09', '2027-01'], array_keys($months), 'Monats-Schluessel sortiert');
                assertSame('BQ 2026-09', $months['2026-09']['label']);
                assertTrue($service->runExistsForMonth($store, '2026-09-04'), 'Run im Monat vorhanden');
                assertTrue(!$service->runExistsForMonth($store, '2026-10-04'), 'Run im Oktober nicht vorhanden');
            });

            TestRunner::test('ProposalController accept: getaner Monat -> 409 mit klarem Fehler, kein neuer Run', static function (): void {
                $store = new ProposalControllerRunStore();
                // Manueller Run im September 2026 (anderer Start als der Vorschlag 2026-09-04)
                $store->createRun(['label' => 'BQ 2026-09', 'startsOn' => '2026-09-18', 'endsOn' => '2026-09-28', 'capacity' => 10, 'createdBy' => 'a']);
                $controller = new ProposalController(
                    new class implements \OCP\IRequest {},
                    new CalendarProposalService(new ControllerBlockedPeriodProvider(), new DateProposalService()),
                    new PlanningSettingsService(new ProposalControllerConfig()),
                    adminAuthorization(),
                    new ProposalControllerLogger(),
                    new RunService(),
                    $store,
                );
                $response = $controller->accept(2026, 9);
                assertSame(409, $response->status, 'Monat bereits mit BQ-Durchlauf belegt -> 409 Conflict');
                assertTrue(isset($response->data['error']) && $response->data['error'] !== '', 'klarer Fehlertext');
                assertSame(1, count($store->runs()), 'kein Doppel-Anlegen bei 409');

                // Idempotenz bleibt: derselbe Monat, aber der Run kam vom Vorschlag selbst (gleicher Start)
                $store2 = new ProposalControllerRunStore();
                $controller2 = new ProposalController(
                    new class implements \OCP\IRequest {},
                    new CalendarProposalService(new ControllerBlockedPeriodProvider(), new DateProposalService()),
                    new PlanningSettingsService(new ProposalControllerConfig()),
                    adminAuthorization(),
                    new ProposalControllerLogger(),
                    new RunService(),
                    $store2,
                );
                $first = $controller2->accept(2026, 9);
                assertSame(201, $first->status);
                $again = $controller2->accept(2026, 9);
                assertSame(200, $again->status, 'erneutes Accept desselben Vorschlags bleibt 200 idempotent');
                assertTrue(!$again->data['data']['created']);
            });

            TestRunner::test('ProposalController suggestYear: jeder Monat traegt runExists (Monat mit Run markiert)', static function (): void {
                $store = new ProposalControllerRunStore();
                $store->createRun(['label' => 'BQ 2026-09', 'startsOn' => '2026-09-18', 'endsOn' => '2026-09-28', 'capacity' => 10, 'createdBy' => 'a']);
                $controller = new ProposalController(
                    new class implements \OCP\IRequest {},
                    new CalendarProposalService(new ControllerBlockedPeriodProvider(), new DateProposalService()),
                    new PlanningSettingsService(new ProposalControllerConfig()),
                    adminAuthorization(),
                    new ProposalControllerLogger(),
                    new RunService(),
                    $store,
                );
                $response = $controller->suggestYear(2026);
                assertSame(200, $response->status);
                $months = $response->data['data'];
                assertSame(12, count($months));
                foreach ($months as $month) {
                    assertTrue(array_key_exists('runExists', $month), 'runExists je Monat vorhanden');
                }
                assertTrue($months[8]['runExists'] === true, 'September 2026 ist belegt');
                assertTrue($months[0]['runExists'] === false, 'Januar 2026 ist frei');
            });

            TestRunner::test('Vertrag: CurriculumTemplateStore::list() fuer Vorlagen-Uebersicht, ConflictException existiert', static function (): void {
                $root = dirname(__DIR__);
                assertTrue(interface_exists(\OCA\FlzBqPlanning\Contract\CurriculumTemplateStore::class), 'CurriculumTemplateStore existiert');
                assertTrue(method_exists(\OCA\FlzBqPlanning\Contract\CurriculumTemplateStore::class, 'list'), 'list() im Store-Vertrag');
                assertTrue(method_exists(\OCA\FlzBqPlanning\Repository\CurriculumTemplateRepository::class, 'list'), 'list() im Repository implementiert');
                assertTrue(class_exists(ConflictException::class), 'ConflictException fuer 409 vorhanden');

                $service = (string)file_get_contents($root . '/lib/Service/RunService.php');
                assertTrue(str_contains($service, 'function monthsWithRuns('), 'monthsWithRuns() im RunService');
                assertTrue(str_contains($service, 'function runExistsForMonth('), 'runExistsForMonth() im RunService');

                $controller = (string)file_get_contents($root . '/lib/Controller/ProposalController.php');
                assertTrue(str_contains($controller, 'ConflictException'), 'accept() mappt ConflictException auf 409');
                assertTrue(str_contains($controller, 'STATUS_CONFLICT') || str_contains($controller, '409'), 'HTTP 409 im Controller');
                assertTrue(str_contains($controller, 'runExists'), 'suggestYear() liefert runExists je Monat');
            });

            TestRunner::test('Template-Vertrag: Vorlagen-Tab, Default-Uebersicht Durchlaeufe, Zuordnungen im Dozentinnen-Tab, data-runs-months', static function (): void {
                $root = dirname(__DIR__);
                $template = (string)file_get_contents($root . '/templates/index.php');

                // Tabs: tab/panel-Paare mit korrekten ARIA-Attributen
                // Z29: initialer Tab kommt serverseitig aus $activeTab (Default runs) — dynamisch gerendert
                $tabValues = ['runs' => 'runs', 'templates' => 'vorlagen', 'lecturers' => 'lecturers', 'ibf' => 'ibf', 'settings' => 'settings'];
                foreach ($tabValues as $tab => $value) {
                    $needle = '$activeTab === ' . "'" . $value . "'" . ' ? ' . "'true'" . ' : ' . "'false'";
                    assertTrue(str_contains($template, $needle), "Tab {$tab}: aria-selected dynamisch aus \$activeTab");
                    assertTrue((bool)preg_match('/id="bq-panel-' . $tab . '"[^>]*\$activeTab !== ' . preg_quote("'" . $value . "'", '/') . '/s', $template), "Panel {$tab}: hidden dynamisch aus \$activeTab");
                }

                // Zentrale Ansicht: Uebersicht der Durchlaeufe VOR den Planungsformularen im Runs-Panel
                $posRunsPanel = strpos($template, 'id="bq-panel-runs"');
                $posRunsTitle = strpos($template, 'id="bq-year-overview"'); // Z39: integrierte Jahresübersicht
                // Z36.1: Monat-vorschlagen-Panel entfaellt; Vorschlag-Button sitzt im Anlageformular (data-proposal-create)
                $posProposalForm = strpos($template, 'data-proposal-create');
                assertTrue($posRunsPanel !== false && $posRunsTitle !== false && $posProposalForm !== false);
                assertTrue($posRunsTitle < $posProposalForm, 'Durchlauf-Uebersicht steht vor dem Anlageformular mit Vorschlag-Button');

                // Curriculum-Vorlage liegt im Vorlagen-Panel, nicht mehr im Runs-Panel
                $posTemplatesPanel = strpos($template, 'id="bq-panel-templates"');
                $posCurriculumForm = strpos($template, 'data-curriculum-template-form');
                assertTrue($posTemplatesPanel !== false && $posCurriculumForm !== false);
                assertTrue($posCurriculumForm > $posTemplatesPanel, 'Curriculum-Formular liegt im Vorlagen-Panel');
                $posLecturersPanel = strpos($template, 'id="bq-panel-lecturers"');
                assertTrue($posCurriculumForm < $posLecturersPanel, 'Curriculum-Formular liegt nicht mehr nach dem Runs-Panel (Dozentinnen)');

                // Vorlagen-Uebersicht: Liste aller Vorlagen mit Bezeichnung/Version/Modulanzahl
                assertTrue(str_contains($template, 'bq-template-select'), 'Vorlagen-Dropdown im Template verankert (Z17: statt Tabelle)');

                // Z53: keine Zuordnungstabelle mehr — stattdessen Dozentinnen-Uebersicht mit BQ-Status im Lecturers-Panel
                $posAssignments = strpos($template, 'bq-lecturer-assignments');
                assertTrue($posAssignments === false, 'Z53: Zuordnungstabelle (bq-lecturer-assignments) entfernt');
                $posOverview = strpos($template, 'data-lecturer-overview');
                assertTrue($posOverview !== false && $posOverview > $posLecturersPanel, 'Z53: Dozentinnen-Uebersicht (data-lecturer-overview) im Dozentinnen-Tab');

                // Runs-Panel traegt die belegten Monate fuer clientseitiges Deaktivieren
                assertTrue((bool)preg_match('/id="bq-panel-runs"[\s\S]{0,200}?data-runs-months=/', $template), 'data-runs-months am Runs-Panel');
            });
        }
    }

    Z5UiRestructureContractTest::run();
}
