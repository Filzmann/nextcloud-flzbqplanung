<?php

declare(strict_types=1);

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) {
        class Event {}
        interface IEventListener { public function handle(Event $event): void; }
    }
}
namespace OCP\Navigation\Events {
    if (!class_exists(LoadAdditionalEntriesEvent::class)) {
        class LoadAdditionalEntriesEvent extends \OCP\EventDispatcher\Event {}
    }
}
namespace OCP {
    if (!interface_exists(IUser::class)) {
        interface IUser { public function getUID(): string; }
    }
    if (!interface_exists(IUserSession::class)) {
        interface IUserSession { public function getUser(): ?IUser; }
    }
    if (!interface_exists(IURLGenerator::class)) {
        interface IURLGenerator { public function linkToRoute(string $routeName, array $arguments = []): string; public function imagePath(string $appName, string $file): string; }
    }
    if (!interface_exists(IL10N::class)) {
        interface IL10N { public function t(string $text, array $parameters = []): string; }
    }
    if (!interface_exists(INavigationManager::class)) {
        interface INavigationManager { public const TYPE_APPS = 'link'; public function add(callable $entry): void; }
    }
}
namespace OCP\App {
    if (!interface_exists(IAppManager::class)) {
        interface IAppManager { public function isEnabledForUser($appId, $user = null); }
    }
}

namespace {

    use OCA\FlzBqPlanning\Listener\StandaloneNavigationListener;
    use OCP\App\IAppManager;
    use OCP\IL10N;
    use OCP\IURLGenerator;
    use OCP\IUser;
    use OCP\IUserSession;
    use OCP\Navigation\Events\LoadAdditionalEntriesEvent;
    use OCP\INavigationManager;

    // Test case (a): orgsuite disabled -> own entry registered (existing behavior)
    $user = new class implements IUser { public function getUID(): string { return 'navigation-user'; } };
    $session = new class($user) implements IUserSession { public function __construct(private ?IUser $user) {} public function getUser(): ?IUser { return $this->user; } };
    $apps = new class implements IAppManager {
        public bool $suiteEnabled = false;
        public function isEnabledForUser($appId, $user = null): bool { return $appId === 'orgsuite' && $this->suiteEnabled; }
        public function getAppInstalledVersions(bool $onlyEnabled = false): array { return []; }
        public function getEnabledApps(): array { return []; }
    };
    $nav = new class implements INavigationManager { public array $entries = []; public function add(callable $entry): void { $this->entries[] = $entry; } };
    $url = new class implements IURLGenerator {
        public function linkToRoute(string $routeName, array $arguments = []): string { return $routeName; }
        public function imagePath(string $appName, string $file): string { return "$appName/$file"; }
    };
    $l10n = new class implements IL10N { public array $calls = []; public function t(string $text, array $parameters = []): string { $this->calls[] = [$text, $parameters]; return "translated:{$text}"; } };

    $listener = new StandaloneNavigationListener($session, $apps, $nav, $url, $l10n);
    $listener->handle(new LoadAdditionalEntriesEvent());
    $entry = ($nav->entries[0] ?? static fn(): array => [])();
    if (($entry['id'] ?? '') !== 'flzbqplanung' || ($entry['name'] ?? '') !== 'translated:BQ-Planer' || ($entry['href'] ?? '') !== 'flzbqplanung.page.index' || $l10n->calls !== [['BQ-Planer', []]]) {
        throw new RuntimeException('Standalone-BQ-Planer-Navigation ist nicht lokalisiert oder technisch stabil.');
    }

    // Test case (b): orgsuite enabled -> NO own entry (current behavior, should change with capability check)
    $nav->entries = [];
    $l10n->calls = [];
    $apps->suiteEnabled = true;
    $listener->handle(new LoadAdditionalEntriesEvent());
    if (count($nav->entries) !== 0) throw new RuntimeException('Aktive OrgSuite unterdrückt den BQ-Planer-Standalone-Einstieg nicht.');

    echo "Filzmann BQ-Planer standalone navigation test passed\n";
}
