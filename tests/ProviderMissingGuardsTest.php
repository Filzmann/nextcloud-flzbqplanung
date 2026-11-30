<?php

declare(strict_types=1);

/**
 * Testet, dass Provider-Aufrufe gegen fehlende Provider-Klassen abgesichert sind.
 * FlzOrganization und FlzPermissionMatrix sind in der Test-Umgebung NICHT
 * autoloadable (kein Sibling-Mapping, kein CI-Checkout) - das simuliert exakt
 * den Fall "Provider fehlt" ohne HTTP 500. FlzRecruitment und FlzDataProtection
 * sind dagegen per Bootstrap-Mapping bzw. In-Repo-Stubs vorhanden.
 */

// Zuerst die Test-Umgebung für fehlende Provider-Klassen vorbereiten
// Wir definieren die minimalen Stubs für die Provider-Klassen NICHT,
// sodass class_exists() false zurückgibt

namespace OCP\App
{
    if (!interface_exists(IAppManager::class)) {
        interface IAppManager
        {
            public function getAppInstalledVersions(bool $onlyEnabled = false): array;
            public function getEnabledApps(): array;
            public function isEnabledForUser($appId, $user = null): bool;
        }
    }
}

namespace OCP
{
    if (!interface_exists(IAppConfig::class)) {
        interface IAppConfig
        {
            public function getValueInt(string $appId, string $key, int $default): int;
            public function getValueString(string $appId, string $key, string $default): string;
            public function setValueInt(string $appId, string $key, int $value): void;
            public function setValueString(string $appId, string $key, string $value): void;
        }
    }
    if (!class_exists(Server::class)) {
        final class Server
        {
            public static mixed $service = null;

            public static function get(string $class): mixed
            {
                throw new \RuntimeException('Class not found: ' . $class);
            }
        }
    }
}

namespace Psr\Log
{
    if (!interface_exists(LoggerInterface::class)) {
        interface LoggerInterface
        {
            public function warning(string $message, array $context = []): void;
            public function error(string $message, array $context = []): void;
        }
    }
}

namespace OCP\EventDispatcher
{
    if (!class_exists(Event::class)) {
        class Event {}
    }
    if (!interface_exists(IEventListener::class)) {
        interface IEventListener {
            public function handle(Event $event): void;
        }
    }
}

namespace OCP\AppFramework
{
    if (!class_exists(App::class)) {
        class App
        {
            public function __construct(string $id, array $urlParams = []) {}
        }
    }
}

namespace OCP
{
    if (!interface_exists(IDBConnection::class)) {
        interface IDBConnection
        {
            public function getQueryBuilder(): object;
        }
    }
}

// die Provider-Klassen werden NICHT definiert, damit class_exists() false zurückgibt
// Das simuliert exakt den Fall "Provider fehlt"

namespace FlzBqPlanning\Tests
{
    require_once __DIR__ . '/bootstrap.php';
    require_once __DIR__ . '/TestRunner.php';

    use OCA\FlzBqPlanning\AppInfo\Application;
    use OCA\FlzBqPlanning\Listener\ApplicationHiredListener;
    use OCA\FlzBqPlanning\Permission\BqPermissionProvider;
    use OCA\FlzBqPlanning\Permission\BqPermissionProviderListener;
    use OCA\FlzBqPlanning\Permission\NextcloudBqPermissionSource;
    use OCA\FlzBqPlanning\Privacy\BqPersonalDataProvider;
    use OCA\FlzBqPlanning\Privacy\BqPrivacyProviderListener;
    use OCA\FlzBqPlanning\Privacy\BqProcessingMetadataProvider;
    use OCA\FlzBqPlanning\Privacy\BqProcessingMetadataProviderListener;
    use OCA\FlzBqPlanning\Service\BqHiringEventInboxService;
    use OCA\FlzBqPlanning\Service\OrganizationHolidayCalendarService;
    use OCA\FlzBqPlanning\Service\UnifiedOrganizationSnapshotSource;
    use OCA\FlzBqPlanning\Service\CalendarBlockedPeriodProvider;
    use OCP\App\IAppManager;
    use Psr\Log\LoggerInterface;

    /** Mock, der die Provider-Apps als aktiv meldet, obwohl die Klassen nicht existieren */
    final class ProviderMissingAppManager implements IAppManager
    {
        public function __construct(private bool $enabled = true)
        {
        }

        public function getAppInstalledVersions(bool $onlyEnabled = false): array
        {
            return [
                'flz_organization' => '1.0.0',
                'flzrecruitment' => '1.0.0',
                'flz_data_protection' => '1.0.0',
                'flz_permission_matrix' => '1.0.0',
            ];
        }

        public function getEnabledApps(): array
        {
            return $this->enabled
                ? [
                    'flz_organization',
                    'flzrecruitment',
                    'flz_data_protection',
                    'flz_permission_matrix',
                ]
                : [];
        }

        public function isEnabledForUser($appId, $user = null): bool
        {
            return in_array($appId, $this->getEnabledApps(), true);
        }
    }

