<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Service;

use OCA\FlzBqPlanning\AppInfo\Application;
use OCA\FlzBqPlanning\Exception\AccessDeniedException;
use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessChecker;
use OCP\IAppConfig;
use OCP\IGroupManager;
use OCP\IUserSession;

final class AuthorizationService {
    public const ADMIN = 'admin';
    public const PLANNING = 'planning';
    public const TEACHING = 'teaching';
    public const PUBLISHING = 'publishing';
    public const PFK_POOL = 'pfkPool';

    public function __construct(
        private IUserSession $session,
        private IGroupManager $groups,
        private IAppConfig $config,
        private ?TemporaryAdminAccessChecker $temporaryAdminAccess = null,
        private ?OrganizationRolePolicy $organizationRoles = null,
    ) {}

    public function actorUid(): string {
        $uid = trim((string)$this->session->getUser()?->getUID());
        if ($uid === '') {
            throw new AccessDeniedException();
        }
        return $uid;
    }

    public function isAdmin(): bool {
        try {
            return $this->isAdminFor($this->actorUid());
        } catch (AccessDeniedException) {
            return false;
        }
    }

    private function isAdminFor(string $uid): bool {
        return $uid !== '' && $this->groups->isAdmin($uid)
            && ($this->temporaryAdminAccess?->hasActiveGrant($uid) ?? false);
    }

    public function can(string $capability): bool {
        if ($capability === self::ADMIN) {
            return $this->isAdmin();
        }
        if (!isset(RoleSettingsService::CONFIG_KEYS[$capability])) {
            return false;
        }
        try {
            $uid = $this->actorUid();
        } catch (AccessDeniedException) {
            return false;
        }
        return $this->canFor($uid, $capability);
    }

    private function canFor(string $uid, string $capability): bool {
        if ($this->isAdminFor($uid)) {
            return true;
        }
        if ($this->organizationRoles === null) {
            return false;
        }
        $roles = RoleSettingsService::decodeRoles($this->config->getValueString(
            Application::APP_ID,
            RoleSettingsService::CONFIG_KEYS[$capability],
            RoleSettingsService::defaultStoredRoles(),
        ));
        foreach ($roles as $roleKey) {
            $groupId = $this->organizationRoles->groupIdForRole($roleKey);
            if ($groupId !== null && $this->groups->isInGroup($uid, $groupId)) {
                return true;
            }
        }
        return false;
    }

    public function hasAnyAccess(): bool {
        return $this->isAdmin()
            || $this->can(self::PLANNING)
            || $this->can(self::TEACHING)
            || $this->can(self::PUBLISHING)
            || $this->can(self::PFK_POOL);
    }

    public function hasRunAccess(): bool {
        return $this->can(self::PLANNING)
            || $this->can(self::TEACHING)
            || $this->can(self::PUBLISHING);
    }

    /** @return array{admin:bool,planning:bool,teaching:bool,publishing:bool,pfkPool:bool} */
    public function capabilities(): array {
        return $this->capabilitiesFor(trim((string)$this->session->getUser()?->getUID()));
    }

    /** @return array{admin:bool,planning:bool,teaching:bool,publishing:bool,pfkPool:bool} */
    public function capabilitiesFor(string $uid): array {
        return [
            'admin' => $this->isAdminFor($uid),
            'planning' => $uid !== '' && $this->canFor($uid, self::PLANNING),
            'teaching' => $uid !== '' && $this->canFor($uid, self::TEACHING),
            'publishing' => $uid !== '' && $this->canFor($uid, self::PUBLISHING),
            'pfkPool' => $uid !== '' && $this->canFor($uid, self::PFK_POOL),
        ];
    }

    public function requireAnyAccess(): void {
        if (!$this->hasAnyAccess()) {
            throw new AccessDeniedException();
        }
    }

    public function requireAdmin(): void {
        if (!$this->isAdmin()) {
            throw new AccessDeniedException();
        }
    }

    public function requireRunAccess(): void {
        if (!$this->hasRunAccess()) {
            throw new AccessDeniedException();
        }
    }

    public function requireCapability(string $capability): void {
        if (!$this->can($capability)) {
            throw new AccessDeniedException();
        }
    }

    public function execute(?string $capability, callable $callback): mixed {
        if ($capability === null) {
            $this->requireAnyAccess();
        } else {
            $this->requireCapability($capability);
        }
        return $callback();
    }
}
