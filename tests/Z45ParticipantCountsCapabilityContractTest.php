<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use OCA\FlzBqPlanning\Contract\ParticipantCountsSource;
use OCA\FlzBqPlanning\Controller\ProposalController;
use OCA\FlzBqPlanning\Domain\Scheduling\DateProposalService;
use OCA\FlzBqPlanning\Service\CalendarProposalService;
use OCA\FlzBqPlanning\Service\ParticipantCountsReader;
use OCA\FlzBqPlanning\Service\PlanningSettingsService;
use OCA\FlzBqPlanning\Service\RunService;

/**
 * Z45.4 (Consumer-Seite des Capability-Vertrags ibf-participant-counts-v1):
 * flzibf veröffentlicht als OCP-Capability nur Aggregate
 * (['flzibf' => ['ibf_participant_counts' => ['contract' => 'ibf-participant-counts-v1',
 * 'counts' => [<fortbildungTitle> => <int>]]]]); der BQ-Planer konsumiert
 * fail-closed über den DI-registrierten CapabilitiesManager (NC 35: keine
 * öffentliche OCP-Reader-Schnittstelle, siehe SuiteMenuReader). App/Capability
 * fehlt oder ist fehlerhaft => participants 0 (gültiger Standalone-Zustand).
 * Keine personenbezogenen Daten dürfen über den Vertrag fließen.
 */

/** Stub-Quelle mit festem Aggregat (für Controller-Tests ohne CapabilitiesManager). */
final class Z45StubParticipantCountsReader implements ParticipantCountsSource {
    /** @param array<string,int> $counts */
    public function __construct(private array $counts = []) {}

    public function countsByTitle(): array {
        return $this->counts;
    }

    public function countForTitle(string $fortbildungTitle): int {
        return $this->counts[$fortbildungTitle] ?? 0;
    }
}

/** Provider-Payload exakt wie vom flzibf-Provider veröffentlicht. */
function z45ProviderCapabilities(array $counts): array {
    return [
        'flzibf' => [
            'ibf_participant_counts' => [
                'contract' => 'ibf-participant-counts-v1',
                'counts' => $counts,
            ],
        ],
    ];
}

/** CapabilitiesManager-Stub (optionally throwing); OC\CapabilitiesManager wird von frueher geladenen Testdateien gestubbt. */
function z45CapabilitiesManager(array $capabilities, bool $throws = false): \OC\CapabilitiesManager {
    return new class($capabilities, $throws) extends \OC\CapabilitiesManager {
        public function __construct(private array $capabilities, private bool $throws) {}
        public function getCapabilities(bool $public = false, bool $initialState = false): array {
            if ($this->throws) {
                throw new \RuntimeException('capabilities broken');
            }
            return $this->capabilities;
        }
    };
}

TestRunner::test('Z45.4a: Reader liest Aggregate aus der flzibf-Capability (Vertrag ibf-participant-counts-v1)', static function (): void {
    $reader = new ParticipantCountsReader(z45CapabilitiesManager(z45ProviderCapabilities(['BQ 2026-09' => 3, 'BQ 2026-10' => 7])));
    assertSame(['BQ 2026-09' => 3, 'BQ 2026-10' => 7], $reader->countsByTitle());
    assertSame(3, $reader->countForTitle('BQ 2026-09'));
    assertSame(7, $reader->countForTitle('BQ 2026-10'));
    assertSame(0, $reader->countForTitle('BQ 2099-01'), 'unbekannter Titel liefert 0');
});

TestRunner::test('Z45.4b: fehlende App/Capability oder null-Manager => 0 (fail-closed, Standalone gueltig)', static function (): void {
    $withoutFlzibf = new ParticipantCountsReader(z45CapabilitiesManager(['orgsuite' => ['menu_enabled' => true]]));
    assertSame([], $withoutFlzibf->countsByTitle());
    assertSame(0, $withoutFlzibf->countForTitle('BQ 2026-09'));

    $empty = new ParticipantCountsReader(z45CapabilitiesManager([]));
    assertSame(0, $empty->countForTitle('BQ 2026-09'));

    $noManager = new ParticipantCountsReader(null);
    assertSame(0, $noManager->countForTitle('BQ 2026-09'), 'Ohne CapabilitiesManager (z. B. DI-Fehler) fail-closed auf 0');
});

