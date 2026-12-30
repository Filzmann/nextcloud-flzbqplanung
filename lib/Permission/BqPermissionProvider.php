<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Permission;

use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionCondition;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProvider;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProviderDescriptor;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProviderResult;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionRule;

final class BqPermissionProvider implements PermissionProvider {
    private const CAPABILITIES = [
        'planning' => [BqCapability::PLANNING_MANAGE, 'BQ-Durchläufe planen', 'Planungsdaten und Curriculum-Snapshots'],
        'teaching' => [BqCapability::TEACHING_MANAGE, 'Lehre verwalten', 'Interne und externe Dozentinnenprofile sowie Lehrzuordnungen; externe Datenschutz-Subjekte sind zurückgestellt'],
        'publishing' => [BqCapability::PUBLISHING_MANAGE, 'BQ-Durchläufe veröffentlichen', 'Geprüfte Durchlaufveröffentlichung'],
        'pfkPool' => [BqCapability::PFK_POOL_MANAGE, 'Internen PFK-Pool verwalten', 'Interne PFK-Profile aus der Organigrammrolle Pflegefachkräfte; keine externen Dozentinnendaten'],
    ];

    public function __construct(private BqPermissionSourceInterface $source) {}

    public function descriptor(): PermissionProviderDescriptor {
        return new PermissionProviderDescriptor('flzbqplanung', 'Filzmann BQ-Planer', '1.0', ['permissions']);
    }

    public function collect(): PermissionProviderResult {
        $rules = [];
        $temporaryAdmin = PermissionCondition::all([
            PermissionCondition::nextcloudAdmin(),
            PermissionCondition::temporaryAppAdminGrant(),
        ]);
        foreach (self::CAPABILITIES as [$permission, $label, $detail]) {
            $rules[] = $this->rule($permission, $label, $detail, 'all', $temporaryAdmin);
        }
        $rules[] = $this->rule(
            BqCapability::SETTINGS_MANAGE,
            'BQ-Berechtigungen konfigurieren',
            'Native Nextcloud-Administration',
            'app-settings',
            $temporaryAdmin,
        );
        $rules[] = $this->rule(
            BqCapability::ADMIN_ACCESS_MANAGE,
            'Admin-Vollzugriff verwalten',
            'Freigaben ausschließlich für aktuelle native Administrationskonten erteilen oder widerrufen',
            'all',
            PermissionCondition::group('Datenschutzbeauftragte'),
            'flzbqplanung:TemporaryAdminAccessService',
        );
        $rules[] = $this->rule(
            BqCapability::ADMIN_ACCESS_READ,
            'Admin-Vollzugriff-Historie lesen',
            'Historie der Admin-Vollzugriffe lesen',
            'all',
            PermissionCondition::group('Datenschutzbeauftragte'),
            'flzbqplanung:TemporaryAdminAccessService',
        );

        foreach ($this->source->permissionRoleGroups() as $capability => $groupIds) {
            if (!isset(self::CAPABILITIES[$capability])) {
                continue;
            }
            [$permission, $label, $detail] = self::CAPABILITIES[$capability];
            foreach ($groupIds as $groupId) {
                $groupId = trim((string)$groupId);
                if ($groupId !== '') {
                    $rules[] = $this->rule($permission, $label, $detail, 'all', PermissionCondition::group($groupId));
                }
            }
        }

        return new PermissionProviderResult($rules, $this->source->complete(), $this->source->warnings());
    }

    private function rule(
        string $permission,
        string $label,
        string $detail,
        string $scope,
        PermissionCondition $condition,
        string $source = 'flzbqplanung:AuthorizationService',
    ): PermissionRule {
        return new PermissionRule(
            'BQ-Funktion',
            $label,
            $detail,
            $permission,
            $label,
            'allow',
            $scope,
            $condition,
            $source,
            'high',
        );
    }
}
