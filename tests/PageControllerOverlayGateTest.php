<?php

declare(strict_types=1);

namespace OC {
    if (!class_exists(CapabilitiesManager::class)) {
        class CapabilitiesManager {
            /** @return array<string, mixed> */
            public function getCapabilities(bool $public = false, bool $initialState = false): array { return []; }
        }
    }
}

namespace OCP {
    if (!interface_exists(IDBConnection::class)) {
        interface IDBConnection { public function getQueryBuilder(); }
    }
    if (!class_exists(Server::class)) {
        final class Server {
            public static mixed $service = null;
            public static function get(string $class): mixed {
                return self::$service;
            }
        }
    }
}

namespace OCP\AppFramework\Utility {
    if (!interface_exists(ITimeFactory::class)) {
        interface ITimeFactory { public function now(): \DateTimeImmutable; }
    }
}

namespace OCP\DB\QueryBuilder {
    if (!interface_exists(IQueryBuilder::class)) {
        interface IQueryBuilder {
            public const PARAM_INT = 1;
            public const PARAM_STR = 2;
            public const PARAM_NULL = 3;
            public const PARAM_DATETIME_IMMUTABLE = 4;
            public const PARAM_STR_ARRAY = 101;
            public const PARAM_INT_ARRAY = 102;
        }
    }
}

namespace FlzBqPlanning\Tests {
    use DateTimeImmutable;
    use FlzBqPlanning\Tests\Support\InMemoryDatabase;
    use OCA\FlzBqPlanning\Controller\PageController;
    use OCA\FlzBqPlanning\Repository\CurriculumTemplateRepository;
    use OCA\FlzBqPlanning\Repository\RunRepository;
    use OCA\FlzBqPlanning\Repository\TeachingRepository;
    use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\AdminAccess\GroupTemporaryAdminAccessManagerPolicy;
    use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessRepositoryInterface;
    use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessService;
    use OCA\FlzBqPlanning\Service\AuthorizationService;
    use OCA\FlzBqPlanning\Service\PlanningSettingsService;
    use OCA\FlzBqPlanning\Service\RunService;
    use OCP\AppFramework\Http\TemplateResponse;
    use OCP\AppFramework\Utility\ITimeFactory;
    use OC\CapabilitiesManager;
    use OCP\IAppConfig;
    use OCP\IGroup;
    use OCP\IGroupManager;
    use OCP\IRequest;
    use OCP\Server;
    use Psr\Log\LoggerInterface;

    final class OverlayGateCapabilities extends CapabilitiesManager {
        public function __construct(public array $capabilities = [], public bool $fail = false) {}
        public function getCapabilities(bool $public = false, bool $initialState = false): array {
            if ($this->fail) {
                throw new \RuntimeException('capabilities unavailable');
            }
            return $this->capabilities;
        }
    }

    final class OverlayGateGroups implements IGroupManager {
        public function isAdmin(string $uid): bool { return $uid === 'admin-a'; }
        public function isInGroup(string $uid, string $gid): bool { return false; }
        public function get(string $gid): ?IGroup { return null; }
    }

    final class OverlayGateConfig implements IAppConfig {
        public function getValueInt(string $appId, string $key, int $default): int { return $default; }
        public function getValueString(string $appId, string $key, string $default): string { return $default; }
        public function setValueInt(string $appId, string $key, int $value): void {}
        public function setValueString(string $appId, string $key, string $value): void {}
    }

