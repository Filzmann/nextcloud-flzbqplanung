<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\AppInfo;

use OCA\FlzBqPlanning\Listener\ApplicationHiredListener;
use OCA\FlzBqPlanning\Listener\StandaloneNavigationListener;
use OCA\FlzRecruitment\PublicApi\V1\ApplicationHiredEvent;
use OCA\FlzBqPlanning\Contract\BlockedPeriodProvider;
use OCA\FlzBqPlanning\Contract\OrganizationSnapshotSource;
use OCA\FlzBqPlanning\Contract\TeachingStore;
use OCA\FlzBqPlanning\Service\CalendarBlockedPeriodProvider;
use OCA\FlzBqPlanning\Service\UnifiedOrganizationSnapshotSource;
use OCA\FlzBqPlanning\Privacy\BqPrivacyProviderListener;
use OCA\FlzBqPlanning\Privacy\BqProcessingMetadataProviderListener;
use OCA\FlzBqPlanning\Privacy\BqPrivacySource;
use OCA\FlzBqPlanning\Privacy\NextcloudBqPrivacySource;
use OCA\FlzBqPlanning\Permission\BqPermissionProviderListener;
use OCA\FlzBqPlanning\Permission\BqPermissionSourceInterface;
use OCA\FlzBqPlanning\Permission\NextcloudBqPermissionSource;
use OCA\FlzBqPlanning\Repository\TeachingRepository;
use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\AdminAccess\DbTemporaryAdminAccessRepository;
use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\AdminAccess\GroupTemporaryAdminAccessManagerPolicy;
use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessChecker;
use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManager;
use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManagerPolicy;
use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessRepositoryInterface;
use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessService;
use OCA\FlzDataProtection\PublicApi\V1\RegisterPersonalDataProvidersEvent;
use OCA\FlzDataProtection\PublicApi\V1\RegisterProcessingMetadataProvidersEvent;
use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionProvidersEvent;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\IDBConnection;
use OCP\Lock\ILockingProvider;
use OCP\IGroupManager;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

final class Application extends App implements IBootstrap
{
    public const APP_ID = 'flzbqplanung';

    public function __construct(array $urlParams = [])
    {
        require_once dirname(__DIR__, 2) . '/vendor/flz-shared/php/vendor/autoload.php';
        parent::__construct(self::APP_ID, $urlParams);
    }

    public function register(IRegistrationContext $context): void
    {
        $context->registerEventListener(LoadAdditionalEntriesEvent::class, StandaloneNavigationListener::class);

        // Nur registrieren, wenn die Event-Klassen existieren (Provider-Apps fehlen = Standalone-Zustand)
        if (class_exists(ApplicationHiredEvent::class))
        {
            $context->registerEventListener(ApplicationHiredEvent::class, ApplicationHiredListener::class);
        }

        if (class_exists(RegisterPersonalDataProvidersEvent::class))
        {
            $context->registerEventListener(RegisterPersonalDataProvidersEvent::class, BqPrivacyProviderListener::class);
        }

        if (class_exists(RegisterProcessingMetadataProvidersEvent::class))
        {
            $context->registerEventListener(RegisterProcessingMetadataProvidersEvent::class, BqProcessingMetadataProviderListener::class);
        }

        if (class_exists(RegisterPermissionProvidersEvent::class))
        {
            $context->registerEventListener(RegisterPermissionProvidersEvent::class, BqPermissionProviderListener::class);
        }

        $context->registerServiceAlias(BlockedPeriodProvider::class, CalendarBlockedPeriodProvider::class);
        $context->registerServiceAlias(OrganizationSnapshotSource::class, UnifiedOrganizationSnapshotSource::class);
        $context->registerServiceAlias(TeachingStore::class, TeachingRepository::class);
        $context->registerServiceAlias(BqPrivacySource::class, NextcloudBqPrivacySource::class);
        $context->registerServiceAlias(BqPermissionSourceInterface::class, NextcloudBqPermissionSource::class);
        // App-lokaler Admin-Vollzugriff (ADR 0004) kommt aus dem Kategorie-A-Bundle;
        // Tabelle und Manager-Gruppe bleiben app-lokal konfiguriert.
        $context->registerService(DbTemporaryAdminAccessRepository::class, static fn($c): DbTemporaryAdminAccessRepository => new DbTemporaryAdminAccessRepository($c->get(IDBConnection::class), 'flz_bq_admin_access', $c->get(ILockingProvider::class)));
        $context->registerServiceAlias(TemporaryAdminAccessRepositoryInterface::class, DbTemporaryAdminAccessRepository::class);
        $context->registerService(GroupTemporaryAdminAccessManagerPolicy::class, static fn($c): GroupTemporaryAdminAccessManagerPolicy => new GroupTemporaryAdminAccessManagerPolicy($c->get(IGroupManager::class), 'Datenschutzbeauftragte'));
        $context->registerServiceAlias(TemporaryAdminAccessManagerPolicy::class, GroupTemporaryAdminAccessManagerPolicy::class);
        $context->registerServiceAlias(TemporaryAdminAccessChecker::class, TemporaryAdminAccessService::class);
        $context->registerServiceAlias(TemporaryAdminAccessManager::class, TemporaryAdminAccessService::class);
    }

    public function boot(IBootContext $context): void
    {
    }
}
