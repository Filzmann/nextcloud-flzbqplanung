<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Z50: Archiv-Flag für BQ-Durchläufe —
 * `flz_bq_runs` erhält `deleted_at` DATETIME NULL.
 * NULL = aktiver Run (sichtbar in Listen/Jahrestabelle).
 * gesetztes Datum = archiviert (vergangene/historische Runs nach dem Löschen:
 * Datensatz, Modul-Platzierungen und Anmeldungen bleiben erhalten, der Run
 * erscheint aber nicht mehr in den aktiven Listen).
 * Additiv und idempotent; bestehende Daten bleiben unverändert.
 */
final class Version000018Date202601150001 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if ($schema->hasTable('flz_bq_runs')) {
            $table = $schema->getTable('flz_bq_runs');
            if (!$table->hasColumn('deleted_at')) {
                $table->addColumn('deleted_at', Types::DATETIME_IMMUTABLE, [
                    'notnull' => false,
                ]);
            }
        }

        return $schema;
    }
}
