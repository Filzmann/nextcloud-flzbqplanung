<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use FlzBqPlanning\Tests\Support\InMemoryDatabase;
use OCA\FlzBqPlanning\Controller\RunController;
use OCA\FlzBqPlanning\Repository\RunRepository;
use OCA\FlzBqPlanning\Repository\CurriculumTemplateRepository;
use OCA\FlzBqPlanning\Service\AuthorizationService;
use OCA\FlzBqPlanning\Service\PlanningSettingsService;
use OCA\FlzBqPlanning\Service\RunService;
use OCP\IAppConfig;
use OCP\IGroup;
use OCP\IGroupManager;
use OCP\IRequest;

final class RunControllerConfig implements IAppConfig {
    /** @var array<string,int|string> */
    public array $values = [];
    public function getValueInt(string $appId, string $key, int $default): int {
        return (int)($this->values[$key] ?? $default);
    }
    public function getValueString(string $appId, string $key, string $default): string {
        return (string)($this->values[$key] ?? $default);
    }
    public function setValueInt(string $appId, string $key, int $value): void { $this->values[$key] = $value; }
    public function setValueString(string $appId, string $key, string $value): void { $this->values[$key] = $value; }
}

final class RunReadGroups implements IGroupManager {
    public function isAdmin(string $uid): bool { return false; }
    public function isInGroup(string $uid, string $gid): bool {
        return $uid === 'deputy-a' && $gid === 'flz-StvPDL';
    }
    public function get(string $gid): ?IGroup {
        return in_array($gid, ['flz-StvPDL', 'flz-PDL', 'flz-PFK'], true)
            ? new class implements IGroup {}
            : null;
    }
}

/** @return array{0:RunController,1:InMemoryDatabase,2:ProposalControllerLogger} */
function runControllerFixture(?AuthorizationService $authorization = null): array {
    $database = new InMemoryDatabase();
    $config = new RunControllerConfig();
    $logger = new ProposalControllerLogger();
    (new CurriculumTemplateRepository($database, new RepositoryClock(), new RunControllerConfig()))->save('Basisqualifizierung', [
        ['moduleKey' => 'grundlagen', 'title' => 'Grundlagen', 'minutes' => 120],
    ], 0, 'planner-a');
    return [
        new RunController(
            new class implements IRequest {
                public function getParam(string $key, mixed $default = null): mixed { return $default; }
            },
            new RunRepository(
                $database,
                new RepositoryClock(),
                new CurriculumTemplateRepository($database, new RepositoryClock(), new RunControllerConfig()),
            ),
            new RunService(),
            new PlanningSettingsService($config),
            $authorization ?? adminAuthorization(),
            $logger,
        ),
        $database,
        $logger,
    ];
}

TestRunner::test('run controller executes the complete protected draft lifecycle', static function (): void {
    [$controller] = runControllerFixture();

    $settings = $controller->settings();
    assertSame(200, $settings->status);
    assertSame(10, $settings->data['data']['workdayCount']); // Z22: Default workday_count ist 10
    $updatedSettings = $controller->updateSettings(7, 5, 10, [1, 3, 4], ['2026-05-15']);
    assertSame(['2026-05-15'], $updatedSettings->data['data']['bridgeDays']);

    $created = $controller->create('BQ Herbst', '2026-09-04', '2026-09-14', 10);
    assertSame(200, $created->status);
    $runId = $created->data['data']['id'];

    $updated = $controller->update($runId, 'BQ Herbst 2026', '2026-09-04', '2026-09-14', 9, 1);
    assertSame(2, $updated->data['data']['version']);

    $snapshot = $controller->list()->data['data'][0]['modules'][0];
    $scheduledSnapshot = $controller->updateModule(
        $runId, (int)$snapshot['id'], 'Grundlagen', 120, '2026-09-04', '09:00', '11:00', 0, 2, 1,
    );
    assertSame('2026-09-04', $scheduledSnapshot->data['data']['date']);

    $first = $controller->addModule(
        $runId, 'recht', 'Recht', 60, '2026-09-07', '09:00', '10:00', 0, 3,
    );
    $second = $controller->addModule(
        $runId, 'praxis', 'Praxis', 90, '2026-09-08', '10:00', '11:30', 2, 4,
    );
    assertSame(200, $first->status);
    assertSame(200, $second->status);

    $firstModuleId = $first->data['data']['id'];
    $secondModuleId = $second->data['data']['id'];
    $module = $controller->updateModule(
        $runId, $firstModuleId, 'Arbeitsrecht', 60, '2026-09-07', '09:00', '10:00', 1, 5, 1,
    );
    assertSame('Arbeitsrecht', $module->data['data']['title']);

    $moved = $controller->moveModule($runId, $secondModuleId, 'up', 6);
    assertSame([(int)$snapshot['id'], $secondModuleId, $firstModuleId], array_column($moved->data['data'], 'id'));

    $listed = $controller->list();
    assertSame(3, count($listed->data['data'][0]['modules']));

    $published = $controller->publish($runId, 7);
    assertSame('published', $published->data['data']['status']);
});

TestRunner::test('run controller denies mutations before execution and classifies safe failures', static function (): void {
    $deniedAuthorization = new AuthorizationService(
        new FrameworkSession(new FrameworkUser('unassigned')),
        new FrameworkGroups(false),
        new FrameworkConfig(),
    );
    [$denied, $deniedDatabase] = runControllerFixture($deniedAuthorization);
    $beforeDenied = $deniedDatabase->rows;
    $forbidden = $denied->create('Nicht erlaubt', '2026-09-04', '2026-09-14', 10);
    assertSame(403, $forbidden->status);
    assertSame($beforeDenied, $deniedDatabase->rows);

    [$controller, $database, $logger] = runControllerFixture();
    $beforeInvalid = $database->rows;
    $invalid = $controller->create('Ungültig', '2026-09-04', '2026-09-14', 11);
    assertSame(422, $invalid->status);
    assertSame($beforeInvalid, $database->rows);

    $database->failNextBuilder = true;
    $failed = $controller->list();
    assertSame(500, $failed->status);
    assertSame('Die BQ-Planung konnte nicht verarbeitet werden.', $failed->data['error']);
    assertTrue($logger->errors !== []);
});

TestRunner::test('PFK pool permission alone cannot read BQ runs', static function (): void {
    $config = new RunControllerConfig();
    $config->values = [
        'permission_roles_planning' => '[]',
        'permission_roles_teaching' => '[]',
        'permission_roles_publishing' => '[]',
        'permission_roles_pfk_pool' => '["deputy_pdl"]',
    ];
    $groups = new RunReadGroups();
    $authorization = new AuthorizationService(
        new FrameworkSession(new FrameworkUser('deputy-a')),
        $groups,
        $config,
        null,
        organizationRolePolicy($groups, [
            'deputy_pdl' => 'flz-StvPDL',
            'pdl' => 'flz-PDL',
            'pfk' => 'flz-PFK',
        ]),
    );
    [$controller, $database] = runControllerFixture($authorization);
    $before = $database->rows;

    $response = $controller->list();

    assertSame(403, $response->status);
    assertSame($before, $database->rows);
});
