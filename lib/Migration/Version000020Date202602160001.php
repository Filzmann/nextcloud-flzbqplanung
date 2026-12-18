<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Z56: Telefonnummer für (externe) Dozent*innen —
 * `flz_bq_lecturers` erhält `phone` VARCHAR(64) NULL.
 * Additiv und idempotent; bestehende Daten bleiben unverändert.
 */
final class Version000020Date202602160001 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if ($schema->hasTable('flz_bq_lecturers')) {
            $table = $schema->getTable('flz_bq_lecturers');
            if (!$table->hasColumn('phone')) {
                $table->addColumn('phone', Types::STRING, [
                    'notnull' => false,
                    'length' => 64,
                ]);
            }
        }

        return $schema;
    }
}
