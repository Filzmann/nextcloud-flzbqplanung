<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use OCA\FlzBqPlanning\Controller\ProposalController;
use OCA\FlzBqPlanning\Repository\IbfSyncRepository;
use OCA\FlzBqPlanning\Domain\Scheduling\DateProposalService;
use OCA\FlzBqPlanning\Service\CalendarProposalService;
use OCA\FlzBqPlanning\Service\PlanningSettingsService;
use OCA\FlzBqPlanning\Service\RunService;

/** Z45.3: Stub ohne DB — zaehlt Anmeldungen anhand des Fortbildungstitels. */
final class Z45StubIbfSyncRepository extends IbfSyncRepository {
    public function __construct() {
    }

    public function countAnmeldungenByTitle(string $fortbildungTitle): int {
        return $fortbildungTitle === 'BQ 2026-09' ? 3 : 0;
    }
}

TestRunner::test('Z45.3a: suggestYear liefert participants (aktive Anmeldungen) pro Run', static function (): void {
    $store = new ProposalControllerRunStore();
    $store->createRun(['label' => 'BQ 2026-09', 'startsOn' => '2026-09-11', 'endsOn' => '2026-09-18', 'capacity' => 10, 'createdBy' => 'a']);
    $controller = new ProposalController(
        new class implements \OCP\IRequest {},
        new CalendarProposalService(new ControllerBlockedPeriodProvider(), new DateProposalService()),
        new PlanningSettingsService(new ProposalControllerConfig()),
        adminAuthorization(),
        new ProposalControllerLogger(),
        new RunService(),
        $store,
        null,
        new Z45StubIbfSyncRepository(),
    );
    $response = $controller->suggestYear(2026);
    assertSame(200, $response->status);
    $months = $response->data['data'];
    assertSame(3, $months[8]['run']['participants'], 'September-Run: 3 aktive Anmeldungen erwartet');
    assertSame(10, $months[8]['run']['capacity']);
    assertSame(null, $months[0]['run'], 'Januar hat keinen Run');
});

TestRunner::test('Z45.3b: ohne IBF-Sync-Repository liefert suggestYear participants = 0 (abwaertskompatibel)', static function (): void {
    $store = new ProposalControllerRunStore();
    $store->createRun(['label' => 'BQ 2026-09', 'startsOn' => '2026-09-11', 'endsOn' => '2026-09-18', 'capacity' => 10, 'createdBy' => 'a']);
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
    assertSame(0, $response->data['data'][8]['run']['participants']);
});

TestRunner::test('Z45.3c: Vertrag — IbfSyncRepository::countAnmeldungenByTitle und Teilnehmer-Spalte im Template', static function (): void {
    $root = dirname(__DIR__);
    assertTrue(method_exists(IbfSyncRepository::class, 'countAnmeldungenByTitle'), 'countAnmeldungenByTitle fehlt im IbfSyncRepository');
    $tpl = (string)file_get_contents($root . '/templates/index.php');
    assertTrue((bool)preg_match('/<th><\?php p\(\$l->t\(\'Teilnehmer\'\)\); \?><\/th>/', $tpl), 'Jahrestabelle braucht Teilnehmer-Spalte (th)');
    $js = (string)file_get_contents($root . '/js/main.js');
    assertTrue(str_contains($js, 'teilnehmerCell.dataset.yearTeilnehmer'), 'Run-Zeile rendert Teilnehmer-Zelle mit data-year-teilnehmer');
    assertTrue((bool)preg_match('/run\.participants \|\| 0\)\}\/\$\{Number\(run\.capacity/', $js), 'Teilnehmer-Zelle zeigt "x/y" (participants/capacity)');
    assertTrue(!str_contains($js, '· ${run.status} · ${run.capacity}/10'), 'Run-Zeile darf Status/Kapazitaet nicht mehr in der Vorschlags-Spalte fuehren');
});
