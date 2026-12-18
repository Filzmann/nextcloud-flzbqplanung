<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Z43: Template-Picker fuer BQ-Durchlaeufe ohne Curriculum-Vorlage —
 * `flz_bq_runs` ergaenzt um `template_assigned` (TINYINT(1) NOT NULL DEFAULT 0).
 * 0 = noch keine Wahl getroffen (Run-Editor zeigt zuerst den Vorlagen-Picker),
 * 1 = Vorlage zugewiesen ODER "Leere Vorlage" gewaehlt (Snapshot mit 0 Modulen).
 * Additiv + idempotent; bestehende Daten bleiben unveraendert (Bestand ohne
 * template_id ist legacy und bekommt template_assigned = 0 -> Picker erscheint).
 */
final class Version000015Date202612280001 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if ($schema->hasTable('flz_bq_runs')) {
            $table = $schema->getTable('flz_bq_runs');
            if (!$table->hasColumn('template_assigned')) {
                $table->addColumn('template_assigned', Types::SMALLINT, ['notnull' => true, 'default' => 0, 'length' => 1]);
            }
        }
        // Backfill: Bestand mit template_id gilt als zugewiesen (kein Picker noetig)
        $this->backfill($output);

        // Z43: Run-Modul-Snapshot erhaelt eigene Farbe (VARCHAR(7) NULL) — identische
        // Darstellung wie im Vorlagen-Planer (Farb-Chip); additiv, Bestand bleibt ''.
        if ($schema->hasTable('flz_bq_modules')) {
            $modules = $schema->getTable('flz_bq_modules');
            if (!$modules->hasColumn('color')) {
                $modules->addColumn('color', Types::STRING, ['notnull' => false, 'length' => 7, 'default' => '']);
            }
        }

        return $schema;
    }

    /** Bestand mit template_id -> template_assigned = 1 (idempotent). */
    private function backfill(IOutput $output): void {
        try {
            $conn = \OCP\Server::get(\OCP\IDBConnection::class);
            $conn->executeStatement('UPDATE oc_flz_bq_runs SET template_assigned = 1 WHERE template_id IS NOT NULL AND template_assigned = 0');
            $output->info('Z43 backfill: template_assigned=1 fuer Runs mit template_id');
        } catch (\Throwable $e) {
            $output->warning('Z43 backfill skipped: ' . $e->getMessage());
        }
    }
}
