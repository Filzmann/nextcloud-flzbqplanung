<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use OCA\FlzBqPlanning\Contract\BlockedPeriodProvider;
use OCA\FlzBqPlanning\Controller\ProposalController;
use OCA\FlzBqPlanning\Domain\Scheduling\BlockedCalendar;
use OCA\FlzBqPlanning\Domain\Scheduling\CalendarCoverage;
use OCA\FlzBqPlanning\Domain\Scheduling\DateProposalService;
use OCA\FlzBqPlanning\Service\CalendarProposalService;
use OCA\FlzBqPlanning\Service\RunService;
use OCA\FlzBqPlanning\Service\PlanningSettingsService;
use OCA\FlzBqPlanning\Service\AuthorizationService;
use OCP\IAppConfig;
use OCP\IRequest;
use Psr\Log\LoggerInterface;

final class ControllerBlockedPeriodProvider implements BlockedPeriodProvider {
    public bool $fail = false;
    public int $calls = 0;

    public function forProposalMonth(int $year, int $month, array $bridgeDays): CalendarCoverage {
        $this->calls++;
        if ($this->fail) {
            throw new \RuntimeException('synthetischer unerwarteter Fehler');
        }
        return new CalendarCoverage('current', true, true, new BlockedCalendar([]));
    }
}

final class ProposalControllerConfig implements IAppConfig {
    public function getValueInt(string $appId, string $key, int $default): int {
        // Z22: Szenario fix auf 7 Kurstage pinnen, unabhaengig vom Service-Default (aktuell 10).
        if ($key === 'workday_count') return 7;
        return $default;
    }
    public function getValueString(string $appId, string $key, string $default): string { return $default; }
    public function setValueInt(string $appId, string $key, int $value): void {}
    public function setValueString(string $appId, string $key, string $value): void {}
}


/** Minimaler RunStore fuer Accept-Tests (ohne Persistenz). */
final class ProposalControllerRunStore implements \OCA\FlzBqPlanning\Contract\RunStore {
    /** @var array<int,array<string,mixed>> */
    public array $runRows = [];
    private int $nextId = 1;
    public function createRun(array $run): int {
        $id = $this->nextId++;
        $this->runRows[$id] = $run + ['id' => $id, 'status' => 'draft', 'version' => 1, 'modules' => []];
        return $id;
    }
    public function updateRun(int $runId, array $run, int $expectedVersion, string $actorUid): array {
        $this->runRows[$runId] = array_merge($this->runRows[$runId], $run);
        return $this->runRows[$runId];
    }
    public function runs(): array { return array_values($this->runRows); }
    public function run(int $runId): array { return $this->runRows[$runId]; }
    public function addModule(int $runId, array $module, int $expectedVersion, string $actorUid): int { return 0; }
    public function updateModule(int $runId, int $moduleId, array $module, int $expectedRunVersion, int $expectedModuleVersion, string $actorUid): array { return []; }
    public function modules(int $runId): array { return []; }
    public function reorderModules(int $runId, array $orderedModuleIds, int $expectedVersion, string $actorUid): array { return []; }
    public function placeModule(
        int $runId,
        int $moduleId,
        ?int $dayIndex,
        string $date,
        string $startsAt,
        string $endsAt,
        int $expectedRunVersion,
        int $expectedModuleVersion,
        string $actorUid,
    ): array { return []; }

    public function changeStatus(int $runId, string $from, string $to, int $expectedVersion, string $actorUid): array {
        $this->runRows[$runId]['status'] = $to;
        return $this->runRows[$runId];
    }
    public function assignTemplate(
        int $runId,
        ?int $templateId,
        int $templateVersion,
        array $modules,
        int $expectedVersion,
        string $actorUid,
    ): array { return $this->runRows[$runId]; }
    public function deleteModule(int $runId, int $moduleId, int $expectedRunVersion, string $actorUid): array { return $this->runRows[$runId]; }
    public function deleteRun(int $runId, bool $archive, string $actorUid): array { return ['mode' => $archive ? 'archived' : 'deleted', 'changed' => true]; }
    public function runIncludingArchived(int $runId): ?array { return $this->runRows[$runId] ?? null; }
}

final class ProposalControllerLogger implements LoggerInterface {
    public array $errors = [];
    public function warning(string $message, array $context = []): void {}
    public function error(string $message, array $context = []): void { $this->errors[] = [$message, $context]; }
}

TestRunner::test('proposal controller returns checked data validation errors and safe unexpected failures', static function (): void {
    $provider = new ControllerBlockedPeriodProvider();
    $logger = new ProposalControllerLogger();
    $controller = new ProposalController(
        new class implements IRequest {
                public function getParam(string $key, mixed $default = null): mixed { return $default; }
            },
        new CalendarProposalService($provider, new DateProposalService()),
        new PlanningSettingsService(new ProposalControllerConfig()),
        adminAuthorization(),
        $logger,
        new RunService(),
        new ProposalControllerRunStore(),
    );

    $success = $controller->suggest(2026, 9);
    assertSame(200, $success->status);
    assertSame('2026-09-04', $success->data['data']['proposal']['startsOn']);
    assertSame(true, $success->data['data']['calendar']['complete']);

    $invalid = $controller->suggest(2026, 13);
    assertSame(422, $invalid->status);
    assertTrue(isset($invalid->data['error']));

    $provider->fail = true;
    $failed = $controller->suggest(2026, 9);
    assertSame(500, $failed->status);
    assertSame('Der BQ-Terminvorschlag konnte nicht erstellt werden.', $failed->data['error']);
    assertTrue($logger->errors !== []);
});

TestRunner::test('proposal controller exposes a complete annual planning overview', static function (): void {
    $provider = new ControllerBlockedPeriodProvider();
    $controller = new ProposalController(
        new class implements IRequest {
                public function getParam(string $key, mixed $default = null): mixed { return $default; }
            },
        new CalendarProposalService($provider, new DateProposalService()),
        new PlanningSettingsService(new ProposalControllerConfig()),
        adminAuthorization(),
        new ProposalControllerLogger(),
        new RunService(),
        new ProposalControllerRunStore(),
    );

    $success = $controller->suggestYear(2026);
    assertSame(200, $success->status);
    assertSame(12, count($success->data['data']));
    assertSame(1, $success->data['data'][0]['month']);
    assertSame(12, $success->data['data'][11]['month']);

    $invalid = $controller->suggestYear(1999);
    assertSame(422, $invalid->status);
});

TestRunner::test('proposal controller returns 403 before calendar access for an unassigned user', static function (): void {
    $provider = new ControllerBlockedPeriodProvider();
    $authorization = new AuthorizationService(
        new FrameworkSession(new FrameworkUser('user-a')),
        new FrameworkGroups(false),
        new FrameworkConfig(),
    );
    $controller = new ProposalController(
        new class implements IRequest {
                public function getParam(string $key, mixed $default = null): mixed { return $default; }
            },
        new CalendarProposalService($provider, new DateProposalService()),
        new PlanningSettingsService(new ProposalControllerConfig()),
        $authorization,
        new ProposalControllerLogger(),
        new RunService(),
        new ProposalControllerRunStore(),
    );

    $denied = $controller->suggest(2026, 9);
    assertSame(403, $denied->status);
    assertSame(0, $provider->calls);
});
