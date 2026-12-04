<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Controller;

use OCA\FlzBqPlanning\AppInfo\Application;
use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessController as SharedTemporaryAdminAccessController;
use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManager;
use OCP\IRequest;
use OCP\IL10N;
use Psr\Log\LoggerInterface;

/**
 * Dünner DI-Adapter: Die eigentliche Vollzugriffs-API liegt im Kategorie-A-Bundle
 * (ADR 0004); diese Klasse reicht nur die appId durch, damit die Routen unchanged bleiben.
 */
final class TemporaryAdminAccessController extends SharedTemporaryAdminAccessController
{
    public function __construct(
        IRequest $request,
        TemporaryAdminAccessManager $manager,
        LoggerInterface $logger,
        ?IL10N $l10n = null,
    ) {
        parent::__construct(Application::APP_ID, $request, $manager, $logger, $l10n);
    }
}
