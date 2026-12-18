<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Z45.2: Dozent-Zuordnung pro Modul —
 * - `flz_bq_modules` (Run-Snapshot-Module) ergaenzt um `lecturer_external`
 *   (VARCHAR(128) NULL; `lecturer_id` existiert bereits seit Version000002).
 * - `flz_bq_module_library` (globale Modul-Bibliothek, Z30) ergaenzt um
 *   `lecturer_id` (FK auf flz_bq_lecturers, SET NULL) und `lecturer_external`.
 * Pro Modul gilt: entweder interne PFK (lecturer_id) ODER externer Name
 * (lecturer_external). Additiv + idempotent; Bestand bleibt NULL.
 */
final class Version000016Date202612290001 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if ($schema->hasTable('flz_bq_modules')) {
            $modules = $schema->getTable('flz_bq_modules');
            if (!$modules->hasColumn('lecturer_external')) {
                $modules->addColumn('lecturer_external', Types::STRING, ['notnull' => false, 'length' => 128]);
            }
        }

        if ($schema->hasTable('flz_bq_module_library')) {
            $library = $schema->getTable('flz_bq_module_library');
            if (!$library->hasColumn('lecturer_id')) {
                $library->addColumn('lecturer_id', Types::BIGINT, ['notnull' => false, 'unsigned' => true, 'length' => 20]);
                if ($schema->hasTable('flz_bq_lecturers')) {
                    $library->addForeignKeyConstraint(
                        $schema->getTable('flz_bq_lecturers'),
                        ['lecturer_id'],
                        ['id'],
                        ['onDelete' => 'SET NULL'],
                        'flz_bq_lib_lecturer_fk',
                    );
                }
            }
            if (!$library->hasColumn('lecturer_external')) {
                $library->addColumn('lecturer_external', Types::STRING, ['notnull' => false, 'length' => 128]);
            }
        }

        return $schema;
    }
}
