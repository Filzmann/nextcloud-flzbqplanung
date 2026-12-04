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
namespace OC {
    if (!class_exists(CapabilitiesManager::class)) {
        class CapabilitiesManager {
            /** @return array<string, mixed> */
            public function getCapabilities(bool $public = false, bool $initialState = false): array { return []; }
        }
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
    // Korrekte NC-Schnittstelle: OCP\INavigationManager (nicht die Variante unter
    // OCP\Navigation), TYPE_APPS === 'link' wie im NC-Kern (lib/public/INavigationManager.php).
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
    use OC\CapabilitiesManager;
    use OCP\EventDispatcher\Event;
    use OCP\IL10N;
    use OCP\INavigationManager;
    use OCP\IURLGenerator;
    use OCP\IUser;
    use OCP\IUserSession;
    use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

    // Test fixtures
    $l10n = new class implements IL10N {
        public array $calls = [];
        public function t(string $text, array $parameters = []): string { $this->calls[] = [$text, $parameters]; return $text; }
    };
    $user = new class implements IUser { public function getUID(): string { return 'navigation-user'; } };
    $session = new class($user) implements IUserSession { public function __construct(private ?IUser $user) {} public function getUser(): ?IUser { return $this->user; } };
    $noSession = new class implements IUserSession { public function getUser(): ?IUser { return null; } };
    $url = new class implements IURLGenerator {
        public function linkToRoute(string $routeName, array $arguments = []): string { return $routeName; }
        public function imagePath(string $appName, string $file): string { return "$appName/$file"; }
    };

    function createAppManager(bool $orgsuiteEnabled): IAppManager {
        return new class($orgsuiteEnabled) implements IAppManager {
            public function __construct(private bool $enabled) {}
            public function isEnabledForUser($appId, $user = null): bool { return $this->enabled && $appId === 'orgsuite'; }
            public function getAppInstalledVersions(bool $onlyEnabled = false): array { return []; }
            public function getEnabledApps(): array { return []; }
        };
    }

    /** Capabilities-Manager-Mock (optionally throwing). */
    function createCapabilitiesManager(array $capabilities, bool $throws = false): CapabilitiesManager {
        return new class($capabilities, $throws) extends CapabilitiesManager {
            public function __construct(private array $capabilities, private bool $throws) {}
            public function getCapabilities(bool $public = false, bool $initialState = false): array {
                if ($this->throws) { throw new \RuntimeException('capabilities broken'); }
                return $this->capabilities;
            }
        };
    }

    function createNavigationManager(): INavigationManager {
        return new class implements INavigationManager {
            public array $entries = [];
            public function add(callable $entry): void { $this->entries[] = $entry; }
        };
    }

    function assertNavigationCount(INavigationManager $nav, int $expected, string $label): void {
        if (count($nav->entries) !== $expected) {
            throw new RuntimeException("$label: erwartet $expected Navigationseinträge, gefunden " . count($nav->entries));
        }
    }

    function assertNavigationEntry(INavigationManager $nav, int $index, array $expected, string $label): void {
        $entry = ($nav->entries[$index] ?? static fn(): array => [])();
        if ($entry !== $expected) {
            throw new RuntimeException("$label: Navigationseintrag weicht ab: " . var_export($entry, true));
        }
    }

    /** Exakt bisheriger Navigationseintrag der App (semantisch byte-identisch). */
    $expectedEntry = [
        'id' => 'flzbqplanung',
        'type' => INavigationManager::TYPE_APPS,
        'app' => 'flzbqplanung',
        'href' => 'flzbqplanung.page.index',
        'icon' => 'flzbqplanung/app.svg',
        'name' => 'BQ-Planer',
        'order' => 85,
    ];
    if (INavigationManager::TYPE_APPS !== 'link') {
        throw new RuntimeException('Stub-Vertrag verletzt: INavigationManager::TYPE_APPS muss \'link\' sein.');
    }

    // Test (0): fremdes Event wird ignoriert.
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($session, createAppManager(false), $nav, createCapabilitiesManager([]), $url, $l10n);
    $listener->handle(new Event());
    assertNavigationCount($nav, 0, 'Test (0) fremdes Event');

    // Test (0b): kein eingeloggter Nutzer -> keine Navigation.
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($noSession, createAppManager(false), $nav, createCapabilitiesManager([]), $url, $l10n);
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 0, 'Test (0b) ohne Session');