TestRunner::test('Z45.4c: manipulierte/malformierte Payload wird verworfen bzw. bereinigt', static function (): void {
    // Falsche Vertrags-Version => nicht konsumieren.
    $wrongContract = new ParticipantCountsReader(z45CapabilitiesManager([
        'flzibf' => ['ibf_participant_counts' => ['contract' => 'ibf-participant-counts-v2', 'counts' => ['BQ 2026-09' => 99]]],
    ]));
    assertSame(0, $wrongContract->countForTitle('BQ 2026-09'), 'unbekannte Vertragsversion darf nicht konsumiert werden');

    // counts kein Array => 0.
    $noCounts = new ParticipantCountsReader(z45CapabilitiesManager([
        'flzibf' => ['ibf_participant_counts' => ['contract' => 'ibf-participant-counts-v1', 'counts' => 'yes']],
    ]));
    assertSame([], $noCounts->countsByTitle());

    // Ungültige Einträge (nicht int/negativ/nicht string) werden verworfen.
    $dirty = new ParticipantCountsReader(z45CapabilitiesManager(z45ProviderCapabilities(['BQ 2026-09' => 3, 'BQ X' => -1, 42 => 5, 'BQ Y' => '5'])));
    assertSame(['BQ 2026-09' => 3], $dirty->countsByTitle(), 'nur string=>positive-int Einträge sind gültig');
});

TestRunner::test('Z45.4d: CapabilitiesManager wirft => fail-closed 0, kein Fallback auf andere Quellen', static function (): void {
    $broken = new ParticipantCountsReader(z45CapabilitiesManager([], true));
    assertSame([], $broken->countsByTitle());
    assertSame(0, $broken->countForTitle('BQ 2026-09'));
});

TestRunner::test('Z45.4e: Vertrag liefert nur Aggregate — zusätzliche Payload-Schlüssel (z. B. Anmeldungslisten) werden ignoriert', static function (): void {
    $payload = z45ProviderCapabilities(['BQ 2026-09' => 2]);
    // Ein manipulierter Provider, der zusätzlich personenbezogene Daten sendet:
    $payload['flzibf']['ibf_participant_counts']['anmeldungen'] = [['name' => 'Erika Mustermann', 'email' => 'erika@example.invalid']];
    $reader = new ParticipantCountsReader(z45CapabilitiesManager($payload));
    assertSame(['BQ 2026-09' => 2], $reader->countsByTitle(), 'nur counts werden konsumiert; PB-Daten im Payload werden ignoriert');
    assertSame(2, $reader->countForTitle('BQ 2026-09'));
});

TestRunner::test('Z45.4f: ProposalController suggestYear löst participants über den Capability-Consumer (nicht über fremde Tabellen)', static function (): void {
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
    assertSame(3, $response->data['data'][8]['run']['participants'], 'participants kommt aus der flzibf-Capability');
    assertSame(10, $response->data['data'][8]['run']['capacity']);

    // Ohne Provider (Standalone) => participants 0.
    $store2 = new ProposalControllerRunStore();
    $store2->createRun(['label' => 'BQ 2026-09', 'startsOn' => '2026-09-11', 'endsOn' => '2026-09-18', 'capacity' => 10, 'createdBy' => 'a']);
    $standalone = new ProposalController(
        new class implements \OCP\IRequest {},
        new CalendarProposalService(new ControllerBlockedPeriodProvider(), new DateProposalService()),
        new PlanningSettingsService(new ProposalControllerConfig()),
        adminAuthorization(),
        new ProposalControllerLogger(),
        new RunService(),
        $store2,
    );
    $response2 = $standalone->suggestYear(2026);
    assertSame(0, $response2->data['data'][8]['run']['participants'], 'fehlender Provider ist gültiger Standalone-Zustand (participants 0)');
});

TestRunner::test('Z45.4g: Controller-Quelltext konsumiert ausschließlich den Capability-Reader (kein IBF-Repository, keine Fremdtabelle)', static function (): void {
    $src = (string)file_get_contents(dirname(__DIR__) . '/lib/Controller/ProposalController.php');
    assertTrue(str_contains($src, 'ParticipantCountsSource'), 'ProposalController muss den Capability-Consumer nutzen');
    assertTrue(!str_contains($src, 'IbfSyncRepository'), 'ProposalController darf keinen direkten IBF-Repository-Zugriff mehr haben');
    $app = (string)file_get_contents(dirname(__DIR__) . '/lib/AppInfo/Application.php');
    assertTrue(str_contains($app, 'ParticipantCountsReader'), 'Application muss den Reader als Service registrieren (DI mit CapabilitiesManager)');
});
