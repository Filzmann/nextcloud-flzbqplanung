<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IUser::class)) {
        interface IUser {
            public function getUID(): string;
            public function getBackendClassName(): string;
            public function canChangePassword(): bool;
            public function canChangeDisplayName(): bool;
            public function setPassword(string $password): bool;
            public function setDisplayName(string $displayName): void;
            public function delete(): bool;
        }
    }
    if (!interface_exists(IUserManager::class)) {
        interface IUserManager {
            public function get(string $userId): ?IUser;
            public function createUser(string $uid, string $password): ?IUser;
        }
    }
    if (!interface_exists(IGroupManager::class)) {
        interface IGroupManager {
            public function isAdmin(string $uid): bool;
            public function get(string $gid): ?IGroup;
            public function createGroup(string $gid): ?IGroup;
        }
    }
    if (!interface_exists(IAppConfig::class)) {
        interface IAppConfig {
            public function getValueInt(string $appId, string $key, int $default): int;
            public function getValueString(string $appId, string $key, string $default): string;
            public function setValueInt(string $appId, string $key, int $value): void;
            public function setValueString(string $appId, string $key, string $value): void;
        }
    }
}

namespace OCP\AppFramework\Utility {
    if (!interface_exists(ITimeFactory::class)) {
        interface ITimeFactory {
            public function getTime(): int;
            public function now(): \DateTimeImmutable;
        }
    }
}

namespace FlzBqPlanning\Tests {
    use DateTimeImmutable;
    use FlzBqPlanning\Tests\Support\InMemoryDatabase;
    use OCA\FlzBqPlanning\Repository\CurriculumTemplateRepository;
    use OCA\FlzBqPlanning\Repository\RunRepository;
    use OCA\FlzBqPlanning\Service\BqDemoPackService;
    use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
    use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\Service\DemoAccountProvisioningService;
    use OCP\AppFramework\Utility\ITimeFactory;
    use OCP\IAppConfig;
    use OCP\IGroup;
    use OCP\IGroupManager;
    use OCP\IUser;
    use OCP\IUserManager;

    final class BqDemoAppConfig implements IAppConfig {
        /** @var array<string, array<string, mixed>> */
        public array $values = [];
        public function getValueInt(string $appId, string $key, int $default): int {
            return (int)($this->values[$appId][$key] ?? $default);
        }
        public function getValueString(string $appId, string $key, string $default): string {
            return (string)($this->values[$appId][$key] ?? $default);
        }
        public function setValueInt(string $appId, string $key, int $value): void {
            $this->values[$appId][$key] = $value;
        }
        public function setValueString(string $appId, string $key, string $value): void {
            $this->values[$appId][$key] = $value;
        }
        public function deleteKey(string $appId, string $key): void {
            unset($this->values[$appId][$key]);
        }
        public function getValueBool(string $appId, string $key, bool $default = false): bool {
            return (bool)($this->values[$appId][$key] ?? $default);
        }
        public function setValueBool(string $appId, string $key, bool $value): void {
            $this->values[$appId][$key] = $value;
        }
    }

    final class BqDemoUser implements IUser {
        public bool $deleted = false;
        public function __construct(public string $uid) {}
        public function getUID(): string { return $this->uid; }
        public function getBackendClassName(): string { return 'Database'; }
        public function canChangePassword(): bool { return true; }
        public function canChangeDisplayName(): bool { return true; }
        public function setPassword(string $password): bool { return true; }
        public function setDisplayName(string $displayName): void {}
        public function delete(): bool { $this->deleted = true; return true; }
    }

    final class BqDemoUserManager implements IUserManager {
        /** @var array<string, BqDemoUser> */
        public array $users = [];
        public function userExists($uid) { return isset($this->users[(string)$uid]) && !$this->users[(string)$uid]->deleted; }
        public function get(string $userId): ?IUser {
            $user = $this->users[$userId] ?? null;
            return $user === null || $user->deleted ? null : $user;
        }
        public function createUser(string $uid, string $password): ?IUser {
            $user = new BqDemoUser($uid);
            $this->users[$uid] = $user;
            return $user;
        }
    }

