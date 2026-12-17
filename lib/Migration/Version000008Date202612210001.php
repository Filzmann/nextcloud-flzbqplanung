<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Feature-Runde Vorlagen-Planer + IBF-Kategorie/Farbe (additiv, idempotent):
 * - flz_bq_template_modules: `weekday` (INT NULL, 1-5 = Mo-Fr, NULL = ungeplant)
 *   und `color` (VARCHAR(7) NULL, #RRGGBB) für den Wochenplaner.
 * - flz_bq_ibf_fortbildungen: `kategorie` (VARCHAR(128) NULL, freier Text,
 *   sanitized) und `farbe` (VARCHAR(7) NULL, #RRGGBB) — Vertrag ibf-wp-sync-v1 §12.
 * Spalten werden nur angelegt, wenn sie fehlen.
 */
final class Version000008Date202612210001 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if ($schema->hasTable('flz_bq_template_modules')) {
            $modules = $schema->getTable('flz_bq_template_modules');
            if (!$modules->hasColumn('weekday')) {
                $modules->addColumn('weekday', Types::INTEGER, ['notnull' => false]);
            }
            if (!$modules->hasColumn('color')) {
                $modules->addColumn('color', Types::STRING, ['notnull' => false, 'length' => 7]);
            }
            if (!$modules->hasIndex('flz_bq_template_module_weekday_idx')) {
                $modules->addIndex(['template_id', 'weekday', 'position'], 'flz_bq_template_module_weekday_idx');
            }
        }

        if ($schema->hasTable('flz_bq_ibf_fortbildungen')) {
            $table = $schema->getTable('flz_bq_ibf_fortbildungen');
            if (!$table->hasColumn('kategorie')) {
                $table->addColumn('kategorie', Types::STRING, ['notnull' => false, 'length' => 128]);
            }
            if (!$table->hasColumn('farbe')) {
                $table->addColumn('farbe', Types::STRING, ['notnull' => false, 'length' => 7]);
            }
        }

        return $schema;
    }
}