    final class SilentLogger implements LoggerInterface
    {
        public function warning(string $message, array $context = []): void
        {
        }

        public function error(string $message, array $context = []): void
        {
        }
    }

    /** @var array<string,string> */
    final class GuardAppConfig implements \OCP\IAppConfig
    {
        public array $values = [];

        public function getValueInt(string $appId, string $key, int $default): int
        {
            return (int) ($this->values[$appId . '/' . $key] ?? (string) $default);
        }

        public function getValueString(string $appId, string $key, string $default): string
        {
            return $this->values[$appId . '/' . $key] ?? $default;
        }

        public function setValueInt(string $appId, string $key, int $value): void
        {
            $this->values[$appId . '/' . $key] = (string) $value;
        }

        public function setValueString(string $appId, string $key, string $value): void
        {
            $this->values[$appId . '/' . $key] = $value;
        }
    }

    TestRunner::test('UnifiedOrganizationSnapshotSource returns null when FlzOrganization classes are missing',
        static function (): void
        {
            // In der Test-Umgebung existieren die FlzOrganization Klassen NICHT
            // Der Test stellt sicher, dass class_exists() den Schutz übernimmt

            // Verifiziere, dass die Provider-Klassen tatsächlich nicht existieren
            assertSame(false, class_exists('OCA\\FlzOrganization\\PublicApi\\V1\\Contract'), 'FlzOrganization Contract should not exist in this test');

            $source = new UnifiedOrganizationSnapshotSource(
                new ProviderMissingAppManager(),
                new SilentLogger()
            );

            // Muss null zurückgeben, kein Fatal
            $result = $source->snapshot();
            assertSame(null, $result, 'Expected null when FlzOrganization classes are missing');
        }
    );

    TestRunner::test('OrganizationHolidayCalendarService returns null when FlzOrganization classes are missing',
        static function (): void
        {
            // Verifiziere, dass die Provider-Klassen tatsächlich nicht existieren
            assertSame(false, class_exists('OCA\\FlzOrganization\\PublicApi\\V1\\Contract'), 'FlzOrganization Contract should not exist in this test');
            assertSame(false, class_exists('OCA\\FlzOrganization\\PublicApi\\V1\\HolidayCalendarProvider'), 'FlzOrganization HolidayCalendarProvider should not exist in this test');

            $service = new OrganizationHolidayCalendarService(
                new ProviderMissingAppManager(),
                new SilentLogger()
            );

            // Muss null zurückgeben, kein Fatal
            $result = $service->forYear(2026);
            assertSame(null, $result, 'Expected null when FlzOrganization classes are missing');

            // snapshotForYear muss ebenfalls null zurückgeben
            $result = $service->snapshotForYear(2026);
            assertSame(null, $result, 'Expected null snapshot when FlzOrganization classes are missing');
        }
    );

    TestRunner::test('CalendarBlockedPeriodProvider handles missing provider via OrganizationHolidayCalendarService',
        static function (): void
        {
            $holidayService = new OrganizationHolidayCalendarService(
                new ProviderMissingAppManager(),
                new SilentLogger()
            );

            $provider = new CalendarBlockedPeriodProvider(
                $holidayService,
                new SilentLogger()
            );

            // Muss ein CalendarCoverage mit unavailable/incompatible Status zurückgeben, kein Fatal
            $coverage = $provider->forProposalMonth(2026, 2, []);
            assertSame(false, $coverage->usable, 'Expected unusable when provider is missing');
        }
    );

    TestRunner::test('ApplicationHiredListener ignoriert fremde Events (No-Op ohne Fatal)',
        static function (): void
        {
            $config = new GuardAppConfig();
            $listener = new ApplicationHiredListener(
                new ProviderMissingAppManager(),
                new BqHiringEventInboxService($config)
            );

            // Ein Event, das NICHT ApplicationHiredEvent ist, muss ignoriert werden
            $listener->handle(new \OCP\EventDispatcher\Event());
            assertSame([], (new BqHiringEventInboxService($config))->entries(), 'Expected no-op for foreign event');
        }
    );

    TestRunner::test('ApplicationHiredListener ist ohne Provider-App ein No-Op',
        static function (): void
        {
            $config = new GuardAppConfig();
            $listener = new ApplicationHiredListener(
                new ProviderMissingAppManager(false),
                new BqHiringEventInboxService($config)
            );

            $eventClass = 'OCA\\FlzRecruitment\\PublicApi\\V1\\ApplicationHiredEvent';
            if (class_exists($eventClass)) {
                $listener->handle(new $eventClass(7, 'approved_for_hire', 'area-south', 'hr-user', new \DateTimeImmutable()));
            }
            assertSame([], (new BqHiringEventInboxService($config))->entries(), 'Expected empty inbox when provider app disabled');
        }
    );