    final class BqDemoGroup implements IGroup {
        /** @var array<string, IUser> */
        public array $members = [];
        public bool $deleted = false;
        public function __construct(public string $gid) {}
        public function getGID(): string { return $this->gid; }
        public function canAddUser(): bool { return true; }
        public function canRemoveUser(): bool { return true; }
        public function addUser(IUser $user): void { $this->members[$user->getUID()] = $user; }
        public function removeUser(IUser $user): void { unset($this->members[$user->getUID()]); }
        public function inGroup(IUser $user): bool { return isset($this->members[$user->getUID()]); }
        public function getUsers(): array { return array_values($this->members); }
        public function delete(): bool { $this->deleted = true; return true; }
    }

    final class BqDemoGroupManager implements IGroupManager {
        /** @var array<string, BqDemoGroup> */
        public array $groups = [];
        public function isAdmin(string $uid): bool { return false; }
        public function isInGroup(string $uid, string $gid): bool {
            $group = $this->groups[$gid] ?? null;
            return $group !== null && isset($group->members[$uid]);
        }
        public function get(string $gid): ?IGroup {
            $group = $this->groups[$gid] ?? null;
            return $group === null || $group->deleted ? null : $group;
        }
        public function createGroup(string $gid): ?IGroup {
            $group = new BqDemoGroup($gid);
            $this->groups[$gid] = $group;
            return $group;
        }
    }

    final class BqDemoClock implements ITimeFactory {
        public function getTime(): int { return 1786096800; }
        public function now(): DateTimeImmutable { return new DateTimeImmutable('@' . $this->getTime()); }
    }

    function bqDemoPack(InMemoryDatabase &$db = null, BqDemoAppConfig &$config = null, BqDemoUserManager &$users = null, BqDemoGroupManager &$groups = null): BqDemoPackService {
        $db = new InMemoryDatabase();
        $config = new BqDemoAppConfig();
        $users = new BqDemoUserManager();
        $groups = new BqDemoGroupManager();
        $clock = new BqDemoClock();
        $runs = new RunRepository($db, $clock, new CurriculumTemplateRepository($db, $clock, $config));
        return new BqDemoPackService(new DemoAccountProvisioningService($users, $groups, $config), $runs, $config);
    }

    TestRunner::test('BQ demo pack implements the V1 contract and installs only synthetic app data plus one demo account', static function (): void {
        $pack = bqDemoPack($db, $config, $users, $groups);
        assertTrue($pack instanceof DemoContentPackInterface, 'BqDemoPackService muss DemoContentPackInterface implementieren');
        assertSame('flzbqplanung-demo', $pack->packId());
        assertTrue(!$pack->isActive(), 'Vor der Installation darf der Demo-Content nicht aktiv sein');

        $result = $pack->install();
        assertSame(1, $result['accounts']['createdUsers'] ?? 0, 'Genau ein synthetisches Demokonto wird provisioniert');
        assertSame(2, count($result['runs'] ?? []), 'Zwei synthetische Demo-Durchläufe werden angelegt');
        assertTrue(($result['modules'] ?? 0) >= 4, 'Demo-Durchläufe tragen synthetische Module');
        assertTrue($pack->isActive(), 'Nach install() ist der Demo-Content aktiv');
        assertTrue($config->getValueBool('flzbqplanung', 'demo_content_active', false), 'setActive setzt den app-eigenen AppConfig-Status');

        assertTrue($users->get('flz-demo-bq-planung') !== null, 'Demokonto flz-demo-bq-planung fehlt');
        assertTrue($groups->get('flz-demo-bq') === null, 'Demo-Gruppe flz-demo-bq darf nicht automatisch angelegt werden');
        assertTrue(in_array('flz-demo-bq', $result['accounts']['proposedGroups'] ?? [], true), 'Demo-Gruppe flz-demo-bq muss als Neuanlage-Vorschlag gemeldet werden');

        $runs = $db->rows['flz_bq_runs'] ?? [];
        assertSame(2, count($runs), 'Es duerfen nur app-eigene Demo-Runs existieren');
        foreach ($runs as $run) {
            assertSame('flz-demo-bq-planung', (string)$run['created_by'], 'Demo-Runs gehoeren ausschliesslich dem Demokonto');
            assertSame('draft', (string)$run['status'], 'Demo-Runs bleiben im Status draft und werden nie an Recruitment gemeldet (ZM-07)');
        }
        assertTrue(count($db->rows['flz_bq_modules'] ?? []) >= 4, 'Demo-Module fehlen');
    });