    /**
     * Native admin without active grant and without privacy-officer membership:
     * currentAdminNeedsGrant() === true, canManageGrants() === false, hasAnyAccess() === false.
     */
    function overlayGatePageController(CapabilitiesManager $capabilities): PageController {
        Server::$service = $capabilities;
        $database = new InMemoryDatabase();
        $clock = new class implements ITimeFactory {
            public function now(): DateTimeImmutable { return new DateTimeImmutable('2026-09-05T10:00:00+00:00'); }
        };
        $logger = new class implements LoggerInterface {
            public function warning(string $message, array $context = []): void {}
            public function error(string $message, array $context = []): void {}
            public function info(string $message, array $context = []): void {}
        };
        $repository = new class implements TemporaryAdminAccessRepositoryInterface {
            public function replaceActive(string $targetUid, string $grantedBy, DateTimeImmutable $startsAt, DateTimeImmutable $endsAt): array { return []; }
            public function revokeActive(string $targetUid, string $revokedBy, DateTimeImmutable $revokedAt): bool { return false; }
            public function activeFor(string $targetUid, DateTimeImmutable $at): ?array { return null; }
            public function history(): array { return []; }
            public function historyForUid(string $uid, int $limit): array { return []; }
        };
        $session = new FrameworkSession(new FrameworkUser('admin-a'));
        $groups = new OverlayGateGroups();
        $temporaryAdminAccess = new TemporaryAdminAccessService($session, $groups, $repository, $clock, $logger, new GroupTemporaryAdminAccessManagerPolicy($groups, 'Datenschutzbeauftragte'));
        $authorization = new AuthorizationService($session, $groups, new OverlayGateConfig(), $temporaryAdminAccess);
        $templates = new CurriculumTemplateRepository($database, $clock, new OverlayGateConfig());
        return new PageController(
            new class implements IRequest {
                public function getParam(string $key, mixed $default = null): mixed { return $default; }
            },
            new RunRepository($database, $clock, $templates),
            $templates,
            new PlanningSettingsService(new OverlayGateConfig()),
            new TeachingRepository($database, $clock),
            new RunService(),
            $authorization,
            $temporaryAdminAccess,
            new \OCA\FlzBqPlanning\Service\IbfSyncService(
                new \OCA\FlzBqPlanning\Repository\IbfSyncRepository($database, $clock),
                $logger,
            ),
            new \OCA\FlzBqPlanning\Service\LecturerOverviewService(),
        );
    }

    TestRunner::test('admin grant warning overlay is gated on the flz_data_protection capability', static function (): void {
        $dpActive = ['flz_data_protection' => ['available' => true, 'dpo_configured' => true]];

        // Positiv: confirmed privacy app + missing grant -> overlay trigger rendered
        $response = overlayGatePageController(new OverlayGateCapabilities($dpActive))->index();
        assertTrue($response instanceof TemplateResponse);
        assertSame(200, $response->status);
        assertSame(true, $response->params['showMissingAdminGrant']);
        assertSame(false, $response->params['canManageAdminAccess']);
        assertSame(false, $response->params['showAdminAccessLink']);

        // Negativ: capability missing entirely -> no overlay (403, no access at all)
        $response = overlayGatePageController(new OverlayGateCapabilities([]))->index();
        assertSame(403, $response->status);
        assertSame(false, $response->params['showMissingAdminGrant'] ?? false);
        assertSame(false, $response->params['showAdminAccessLink'] ?? false);

        // Negativ: dpo_configured=false -> no overlay despite missing grant
        $response = overlayGatePageController(new OverlayGateCapabilities([
            'flz_data_protection' => ['available' => true, 'dpo_configured' => false],
        ]))->index();
        assertSame(403, $response->status);
        assertSame(false, $response->params['showMissingAdminGrant'] ?? false);

        // Negativ: available=false -> no overlay despite missing grant
        $response = overlayGatePageController(new OverlayGateCapabilities([
            'flz_data_protection' => ['available' => false, 'dpo_configured' => true],
        ]))->index();
        assertSame(false, $response->params['showMissingAdminGrant'] ?? false);

        // Negativ: capability access throws -> deny by default
        $response = overlayGatePageController(new OverlayGateCapabilities([], fail: true))->index();
        assertSame(403, $response->status);
        assertSame(false, $response->params['showMissingAdminGrant'] ?? false);
    });
}
