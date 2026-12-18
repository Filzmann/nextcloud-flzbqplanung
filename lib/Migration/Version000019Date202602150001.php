<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Z54: Dozentinnen×BQ-Zuordnungen auf Run-Ebene —
 * `flz_bq_lecturer_requests` erhält zusätzlich:
 *  - `run_id` BIGINT NULL: Zuordnung Dozentin×Durchlauf (statt Modul); bei gesetztem
 *    run_id ist `module_id` NULL (run-level), sonst bleibt module_id NOT NULL (modul-level).
 *  - `comment` TEXT NULL: Freitext-Kommentar pro Dozentin×BQ (z. B. Verschiebungswünsche).
 * Additiv und idempotent; bestehende Daten bleiben unverändert.
 */
final class Version000019Date202602150001 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if ($schema->hasTable('flz_bq_lecturer_requests')) {
            $table = $schema->getTable('flz_bq_lecturer_requests');
            if (!$table->hasColumn('run_id')) {
                $table->addColumn('run_id', Types::BIGINT, [
                    'notnull' => false,
                    'unsigned' => true,
                ]);
            }
            if (!$table->hasColumn('comment')) {
                $table->addColumn('comment', Types::TEXT, [
                    'notnull' => false,
                ]);
            }
            // module_id darf NULL sein für Run-Level-Zuordnungen (FK-Prüfung gilt nur bei NOT NULL).
            if ($table->hasColumn('module_id')) {
                $table->changeColumn('module_id', ['notnull' => false]);
            }
            if (!$table->hasIndex('flz_bq_request_run_idx')) {
                $table->addIndex(['run_id', 'lecturer_id'], 'flz_bq_request_run_idx');
            }
        }

        return $schema;
    }
}
