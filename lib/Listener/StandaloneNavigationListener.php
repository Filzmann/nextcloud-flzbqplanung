<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Listener;

use OCP\App\IAppManager;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;
use OCP\INavigationManager;
use OCP\Server;
use Throwable;

/** @template-implements IEventListener<LoadAdditionalEntriesEvent> */
final class StandaloneNavigationListener implements IEventListener {
    private const SUITE_APP_ID = 'orgsuite';

    public function __construct(
        private IUserSession $userSession,
        private IAppManager $appManager,
        private INavigationManager $navigation,
        private IURLGenerator $url,
        private IL10N $l10n,
    ) {
    }

    public function handle(Event $event): void {
        if (!$event instanceof LoadAdditionalEntriesEvent) {
            return;
        }
        $user = $this->userSession->getUser();
        if ($user === null) {
            return;
        }

        // If orgsuite is NOT enabled for this user, show our own navigation entry
        if (!$this->appManager->isEnabledForUser(self::SUITE_APP_ID, $user)) {
            $this->registerStandaloneEntry();
            return;
        }

        // OrgSuite IS enabled for this user
        // Check the SuiteMenuCapability: if menu_enabled === false, show our own entry
        // If capability is missing or throws, default to current behavior (no entry)
        try {
            /** @var \OC\CapabilitiesManager $manager */
            $manager = Server::get('\OC\CapabilitiesManager');
            $capabilities = $manager->getCapabilities();
            
            // Defensively check for the orgsuite capability and menu_enabled flag
            if (isset($capabilities['orgsuite']['menu_enabled']) 
                && $capabilities['orgsuite']['menu_enabled'] === false) {
                $this->registerStandaloneEntry();
                return;
            }
        } catch (Throwable) {
            // Capability access failed (old orgsuite version, missing class, etc.)
            // Default to current behavior: don't show our own entry
        }

        // Default: orgsuite is enabled and (capability missing or menu_enabled !== false)
        // Don't show our own entry, orgsuite handles navigation
    }

    private function registerStandaloneEntry(): void {
        $this->navigation->add(fn(): array => [
            'id' => 'flzbqplanung',
            'type' => INavigationManager::TYPE_APPS,
            'app' => 'flzbqplanung',
            'href' => $this->url->linkToRoute('flzbqplanung.page.index'),
            'icon' => $this->url->imagePath('flzbqplanung', 'app.svg'),
            'name' => $this->l10n->t('BQ-Planer'),
            'order' => 85,
        ]);
    }
}
