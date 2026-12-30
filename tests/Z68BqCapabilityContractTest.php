<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use OCA\FlzBqPlanning\Permission\BqCapability;
    use OCA\FlzBqPlanning\Permission\BqPermissionProvider;
    use OCA\FlzBqPlanning\Permission\BqPermissionSourceInterface;
    use OCA\FlzBqPlanning\Service\AuthorizationService;

    TestRunner::test('BqCapability maps every runtime capability of AuthorizationService to a matrix permission key', static function (): void {
        $runtimeConstants = (new \ReflectionClass(AuthorizationService::class))->getConstants();
        unset($runtimeConstants['ADMIN']);
        $mapped = BqCapability::RUNTIME_KEY_MAP;
        assertSame(
            array_values($runtimeConstants),
            array_keys($mapped),
            'Jede Runtime-Capability (außer ADMIN) braucht einen Matrix-Key in BqCapability::RUNTIME_KEY_MAP',
        );
        foreach ($mapped as $runtime => $matrixKey) {
            assertTrue(str_starts_with($matrixKey, 'bq.'), "Matrix-Key für '$runtime' muss mit 'bq.' beginnen");
        }
    });

    TestRunner::test('BqPermissionProvider emits exactly the capability keys declared by BqCapability', static function (): void {
        $source = new class implements BqPermissionSourceInterface {
            public function permissionRoleGroups(): array {
                return [
                    AuthorizationService::PLANNING => ['flz-StvPDL'],
                    AuthorizationService::TEACHING => ['flz-StvPDL'],
                    AuthorizationService::PUBLISHING => ['flz-StvPDL'],
                    AuthorizationService::PFK_POOL => ['flz-PFK'],
                ];
            }
            public function complete(): bool { return true; }
            public function warnings(): array { return []; }
        };
        $result = (new BqPermissionProvider($source))->collect();
        $permissions = array_values(array_unique(array_map(static fn($rule): string => $rule->permission, $result->rules)));
        sort($permissions);
        $expected = array_values(array_unique(array_merge(
            array_values(BqCapability::RUNTIME_KEY_MAP),
            [
                BqCapability::SETTINGS_MANAGE,
                BqCapability::ADMIN_ACCESS_MANAGE,
                BqCapability::ADMIN_ACCESS_READ,
            ],
        )));
        sort($expected);
        assertSame($expected, $permissions);
    });
}
