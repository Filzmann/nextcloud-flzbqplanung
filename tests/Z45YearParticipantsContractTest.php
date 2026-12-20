<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use OCA\FlzBqPlanning\Contract\ParticipantCountsSource;
use OCA\FlzBqPlanning\Controller\ProposalController;
use OCA\FlzBqPlanning\Service\ParticipantCountsReader;
use OCA\FlzBqPlanning\Domain\Scheduling\DateProposalService;
use OCA\FlzBqPlanning\Service\CalendarProposalService;
use OCA\FlzBqPlanning\Service\PlanningSettingsService;
use OCA\FlzBqPlanning\Service\RunService;

TestRunner::test('Z45.3a: suggestYear liefert participants (Aggregate aus flzibf-Capability) pro Run', static function (): void {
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
        new Z45StubParticipantCountsReader(['BQ 2026-09' => 3]),
    );
    $response = $controller->suggestYear(2026);
    assertSame(200, $response->status);
    $months = $response->data['data'];
    assertSame(3, $months[8]['run']['participants'], 'September-Run: 3 aktive Anmeldungen erwartet (flzibf-Capability)');
    assertSame(10, $months[8]['run']['capacity']);
    assertSame(null, $months[0]['run'], 'Januar hat keinen Run');
});

TestRunner::test('Z45.3b: ohne Provider (flzibf nicht installiert) liefert suggestYear participants = 0 (fail-closed, Standalone gueltig)', static function (): void {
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

TestRunner::test('Z45.3c: Vertrag — ParticipantCountsReader (ibf-participant-counts-v1) und Teilnehmer-Spalte im Template', static function (): void {
    $root = dirname(__DIR__);
    assertTrue(method_exists(ParticipantCountsReader::class, 'countForTitle'), 'countForTitle fehlt im ParticipantCountsReader');
    assertTrue(method_exists(ParticipantCountsReader::class, 'countsByTitle'), 'countsByTitle fehlt im ParticipantCountsReader');
    assertSame('ibf-participant-counts-v1', ParticipantCountsReader::CONTRACT, 'Vertragsname muss stabil bleiben');
    assertSame('flzibf', ParticipantCountsReader::PROVIDER_APP_ID, 'Provider-App-ID muss flzibf sein');
    $tpl = (string)flz_bq_template_source();
    assertTrue((bool)preg_match('/<th><\?php p\(\$l->t\(\'Teilnehmer\'\)\); \?><\/th>/', $tpl), 'Jahrestabelle braucht Teilnehmer-Spalte (th)');
    $js = (string)file_get_contents($root . '/js/main.js');
    assertTrue(str_contains($js, 'teilnehmerCell.dataset.yearTeilnehmer'), 'Run-Zeile rendert Teilnehmer-Zelle mit data-year-teilnehmer');
    assertTrue((bool)preg_match('/run\.participants \|\| 0\)\}\/\$\{Number\(run\.capacity/', $js), 'Teilnehmer-Zelle zeigt "x/y" (participants/capacity)');
    assertTrue(!str_contains($js, '· ${run.status} · ${run.capacity}/10'), 'Run-Zeile darf Status/Kapazitaet nicht mehr in der Vorschlags-Spalte fuehren');
});
