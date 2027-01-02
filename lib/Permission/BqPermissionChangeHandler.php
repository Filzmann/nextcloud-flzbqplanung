<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Permission;

use DomainException;
use InvalidArgumentException;
use OCA\FlzBqPlanning\Service\OrganizationRolePolicy;
use OCA\FlzBqPlanning\Service\RoleSettingsService;
use OCA\FlzPermissionMatrix\PublicApi\V1\DetailedPermissionChangeHandler;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionChangeHandlerDescriptor;

/**
 * Schreib-Durchreichung für die Berechtigungsmatrix (BPM-RIGHT-CHANGE).
 *
 * Native Ablage: pro BQ-Capability (planning/teaching/publishing/pfkPool) die
 * Liste der Organigrammrollen (permission_roles_* in AppConfig). grant/revoke
 * bildet die gewählte Gruppe über OrganizationRolePolicy auf die Rolle ab und
 * schreibt ausschließlich diese native Liste. Unbekannte Capability-Keys und
 * Gruppen ohne Organigrammrolle werden abgelehnt.
 */
final class BqPermissionChangeHandler implements DetailedPermissionChangeHandler
{
    public function __construct(
        private RoleSettingsService $settings,
        private OrganizationRolePolicy $organizationRoles,
    ) {
    }

    public function descriptor(): PermissionChangeHandlerDescriptor
    {
        return new PermissionChangeHandlerDescriptor('flzbqplanung', 'Filzmann BQ-Planer', '1.0', ['right-change']);
    }

    public function supports(string $objectType, string $object, string $appId): bool
    {
        return $appId === 'flzbqplanung';
    }

    public function supportsDetailed(string $objectType, string $object, string $permission, string $appId): bool
    {
        return $appId === 'flzbqplanung' && $this->capabilityForPermission($permission) !== null;
    }

    public function grant(string $object, string $appId, string $group): array
    {
        throw new DomainException('Ohne Permission-Key ist die Zeile nicht eindeutig; Detailed-Methode verwenden.');
    }

    public function revoke(string $object, string $appId, string $group): array
    {
        throw new DomainException('Ohne Permission-Key ist die Zeile nicht eindeutig; Detailed-Methode verwenden.');
    }

    public function grantDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array
    {
        $capability = $this->capabilityForPermission($permission);
        if ($capability === null)
        {
            throw new InvalidArgumentException('Unbekannter BQ-Permission-Key.');
        }
        $role = $this->roleForGroup($group);
        $before = $this->settings->rolesForCapability($capability);
        if (!in_array($role, $before, true))
        {
            $after = [...$before, $role];
            $this->settings->updateCapability($capability, $after);
        }
        $after = $this->settings->rolesForCapability($capability);

        return ['before' => $this->encode($before), 'after' => $this->encode($after)];
    }

    public function revokeDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array
    {
        $capability = $this->capabilityForPermission($permission);
        if ($capability === null)
        {
            throw new InvalidArgumentException('Unbekannter BQ-Permission-Key.');
        }
        $role = $this->roleForGroup($group);
        $before = $this->settings->rolesForCapability($capability);
        $remaining = array_values(array_filter($before, static fn(string $r): bool => $r !== $role));
        if (count($remaining) !== count($before))
        {
            $this->settings->updateCapability($capability, $remaining);
        }
        $after = $this->settings->rolesForCapability($capability);

        return ['before' => $this->encode($before), 'after' => $this->encode($after)];
    }

    private function capabilityForPermission(string $permission): ?string
    {
        $capability = array_search($permission, BqCapability::RUNTIME_KEY_MAP, true);

        return is_string($capability) && isset(RoleSettingsService::CONFIG_KEYS[$capability]) ? $capability : null;
    }

    private function roleForGroup(string $group): string
    {
        foreach (OrganizationRolePolicy::ASSIGNABLE_ROLE_KEYS as $roleKey)
        {
            if ($this->organizationRoles->groupIdForRole($roleKey) === $group)
            {
                return $roleKey;
            }
        }
        throw new InvalidArgumentException('Die Gruppe ist keiner zuweisbaren Organigrammrolle zugeordnet.');
    }

    /** @param list<string> $roles */
    private function encode(array $roles): string
    {
        return (string)json_encode(array_values($roles), JSON_UNESCAPED_UNICODE);
    }
}
