<?php

declare(strict_types=1);

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) { class Event {} }
    if (!interface_exists(IEventListener::class)) { interface IEventListener { public function handle(Event $event): void; } }
}

namespace OCA\FlzPermissionMatrix\PublicApi\V1 {
    interface PermissionChangeHandler {
        public function descriptor(): PermissionChangeHandlerDescriptor;
        public function supports(string $objectType, string $object, string $appId): bool;
        public function grant(string $object, string $appId, string $group): array;
        public function revoke(string $object, string $appId, string $group): array;
    }
    interface DetailedPermissionChangeHandler extends PermissionChangeHandler {
        public function supportsDetailed(string $objectType, string $object, string $permission, string $appId): bool;
        public function grantDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array;
        public function revokeDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array;
    }
    final class PermissionChangeHandlerDescriptor {
        public function __construct(public string $appId, public string $displayName, public string $contractVersion, public array $capabilities) {}
        public function appId(): string { return $this->appId; }
        public function contractVersion(): string { return $this->contractVersion; }
        public function capabilities(): array { return $this->capabilities; }
    }
    final class RegisterPermissionChangeHandlersEvent extends \OCP\EventDispatcher\Event {
        public array $handlers = [];
        public function register(PermissionChangeHandler $handler): void { $this->handlers[$handler->descriptor()->appId()] = $handler; }
        public function handlers(): array { return $this->handlers; }
    }
}

namespace OCP {
    if (!interface_exists(IAppConfig::class)) {
        interface IAppConfig {
            public function getValueString(string $appId, string $key, string $default = ''): string;
            public function setValueString(string $appId, string $key, string $value): void;
        }
    }
    if (!interface_exists(IGroup::class)) {
        interface IGroup {
            public function getGID(): string;
        }
    }
    if (!interface_exists(IGroupManager::class)) {
        interface IGroupManager {
            public function groupExists(string $gid): bool;
            public function get(string $gid): ?IGroup;
        }
    }
}

namespace {
    require_once __DIR__ . '/bootstrap.php';

    use OCA\FlzBqPlanning\Permission\BqCapability;
    use OCA\FlzBqPlanning\Permission\BqPermissionChangeHandler;
    use OCA\FlzBqPlanning\Permission\BqPermissionChangeHandlerListener;
    use OCA\FlzBqPlanning\Service\OrganizationRolePolicy;
    use OCA\FlzBqPlanning\Contract\OrganizationSnapshotSource;
    use OCA\FlzBqPlanning\Service\RoleSettingsService;
    use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionChangeHandlersEvent;
    use OCP\EventDispatcher\Event;
    use OCP\IAppConfig;
    use OCP\IGroupManager;

