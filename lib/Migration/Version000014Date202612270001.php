<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Z36.2: Run-Curriculum-Editor — Platzierung auf Run-Ebene (additiv, idempotent,
 * bestehende Daten bleiben erhalten):
 * - `flz_bq_modules` ergaenzt um `day_index` (INT NULL — NULL = Modul liegt im Pool /
 *   ist ungeplant; 1..workdayCount = Kurstag ab Run-Beginn, Sonntage zaehlen nicht) und
 *   `library_module_id` (BIGINT NULL — optionaler Verweis auf die globale Modul-
 *   Bibliothek flz_bq_module_library; Titel/Minuten/Farbe bleiben Run-Snapshot, die
 *   Platzierung day_index/starts_at/ends_at lebt ausschliesslich auf Run-Ebene).
 */
final class Version000014Date202612270001 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if ($schema->hasTable('flz_bq_modules')) {
            $table = $schema->getTable('flz_bq_modules');
            if (!$table->hasColumn('day_index')) {
                $table->addColumn('day_index', Types::INTEGER, ['notnull' => false]);
                $table->addIndex(['day_index'], 'flz_bq_mod_day_idx');
            }
            if (!$table->hasColumn('library_module_id')) {
                $table->addColumn('library_module_id', Types::BIGINT, ['notnull' => false, 'length' => 20]);
                $table->addIndex(['library_module_id'], 'flz_bq_mod_lib_idx');
            }
        }

        return $schema;
    }
}
