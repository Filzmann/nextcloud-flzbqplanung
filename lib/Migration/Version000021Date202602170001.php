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
 * Z59: Anfragen auf Modul-Ebene mit konkretem Termin —
 * `flz_bq_lecturer_requests` erhält `module_date` DATE NULL (konkretes Datum des
 * angefragten Moduls, denormalisiert aus `flz_bq_modules.module_date`).
 *
 * Backfill (idempotent, in postSchemaChange):
 *  - Modul-Level-Zeilen (module_id NOT NULL): module_date aus flz_bq_modules übernehmen.
 *  - Run-Level-Zeilen (run_id NOT NULL, module_id NULL — Z54-Bestand): wenn der Run
 *    genau EIN Modul hat, wird die Zeile eindeutig auf dieses Modul abgebildet
 *    (module_id + module_date gesetzt); sonst bleibt sie als Run-Level-Zeile erhalten
 *    und wird als solche gekennzeichnet (module_id bleibt NULL).
 * Additiv; bestehende Daten bleiben erhalten.
 */
final class Version000021Date202602170001 extends SimpleMigrationStep {
    public function __construct(private readonly IDBConnection $db) {
    }

    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if ($schema->hasTable('flz_bq_lecturer_requests')) {
            $table = $schema->getTable('flz_bq_lecturer_requests');
            if (!$table->hasColumn('module_date')) {
                $table->addColumn('module_date', Types::DATE, [
                    'notnull' => false,
                ]);
            }
            if (!$table->hasIndex('flz_bq_request_module_idx')) {
                $table->addIndex(['module_id', 'lecturer_id'], 'flz_bq_request_module_idx');
            }
        }

        return $schema;
    }

    public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
        // 1) Modul-Level-Zeilen: module_date aus dem Modul nachziehen.
        $this->db->executeStatement(
            'UPDATE oc_flz_bq_lecturer_requests r
             INNER JOIN oc_flz_bq_modules m ON m.id = r.module_id
             SET r.module_date = m.module_date
             WHERE r.module_id IS NOT NULL AND r.module_date IS NULL'
        );

        // 2) Run-Level-Zeilen (Z54-Bestand): bei eindeutigem Modul (COUNT == 1) auf
        //    Modul-Ebene abbilden, sonst als Run-Level-Zeile behalten.
        $runLevel = $this->db->executeQuery(
            'SELECT r.id AS request_id, r.run_id
             FROM oc_flz_bq_lecturer_requests r
             WHERE r.run_id IS NOT NULL AND r.module_id IS NULL'
        );
        $rows = $runLevel->fetchAllAssociative();
        $runLevel->closeCursor();

        foreach ($rows as $row) {
            $runId = (int)$row['run_id'];
            $count = $this->db->executeQuery(
                'SELECT COUNT(*) AS cnt FROM oc_flz_bq_modules WHERE run_id = ?',
                [$runId]
            );
            $cnt = (int)($count->fetchOne() ?: 0);
            $count->closeCursor();
            if ($cnt === 1) {
                $this->db->executeStatement(
                    'UPDATE oc_flz_bq_lecturer_requests r
                     INNER JOIN oc_flz_bq_modules m ON m.run_id = r.run_id
                     SET r.module_id = m.id, r.module_date = m.module_date
                     WHERE r.id = ? AND r.run_id IS NOT NULL AND r.module_id IS NULL',
                    [(int)$row['request_id']]
                );
            }
        }
    }
}