    final class BqPchConfig implements IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = ''): string { return (string)($this->values[$key] ?? $default); }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$key] = $value; }
        public function getValueInt(string $appId, string $key, int $default): int { return $default; }
        public function setValueInt(string $appId, string $key, int $value): void {}
    }
    final class BqPchGroup implements \OCP\IGroup {
        public function __construct(private string $gid) {}
        public function getGID(): string { return $this->gid; }
    }
    final class BqPchGroups implements IGroupManager {
        public function groupExists(string $gid): bool { return $this->get($gid) !== null; }
        public function get(string $gid): ?\OCP\IGroup {
            return in_array($gid, ['PDL-Gruppe', 'stv-PDL-Gruppe', 'PFK-Gruppe'], true) ? new BqPchGroup($gid) : null;
        }
        public function isAdmin(string $uid): bool { return false; }
        public function isInGroup(string $uid, string $gid): bool { return false; }
    }

    $orgRoles = static function (): OrganizationRolePolicy {
        $source = new class implements OrganizationSnapshotSource {
            public function snapshot(): ?array {
                return ['contractVersion' => '1.0', 'valid' => true, 'roles' => [
                    'pdl' => ['groupId' => 'PDL-Gruppe', 'label' => 'PDL'],
                    'deputy_pdl' => ['groupId' => 'stv-PDL-Gruppe', 'label' => 'stv. PDL'],
                    'pfk' => ['groupId' => 'PFK-Gruppe', 'label' => 'PFK'],
                ], 'areas' => []];
            }
        };
        return new OrganizationRolePolicy($source, new BqPchGroups());
    };

    $makeHandler = static function () use (&$config, $orgRoles): BqPermissionChangeHandler {
        $config = new BqPchConfig();
        return new BqPermissionChangeHandler(new RoleSettingsService($config, $orgRoles()), $orgRoles());
    };

    $assert = static function (mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            fwrite(STDERR, 'FAIL: ' . $message . ' — erwartet ' . var_export($expected, true) . ', erhalten ' . var_export($actual, true) . PHP_EOL);
            exit(1);
        }
    };

    // 1) Deskriptor + supports
    $handler = $makeHandler();
    $d = $handler->descriptor();
    $assert('flzbqplanung', $d->appId(), 'App-ID');
    $assert(['right-change'], $d->capabilities(), 'Fähigkeiten');
    $assert(true, $handler->supports('BQ-Durchläufe planen', 'x', 'flzbqplanung'), 'eigene App unterstützt');
    $assert(false, $handler->supports('x', 'y', 'flzibf'), 'fremde App nicht unterstützt');
    $assert(true, $handler->supportsDetailed('t', 'o', BqCapability::PLANNING_MANAGE, 'flzbqplanung'), 'bekannter Permission-Key');
    $assert(false, $handler->supportsDetailed('t', 'o', 'bq.unknown', 'flzbqplanung'), 'unbekannter Permission-Key nicht unterstützt');

    // 2) grant: PDL-Gruppe auf planning.manage hängt Rolle pdl an (Default: deputy_pdl)
    $result = $handler->grantDetailed('BQ-Durchläufe planen', 'BQ-Durchläufe planen', BqCapability::PLANNING_MANAGE, 'flzbqplanung', 'PDL-Gruppe');
    $assert('["deputy_pdl"]', $result['before'], 'Vorher Default deputy_pdl');
    $assert('["deputy_pdl","pdl"]', $result['after'], 'Nachher deputy_pdl+pdl');
    $assert(['deputy_pdl', 'pdl'], json_decode($config->values[RoleSettingsService::CONFIG_KEYS['planning']], true), 'native Ablage geschrieben');

    // 3) grant derselben Gruppe ist No-Op
    $result = $handler->grantDetailed('t', 'o', BqCapability::PLANNING_MANAGE, 'flzbqplanung', 'PDL-Gruppe');
    $assert('["deputy_pdl","pdl"]', $result['after'], 'erneuter grant No-Op');

    // 4) revoke entfernt die Rolle
    $result = $handler->revokeDetailed('t', 'o', BqCapability::PLANNING_MANAGE, 'flzbqplanung', 'stv-PDL-Gruppe');
    $assert('["deputy_pdl","pdl"]', $result['before'], 'Vorher beide Rollen');
    $assert('["pdl"]', $result['after'], 'Nachher nur pdl');

    // 5) unbekannte Gruppe abgelehnt, keine Schreibwirkung
    $thrown = false;
    try {
        $handler->grantDetailed('t', 'o', BqCapability::TEACHING_MANAGE, 'flzbqplanung', 'Unbekannt');
    } catch (InvalidArgumentException) {
        $thrown = true;
    }
    $assert(true, $thrown, 'unbekannte Gruppe abgelehnt');
    $assert(null, $config->values[RoleSettingsService::CONFIG_KEYS['teaching']] ?? null, 'keine Schreibwirkung');

    // 6) Basis-grant ohne Permission-Key abgelehnt
    $thrown = false;
    try {
        $handler->grant('o', 'flzbqplanung', 'PDL-Gruppe');
    } catch (DomainException) {
        $thrown = true;
    }
    $assert(true, $thrown, 'Basis-grant abgelehnt');

    // 7) Listener registriert am Event
    $listener = new BqPermissionChangeHandlerListener($makeHandler());
    $event = new RegisterPermissionChangeHandlersEvent();
    $listener->handle($event);
    $assert(true, isset($event->handlers()['flzbqplanung']), 'Listener registriert Handler');
    $listener->handle(new Event());
    $assert(1, count($event->handlers()), 'fremde Events registrieren nicht');

    echo 'PermissionChangeHandlerTest passed' . PHP_EOL;
}
