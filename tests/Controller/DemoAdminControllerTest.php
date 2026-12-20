<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use OCA\FlzBqPlanning\Controller\DemoAdminController;
    use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
    use OCP\AppFramework\Http;
    use OCP\IGroupManager;
    use OCP\IRequest;
    use OCP\IUser;
    use OCP\IUserSession;
    use Psr\Log\LoggerInterface;

    final class BqDemoControllerPack implements DemoContentPackInterface {
        public int $installCalls = 0;
        public int $cleanupCalls = 0;
        public bool $throwOnInstall = false;
        public function packId(): string { return 'flzbqplanung-demo'; }
        public function install(): array {
            $this->installCalls++;
            if ($this->throwOnInstall) {
                throw new \RuntimeException('synthetic-secret darf nicht in die Antwort gelangen');
            }
            return ['accounts' => ['createdUsers' => 1], 'runs' => [1, 2], 'modules' => 5];
        }
        public function cleanup(): array {
            $this->cleanupCalls++;
            return ['deletedRuns' => 2, 'deletedUsers' => 1, 'deletedGroups' => 1, 'keptGroups' => []];
        }
        public function isActive(): bool { return $this->installCalls > $this->cleanupCalls; }
        public function setActive(bool $active): void {}
    }

    final class BqDemoControllerUser implements IUser {
        public function getUID(): string { return 'admin-test'; }
    }

    final class BqDemoControllerSession implements IUserSession {
        public function __construct(private bool $loggedIn) {}
        public function getUser(): ?IUser {
            return $this->loggedIn ? new BqDemoControllerUser() : null;
        }
    }

    final class BqDemoControllerGroups implements IGroupManager {
        public bool $admin = true;
        public function isAdmin(string $uid): bool { return $this->admin && $uid === 'admin-test'; }
        public function isInGroup(string $uid, string $gid): bool { return false; }
        public function get(string $gid): ?\OCP\IGroup { return null; }
    }

    final class BqDemoControllerLogger implements LoggerInterface {
        /** @var list<array<string,mixed>> */
        public array $errors = [];
        public function warning(string $message, array $context = []): void {}
        public function error(string $message, array $context = []): void { $this->errors[] = ['message' => $message, 'context' => $context]; }
    }

    TestRunner::test('demo admin controller enforces admin check, strict confirmation and leak-free errors', static function (): void {
        $request = new class implements IRequest {};
        $groups = new BqDemoControllerGroups();
        $logger = new BqDemoControllerLogger();
        $pack = new BqDemoControllerPack();
        $controller = new DemoAdminController($request, new BqDemoControllerSession(true), $groups, $pack, $logger);

        // 400: unbestätigt, keine Mutation
        $unconfirmed = $controller->install(false);
        assertSame(Http::STATUS_BAD_REQUEST, $unconfirmed->getStatus(), 'Unbestätigte Installation muss HTTP 400 liefern');
        assertSame(0, $pack->installCalls, 'Unbestätigte Installation darf den Pack nicht ausführen');

        // 200: bestätigt
        $confirmed = $controller->install(true);
        assertSame(200, $confirmed->getStatus());
        assertSame(1, $pack->installCalls);
        assertSame([1, 2], $confirmed->getData()['result']['runs'] ?? null);

        // manipulierte Bestätigungen dürfen nicht durchgehen
        foreach (['true', '1', 1, null, 'yes'] as $manipulated) {
            $response = $controller->install($manipulated);
            assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus(), 'Nur das JSON-Boolean true darf bestätigen');
            assertSame(1, $pack->installCalls);
        }

        // 403: Nicht-Admin, keine Mutation (auch nicht bei cleanup)
        $groups->admin = false;
        $forbidden = $controller->install(true);
        assertSame(Http::STATUS_FORBIDDEN, $forbidden->getStatus());
        assertSame(1, $pack->installCalls, 'Nicht-Admin-Install darf ohne Mutation abgelehnt werden');
        $forbiddenCleanup = $controller->cleanup(true);
        assertSame(Http::STATUS_FORBIDDEN, $forbiddenCleanup->getStatus());
        assertSame(0, $pack->cleanupCalls, 'Nicht-Admin-Cleanup darf ohne Mutation abgelehnt werden');

        // 403: nicht eingeloggt
        $controllerNoLogin = new DemoAdminController($request, new BqDemoControllerSession(false), $groups, $pack, $logger);
        assertSame(Http::STATUS_FORBIDDEN, $controllerNoLogin->install(true)->getStatus());
        assertSame(1, $pack->installCalls);

        // 200 cleanup für Admin
        $groups->admin = true;
        $cleanup = $controller->cleanup(true);
        assertSame(200, $cleanup->getStatus());
        assertSame(1, $pack->cleanupCalls);
        assertSame(2, $cleanup->getData()['result']['deletedRuns'] ?? null);
        assertSame(Http::STATUS_BAD_REQUEST, $controller->cleanup(false)->getStatus());
        assertSame(1, $pack->cleanupCalls);

        // 500 ohne technische Details in der Antwort, nur im Log
        $pack->throwOnInstall = true;
        $failed = $controller->install(true);
        assertSame(Http::STATUS_INTERNAL_SERVER_ERROR, $failed->getStatus());
        assertTrue(str_contains(json_encode($failed->getData()), 'synthetic-secret') === false, 'Interne Fehlerdetails duerfen nicht in die API-Antwort gelangen');
        assertSame(1, count($logger->errors), 'Der Fehler muss serverseitig protokolliert werden');
    });
}
