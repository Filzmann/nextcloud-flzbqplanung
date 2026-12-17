<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Wochenplaner-Terminierung der Vorlagen-Module (additiv, idempotent):
 * - flz_bq_template_modules: `starts_at` / `ends_at` (VARCHAR(5) NULL, HH:MM)
 *   Start-/Endzeit des Modul-Blocks in der Tages-Spalte. NULL = Pool (kein
 *   Wochentag) bzw. Altbestand ohne Zeit (Fallback Tagesbeginn, s. Repository).
 * Die Spalten werden nur angelegt, wenn sie fehlen.
 */
final class Version000010Date202612230001 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if ($schema->hasTable('flz_bq_template_modules')) {
            $table = $schema->getTable('flz_bq_template_modules');
            if (!$table->hasColumn('starts_at')) {
                $table->addColumn('starts_at', Types::STRING, ['notnull' => false, 'length' => 5]);
            }
            if (!$table->hasColumn('ends_at')) {
                $table->addColumn('ends_at', Types::STRING, ['notnull' => false, 'length' => 5]);
            }
        }

        return $schema;
    }
}
