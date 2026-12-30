<?php

declare(strict_types=1);

namespace Doctrine\DBAL\Platforms {
    if (!class_exists(MySQLPlatform::class)) {
        class MySQLPlatform {}
    }
}

namespace OCP\DB {
    if (!interface_exists(ISchemaWrapper::class)) {
        interface ISchemaWrapper {
            public function hasTable(string $name): bool;
            public function createTable(string $name): mixed;
            public function getTable(string $name): mixed;
        }
    }
    if (!class_exists(Types::class)) {
        final class Types {
            public const BIGINT = 'bigint';
            public const STRING = 'string';
            public const DATE_IMMUTABLE = 'date_immutable';
            public const DATETIME_IMMUTABLE = 'datetime_immutable';
            public const SMALLINT = 'smallint';
            public const INTEGER = 'integer';
            public const BOOLEAN = 'boolean';
            public const TEXT = 'text';
            public const DATE = 'date';
            public const DATETIME = 'datetime';
        }
    }
}

namespace OCP\Migration {
    if (!interface_exists(IOutput::class)) {
        interface IOutput {}
    }
    if (!class_exists(SimpleMigrationStep::class)) {
        abstract class SimpleMigrationStep {}
    }
}

namespace OCP {
    if (!interface_exists(IDBConnection::class)) {
        interface IDBConnection { public function getQueryBuilder(); }
    }
    if (!interface_exists(IAppConfig::class)) {
        interface IAppConfig {
            public function getValueInt(string $appId, string $key, int $default): int;
            public function getValueString(string $appId, string $key, string $default): string;
            public function setValueInt(string $appId, string $key, int $value): void;
            public function setValueString(string $appId, string $key, string $value): void;
        }
    }
    if (!interface_exists(IConfig::class)) {
        interface IConfig { public function getSystemValue(string $key, mixed $default = null): mixed; }
    }
    if (!class_exists(Server::class)) {
        final class Server {
            public static mixed $service = null;
            public static function get(string $class): mixed {
                return self::$service;
            }
        }
    }
}

namespace OCP\AppFramework\Utility {
    if (!interface_exists(ITimeFactory::class)) {
        interface ITimeFactory { public function now(): \DateTimeImmutable; }
    }
    if (!class_exists(Server::class)) {
        final class Server {
            public static mixed $service = null;
            public static function get(string $class): mixed {
                return self::$service;
            }
        }
    }
}

namespace FlzBqPlanning\Tests {

    use FlzBqPlanning\Tests\Support\InMemoryDatabase;
    use FlzBqPlanning\Tests\Support\InMemoryQueryBuilder;
    use OCP\DB\ISchemaWrapper;
    use OCP\Migration\IOutput;

    // CI-Coverage: Alle Migrationen (Version000001..000022) werden gegen ein
    // Schema-Double ausgefuehrt (changeSchema doppelt = idempotent, postSchemaChange
    // wo vorhanden). Backfills laufen gegen das InMemory-DB-Double bzw. einen
    // Server-Fake, der "Tabelle existiert nicht" meldet (frische Installation).

    final class CiMigrationColumn {
        public function __construct(public string $name, public string $type, public array $options = []) {}
        public function getName(): string { return $this->name; }
        public function getType(): string { return $this->type; }
        public function getLength(): ?int { return $this->options['length'] ?? null; }
        public function getNotnull(): bool { return (bool)($this->options['notnull'] ?? true); }
        public function getDefault(): mixed { return $this->options['default'] ?? null; }
        public function setType(string $type): self { $this->type = $type; return $this; }
        public function setNotnull(bool $notnull): self { $this->options['notnull'] = $notnull; return $this; }
        public function setLength(?int $length): self { $this->options['length'] = $length; return $this; }
        public function setDefault(mixed $default): self { $this->options['default'] = $default; return $this; }
        public function getUnsigned(): bool { return (bool)($this->options['unsigned'] ?? false); }
        public function getPrecision(): ?int { return $this->options['precision'] ?? null; }
        public function getScale(): ?int { return $this->options['scale'] ?? null; }
        public function getFixed(): ?bool { return $this->options['fixed'] ?? null; }
        public function getAutosize(): ?bool { return $this->options['autosize'] ?? null; }
        /** Fluente Setter/Getter-Fallback fuer Migration-Optionen. */
        public function __call(string $name, array $args): mixed {
            if (str_starts_with($name, 'set')) {
                $key = strtolower((string)preg_replace('/(?<!^)[A-Z]/', '_$0', substr($name, 3)));
                $this->options[$key] = $args[0] ?? null;
                return $this;
            }
            if (str_starts_with($name, 'get')) {
                $key = strtolower((string)preg_replace('/(?<!^)[A-Z]/', '_$0', substr($name, 3)));
                return $this->options[$key] ?? null;
            }
            throw new \LogicException('Unsupported column method ' . $name);
        }
    }