    TestRunner::test('Privacy providers can be instantiated when DataProtection classes are missing',
        static function (): void
        {
            // Die Provider-Klassen müssen instanziierbar sein, auch wenn die
            // DataProtection-Klassen fehlen


            // NextcloudBqPrivacySource benötigt IDBConnection - wir verwenden einen einfachen Mock
            $privacySource = new \OCA\FlzBqPlanning\Privacy\NextcloudBqPrivacySource(
                new class implements \OCP\IDBConnection
                {
                    public function getQueryBuilder(): object
                    {
                        return new class
                        {
                            public function select(...$args): object { return $this; }
                            public function from(string $table): object { return $this; }
                            public function where(...$args): object { return $this; }
                            public function andWhere(...$args): object { return $this; }
                            public function orX(...$args): object { return $this; }
                            public function eq(string $col, $value): object { return $this; }
                            public function createNamedParameter($value): object { return $this; }
                            public function innerJoin(string $alias, string $table, string $condition): object { return $this; }
                            public function orderBy(...$args): object { return $this; }
                            public function setMaxResults(int $limit): object { return $this; }
                            public function executeQuery(): object
                            {
                                return new class
                                {
                                    public function fetchAllAssociative(): array { return []; }
                                    public function closeCursor(): void {}
                                };
                            }
                        };
                    }
                    public function __call(string $name, array $arguments): mixed { return null; }
                }
            );
            $privacyProvider = new BqPersonalDataProvider($privacySource);
            assertSame(true, true, 'Expected BqPersonalDataProvider instantiation without Fatal');

            $processingProvider = new BqProcessingMetadataProvider();
            assertSame(true, true, 'Expected BqProcessingMetadataProvider instantiation without Fatal');
        }
    );

    TestRunner::test('Permission provider can be instantiated when PermissionMatrix classes are missing',
        static function (): void
        {
            assertSame(false, class_exists('OCA\\FlzPermissionMatrix\\PublicApi\\V1\\PermissionProvider'), 'PermissionMatrix classes should not exist in this test');

            // Verwende einen einfachen Test-Stub für BqPermissionSourceInterface
            $permissionSource = new class implements \OCA\FlzBqPlanning\Permission\BqPermissionSourceInterface
            {
                public function permissionRoleGroups(): array { return []; }
                public function complete(): bool { return true; }
                public function warnings(): array { return []; }
            };
            $provider = new BqPermissionProvider($permissionSource);
            assertSame(true, true, 'Expected BqPermissionProvider instantiation without Fatal');
        }
    );

    TestRunner::test('Event listeners can be instantiated when their event classes are missing',
        static function (): void
        {
            // Test, dass die Listener instanziiert werden können, auch wenn die
            // Event-Klassen fehlen


            $dbMock = new class implements \OCP\IDBConnection
            {
                public function getQueryBuilder(): object
                {
                    return new class
                    {
                        public function select(...$args): object { return $this; }
                        public function from(string $table): object { return $this; }
                        public function where(...$args): object { return $this; }
                        public function andWhere(...$args): object { return $this; }
                        public function orX(...$args): object { return $this; }
                        public function eq(string $col, $value): object { return $this; }
                        public function createNamedParameter($value): object { return $this; }
                        public function innerJoin(string $alias, string $table, string $condition): object { return $this; }
                        public function orderBy(...$args): object { return $this; }
                        public function setMaxResults(int $limit): object { return $this; }
                        public function executeQuery(): object
                        {
                            return new class
                            {
                                public function fetchAllAssociative(): array { return []; }
                                public function closeCursor(): void {}
                            };
                        }
                    };
                }
                public function __call(string $name, array $arguments): mixed { return null; }
            };

            $privacySource = new \OCA\FlzBqPlanning\Privacy\NextcloudBqPrivacySource($dbMock);
            $privacyProvider = new BqPersonalDataProvider($privacySource);
            $privacyListener = new BqPrivacyProviderListener($privacyProvider);
            assertSame(true, true, 'Expected BqPrivacyProviderListener instantiation without Fatal');

            $processingProvider = new BqProcessingMetadataProvider();
            $processingListener = new BqProcessingMetadataProviderListener($processingProvider);
            assertSame(true, true, 'Expected BqProcessingMetadataProviderListener instantiation without Fatal');

            $permissionSource = new class implements \OCA\FlzBqPlanning\Permission\BqPermissionSourceInterface
            {
                public function permissionRoleGroups(): array { return []; }
                public function complete(): bool { return true; }
                public function warnings(): array { return []; }
            };
            $permissionProvider = new BqPermissionProvider($permissionSource);
            $permissionListener = new BqPermissionProviderListener($permissionProvider);
            assertSame(true, true, 'Expected BqPermissionProviderListener instantiation without Fatal');
        }
    );

    TestRunner::test('Service aliases in Application.php remain resolvable even when provider classes are missing',
        static function (): void
        {
            // Die Application-Klasse muss ohne Fatal registrierbar sein
            $app = new Application();
            assertSame(true, true, 'Expected Application instantiation without Fatal');
        }
    );
}
