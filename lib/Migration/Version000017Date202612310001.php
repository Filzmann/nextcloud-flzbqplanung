<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Z46: Dozentinnen-Modus als Marker —
 * - `flz_bq_module_library` (globale Bibliothek) und `flz_bq_modules`
 *   (Run-Snapshot-Module) erhalten `lecturer_mode` VARCHAR(16) NOT NULL
 *   DEFAULT 'none' mit Werten 'none' | 'lead' | 'external'.
 * - 'lead' = Sammel-Marker "Verantwortliche PFK" (Vorlagen-Ebene keine konkrete
 *   Person; Run-Ebene auf die Haupt-PFK des Runs aufgeloest).
 * - 'external' = externe Dozentin ueber `lecturer_id`.
 * Backfill (idempotent): interne lecturer_id -> 'lead', externe id oder
 * lecturer_external -> 'external', sonst 'none'. Additiv; Bestand bleibt erhalten.
 */
final class Version000017Date202612310001 extends SimpleMigrationStep {
    public function __construct(private readonly IDBConnection $db) {
    }

    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        foreach (['flz_bq_modules', 'flz_bq_module_library'] as $tableName) {
            if ($schema->hasTable($tableName)) {
                $table = $schema->getTable($tableName);
                if (!$table->hasColumn('lecturer_mode')) {
                    $table->addColumn('lecturer_mode', Types::STRING, [
                        'notnull' => true,
                        'length' => 16,
                        'default' => 'none',
                    ]);
                }
            }
        }

        return $schema;
    }

    public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
        $internalIds = [];
        $result = $this->db->executeQuery('SELECT id FROM oc_flz_bq_lecturers WHERE kind = ?', ['internal']);
        foreach ($result->fetchAllAssociative() as $row) {
            $internalIds[] = (int)$row['id'];
        }
        $result->closeCursor();

        foreach (['flz_bq_modules', 'flz_bq_module_library'] as $table) {
            // interne PFK zuerst -> lead-Marker (Sammelauswahl "Verantwortliche PFK")
            if ($internalIds !== []) {
                $this->db->executeStatement(
                    'UPDATE oc_' . $table . ' SET lecturer_mode = ? WHERE lecturer_mode = ? AND lecturer_id IN (' . implode(',', array_map('intval', $internalIds)) . ')',
                    ['lead', 'none'],
                );
            }
            // danach: externe id ODER Legacy-Freitext -> external
            $this->db->executeStatement(
                "UPDATE oc_{$table} SET lecturer_mode = 'external' WHERE lecturer_mode = 'none' AND (lecturer_id IS NOT NULL OR (lecturer_external IS NOT NULL AND lecturer_external <> ''))",
            );
        }
    }
}