    TestRunner::test('BQ demo pack install is idempotent and cleanup removes app data and demo accounts but never foreign data', static function (): void {
        $pack = bqDemoPack($db, $config, $users, $groups);
        // Fremde Daten, die niemals angefasst werden duerfen.
        $foreignUser = $users->createUser('real-user', 'secret');
        $foreignGroup = $groups->createGroup('fremde-gruppe');
        $foreignGroup->addUser($foreignUser);
        $foreignRunId = (new RunRepository($db, new BqDemoClock(), new CurriculumTemplateRepository($db, new BqDemoClock(), $config)))->createRun([
            'label' => 'Echter Durchlauf', 'startsOn' => '2026-09-04', 'endsOn' => '2026-09-14',
            'capacity' => 10, 'templateSkipAutoAssign' => true, 'createdBy' => 'real-user',
        ]);

        $pack->install();
        $second = $pack->install();
        assertSame(0, count($second['runs'] ?? []), 'Eine wiederholte install() darf keine Demo-Runs duplizieren');
        assertSame(3, count($db->rows['flz_bq_runs'] ?? []), 'install() muss idempotent sein (2 Demo-Runs + 1 Fremd-Run)');

        $cleaned = $pack->cleanup();
        assertSame(2, $cleaned['deletedRuns'] ?? -1, 'cleanup() entfernt beide Demo-Runs');
        assertSame(1, $cleaned['deletedUsers'] ?? -1, 'cleanup() entfernt das registrierte Demokonto');
        assertTrue(!$pack->isActive(), 'Nach cleanup() ist der Demo-Content inaktiv');
        assertSame(1, count($db->rows['flz_bq_runs'] ?? []), 'Nur der Fremd-Run darf uebrig bleiben');
        assertSame($foreignRunId, (int)($db->rows['flz_bq_runs'][0]['id'] ?? 0), 'Fremde Runs duerfen nicht geloescht werden');
        assertSame([], $db->rows['flz_bq_modules'] ?? [], 'Demo-Module werden vollstaendig entfernt');
        assertTrue($users->get('flz-demo-bq-planung') === null, 'Demokonto wurde entfernt');
        assertTrue($users->get('real-user') !== null && !$foreignUser->deleted, 'Fremdes Konto darf nicht entfernt werden');
        assertTrue($groups->get('fremde-gruppe') !== null && !$foreignGroup->deleted && $foreignGroup->inGroup($foreignUser), 'Fremde Gruppe darf nicht entfernt oder geleert werden');

        $again = $pack->cleanup();
        assertSame(0, $again['deletedRuns'] ?? -1, 'Wiederholtes cleanup() ist idempotent');
        assertSame(0, $again['deletedUsers'] ?? -1, 'Wiederholtes cleanup() entfernt keine Konten erneut');
        assertSame(1, count($db->rows['flz_bq_runs'] ?? []), 'Fremd-Run bleibt auch beim idempotenten Cleanup erhalten');
    });

    TestRunner::test('BQ demo pack setActive touches only its own app config key', static function (): void {
        $pack = bqDemoPack($db, $config, $users, $groups);
        $pack->setActive(true);
        assertTrue($config->getValueBool('flzbqplanung', 'demo_content_active', false));
        assertTrue(!isset($config->values['flzplaner']), 'setActive darf keine fremden App-Config-Werte schreiben');
        $pack->setActive(false);
        assertTrue(!$pack->isActive());
    });
}