    final class CiMigrationTable {
        public array $columns = [];
        public array $indexes = [];
        public array $foreignKeys = [];
        public array $primaryKey = [];
        public function addColumn(string $name, string $type, array $options): void { $this->columns[$name] = new CiMigrationColumn($name, $type, $options); }
        public function hasColumn(string $name): bool { return isset($this->columns[$name]); }
        public function getColumn(string $name): CiMigrationColumn {
            if (!isset($this->columns[$name])) {
                throw new \RuntimeException('Spalte fehlt im Double: ' . $name);
            }
            return $this->columns[$name];
        }
        public function changeColumn(string $name, array $options): void {
            $this->columns[$name]->options = array_replace($this->columns[$name]->options ?? [], $options);
        }
        public function dropColumn(string $name): void { unset($this->columns[$name]); }
        public function setPrimaryKey(array $columns): void { $this->primaryKey = $columns; }
        public function addIndex(array $columns, string $name): void { $this->indexes[$name] = $columns; }
        public function addUniqueIndex(array $columns, string $name): void { $this->indexes[$name] = $columns; }
        public function dropIndex(string $name): void { unset($this->indexes[$name]); }
        public function hasIndex(string $name): bool { return isset($this->indexes[$name]); }
        public function hasForeignKey(string $name): bool { return isset($this->foreignKeys[$name]); }
        public function addForeignKeyConstraint(mixed $foreignTable, array $localColumns, array $foreignColumns, array $options, string $name): void {
            $this->foreignKeys[$name] = [$foreignTable, $localColumns, $foreignColumns, $options];
        }
        public function dropForeignKey(string $name): void { unset($this->foreignKeys[$name]); }
        /** Fluente Setter-Fallback fuer Tabellen-Optionen. */
        public function __call(string $name, array $args): mixed {
            if (str_starts_with($name, 'set')) {
                return $this;
            }
            if (str_starts_with($name, 'has')) {
                return false;
            }
            throw new \LogicException('Unsupported table method ' . $name);
        }
    }

    final class CiMigrationSchema implements ISchemaWrapper {
        /** @var array<string,CiMigrationTable> */
        public array $tables = [];
        public function hasTable(string $name): bool { return isset($this->tables[$name]); }
        public function createTable(string $name): CiMigrationTable {
            return $this->tables[$name] = new CiMigrationTable();
        }
        public function getTable(string $name): CiMigrationTable {
            if (!isset($this->tables[$name])) {
                throw new \RuntimeException('Tabelle fehlt im Double: ' . $name);
            }
            return $this->tables[$name];
        }
        public function dropTable(string $name): void { unset($this->tables[$name]); }
        public function hasTableWithName(string $name): bool { return $this->hasTable($name); }
    }

    final class CiMigrationAppConfig implements \OCP\IAppConfig {
        public function getValueInt(string $appId, string $key, int $default): int { return $default; }
        public function getValueString(string $appId, string $key, string $default): string { return $default; }
        public function setValueInt(string $appId, string $key, int $value): void {}
        public function setValueString(string $appId, string $key, string $value): void {}
    }

    final class CiMigrationClock implements \OCP\AppFramework\Utility\ITimeFactory {
        public function now(): \DateTimeImmutable { return new \DateTimeImmutable('2026-12-28 12:00:00'); }
    }

    final class CiMigrationOutput implements IOutput {
        public array $messages = [];
        public function info(string $message): void { $this->messages[] = $message; }
        public function warning(string $message): void { $this->messages[] = 'WARN: ' . $message; }
        public function startProgress(int $max = 0): void {}
        public function advance(int $step = 1): void {}
        public function finishProgress(): void {}
    }

