<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Permission;

use OCA\FlzBqPlanning\Service\AuthorizationService;

/**
 * Kanonische Matrix-Capability-Schlüssel des BQ-Planers. Verknüpft die
 * Runtime-Capability-Namen der AuthorizationService mit genau den Keys, die
 * der PermissionProvider in die Berechtigungsmatrix projiziert; so greifen die
 * Matrix-Zeilen wirklich im Runtime-Pfad.
 */
final class BqCapability
{
    public const PLANNING_MANAGE = 'bq.planning.manage';
    public const TEACHING_MANAGE = 'bq.teaching.manage';
    public const PUBLISHING_MANAGE = 'bq.publishing.manage';
    public const PFK_POOL_MANAGE = 'bq.pfk_pool.manage';
    public const SETTINGS_MANAGE = 'bq.settings.manage';
    public const ADMIN_ACCESS_MANAGE = 'bq.admin_access.manage';
    public const ADMIN_ACCESS_READ = 'bq.admin_access.read';

    /** Runtime-Capability (AuthorizationService) => Matrix-Key. */
    public const RUNTIME_KEY_MAP = [
        AuthorizationService::PLANNING => self::PLANNING_MANAGE,
        AuthorizationService::TEACHING => self::TEACHING_MANAGE,
        AuthorizationService::PUBLISHING => self::PUBLISHING_MANAGE,
        AuthorizationService::PFK_POOL => self::PFK_POOL_MANAGE,
    ];

    private function __construct()
    {
    }
}