    // Test (a): orgsuite deaktiviert -> eigener Eintrag (bisheriges Verhalten), lokalisierter Name.
    $nav = createNavigationManager();
    $l10n->calls = [];
    $listener = new StandaloneNavigationListener($session, createAppManager(false), $nav, createCapabilitiesManager([]), $url, $l10n);
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 1, 'Test (a)');
    assertNavigationEntry($nav, 0, $expectedEntry, 'Test (a)');
    if ($l10n->calls !== [['BQ-Planer', []]]) {
        throw new RuntimeException('Test (a): Name des Navigationseintrags ist nicht lokalisiert (IL10N::t mit "BQ-Planer").');
    }

    // Test (b): orgsuite aktiv + menu_enabled=true -> kein eigener Eintrag.
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($session, createAppManager(true), $nav, createCapabilitiesManager(['orgsuite' => ['menu_enabled' => true]]), $url, $l10n);
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 0, 'Test (b)');

    // Test (c): orgsuite aktiv + menu_enabled=false -> eigener Eintrag.
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($session, createAppManager(true), $nav, createCapabilitiesManager(['orgsuite' => ['menu_enabled' => false]]), $url, $l10n);
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 1, 'Test (c)');
    assertNavigationEntry($nav, 0, $expectedEntry, 'Test (c)');

    // Test (d): orgsuite aktiv + Capability-Zugriff wirft -> kein eigener Eintrag (defensiver Default).
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($session, createAppManager(true), $nav, createCapabilitiesManager([], throws: true), $url, $l10n);
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 0, 'Test (d)');

    // Test (d2): orgsuite aktiv + Capability fehlt komplett -> kein eigener Eintrag.
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($session, createAppManager(true), $nav, createCapabilitiesManager([]), $url, $l10n);
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 0, 'Test (d2)');

    // Test (e): orgsuite aktiv + menu_enabled=true + menu_apps.flz enthält flzbqplanung -> kein eigener Eintrag.
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($session, createAppManager(true), $nav, createCapabilitiesManager(['orgsuite' => ['menu_enabled' => true, 'menu_apps' => ['flz' => ['flzcalendar', 'flzbqplanung'], 'br' => ['brtop']]]]), $url, $l10n);
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 0, 'Test (e)');

    // Test (f): orgsuite aktiv + menu_enabled=true + menu_apps.flz ohne flzbqplanung -> eigener Eintrag (Fallback gegen stilles Verschwinden, SuiteMenu-Vertrag 2026-12-01).
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($session, createAppManager(true), $nav, createCapabilitiesManager(['orgsuite' => ['menu_enabled' => true, 'menu_apps' => ['flz' => ['flzcalendar', 'flzplaner'], 'br' => ['brtop']]]]), $url, $l10n);
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 1, 'Test (f)');
    assertNavigationEntry($nav, 0, $expectedEntry, 'Test (f)');

    // Test (g): orgsuite aktiv + menu_enabled=true + menu_apps fehlt (alte OrgSuite) -> kein eigener Eintrag (Abwärtskompatibilität).
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($session, createAppManager(true), $nav, createCapabilitiesManager(['orgsuite' => ['menu_enabled' => true]]), $url, $l10n);
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 0, 'Test (g)');

    // Test (h): menu_enabled ist kein bool -> ungültige Capability, kein eigener Eintrag.
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($session, createAppManager(true), $nav, createCapabilitiesManager(['orgsuite' => ['menu_enabled' => 'yes', 'menu_apps' => ['flz' => []]]]), $url, $l10n);
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 0, 'Test (h)');

    // Test (i): null CapabilitiesManager (Fallback-Reader) + orgsuite deaktiviert -> eigener Eintrag.
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($session, createAppManager(false), $nav, null, $url, $l10n);
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 1, 'Test (i)');
    assertNavigationEntry($nav, 0, $expectedEntry, 'Test (i)');

    // Test (j): null CapabilitiesManager (Fallback-Reader) + orgsuite aktiv -> kein eigener Eintrag.
    $nav = createNavigationManager();
    $listener = new StandaloneNavigationListener($session, createAppManager(true), $nav, null, $url, $l10n);
    $listener->handle(new LoadAdditionalEntriesEvent());
    assertNavigationCount($nav, 0, 'Test (j)');

    echo "Filzmann BQ-Planer standalone navigation test passed\n";
}