    TestRunner::test('CI-Cov: alle Migrationen laufen idempotent gegen Schema-Double (inkl. postSchemaChange)', static function (): void {
        $schema = new CiMigrationSchema();
        $schemaClosure = static fn (): CiMigrationSchema => $schema;
        $output = new CiMigrationOutput();
        $db = new InMemoryDatabase();
        // MySQL-Plattform, damit MySQL-spezifische Migrationspfade (z. B. Version000024) durchlaufen
        $db->platform = new \Doctrine\DBAL\Platforms\MySQLPlatform();

        // OCP\Server-Fake fuer Migrationen, die zur Laufzeit Server::get() nutzen
        // (Version000015: information_schema-Exists-Check -> 0 = Tabelle fehlt).
        $serverFake = new class {
            public function getQueryBuilder(): InMemoryQueryBuilder {
                return (new InMemoryDatabase())->getQueryBuilder();
            }
            public function executeQuery(string $sql, array $params = []): object {
                return new class {
                    public function fetchOne(): int { return 0; }
                    public function fetchAllAssociative(): array { return []; }
                    public function closeCursor(): void {}
                };
            }
            public function executeStatement(string $sql, array $params = []): int { return 0; }
            public function getSystemValue(string $key, mixed $default = null): mixed { return $default; }
        };
        \OCP\Server::$service = $serverFake;

        $files = glob(dirname(__DIR__) . '/lib/Migration/Version*.php') ?: [];
        assertTrue(count($files) >= 23, 'CI-Cov: Migrationen fehlen (erwartet >= 23, gefunden ' . count($files) . ')');
        sort($files);

        $executed = 0;
        foreach ($files as $file) {
            require_once $file;
            $class = 'OCA\\FlzBqPlanning\\Migration\\' . basename($file, '.php');
            assertTrue(class_exists($class), 'CI-Cov: Klasse fehlt: ' . $class);
            $ref = new \ReflectionClass($class);
            $args = [];
            $ctor = $ref->getConstructor();
            if ($ctor !== null) {
                foreach ($ctor->getParameters() as $param) {
                    $type = $param->getType() instanceof \ReflectionNamedType ? $param->getType()->getName() : '';
                    $args[] = match ($type) {
                        \OCP\IDBConnection::class => $db,
                        \OCP\IAppConfig::class => new CiMigrationAppConfig(),
                        \OCP\AppFramework\Utility\ITimeFactory::class => new CiMigrationClock(),
                        default => null,
                    };
                }
            }
            $migration = $ref->newInstanceArgs($args);
            // changeSchema doppelt: zweite Runde muss idempotent sein
            if ($ref->hasMethod('changeSchema')) {
                $migration->changeSchema($output, $schemaClosure, []);
                $migration->changeSchema($output, $schemaClosure, []);
            }
            if ($ref->hasMethod('postSchemaChange')) {
                $migration->postSchemaChange($output, $schemaClosure, []);
            }
            $executed++;
        }
        assertSame(count($files), $executed, 'CI-Cov: nicht alle Migrationen ausgefuehrt');

        // Schema-Endzustand: Kern-Tabellen und Z30-Modulbibliothek existieren
        assertTrue($schema->hasTable('flz_bq_runs'));
        assertTrue($schema->hasTable('flz_bq_modules'));
        assertTrue($schema->hasTable('flz_bq_templates'));
        assertTrue($schema->hasTable('flz_bq_template_modules'));
        assertTrue($schema->hasTable('flz_bq_module_library'), 'CI-Cov: Z30 globale Modul-Bibliothek fehlt im Schema');
        assertTrue($schema->hasTable('flz_bq_lecturers'));
        assertTrue($schema->hasTable('flz_bq_lecturer_requests'));
        // E1: IBF-Tabellen wurden durch Version000023 drop-migriert (flzibf owns IBF)
        assertTrue(!$schema->hasTable('flz_bq_ibf_fortbildungen'), 'E1: flz_bq_ibf_fortbildungen muss gedroppt sein');
        assertTrue(!$schema->hasTable('flz_bq_ibf_termine'), 'E1: flz_bq_ibf_termine muss gedroppt sein');
        assertTrue(!$schema->hasTable('flz_bq_ibf_anmeldungen'), 'E1: flz_bq_ibf_anmeldungen muss gedroppt sein');
        assertTrue(!$schema->hasTable('flz_bq_ibf_sync_state'), 'E1: flz_bq_ibf_sync_state muss gedroppt sein');
        assertTrue($schema->getTable('flz_bq_runs')->hasColumn('template_assigned'), 'CI-Cov: Z43 template_assigned fehlt');
        assertTrue($schema->getTable('flz_bq_modules')->hasColumn('color'), 'CI-Cov: Z43 color-Spalte fehlt');
    });

    TestRunner::test('Version000024 ist auf Nicht-MySQL-Plattformen ein No-Op (kein information_schema-Zugriff)', static function (): void {
        require_once dirname(__DIR__) . '/lib/Migration/Version000024Date202612230001.php';
        $class = 'OCA\\FlzBqPlanning\\Migration\\Version000024Date202612230001';
        $db = new InMemoryDatabase();
        $db->platform = new \stdClass();
        $migration = new $class($db);
        $migration->changeSchema(new CiMigrationOutput(), static fn (): CiMigrationSchema => new CiMigrationSchema(), []);
        assertSame([], $db->queries, 'Auf Nicht-MySQL darf Version000024 kein SQL ausführen');

        $dbMysql = new InMemoryDatabase();
        $dbMysql->platform = new \Doctrine\DBAL\Platforms\MySQLPlatform();
        $migrationMysql = new $class($dbMysql);
        $migrationMysql->changeSchema(new CiMigrationOutput(), static fn (): CiMigrationSchema => new CiMigrationSchema(), []);
        assertTrue(count($dbMysql->queries) > 0, 'Auf MySQL prüft Version000024 den Index per information_schema');
    });
}
