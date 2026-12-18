<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Migration;

use Closure;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Z62: Pro Run-Modul darf nur 1 Dozent*in gebucht sein —
 * Unique-Index auf `flz_bq_lecturer_requests.module_id` (Modul-Level-Zuordnungen).
 * Run-Level-Zeilen (module_id NULL) sind davon nicht betroffen (MySQL erlaubt
 * mehrere NULLs in einem UNIQUE-Index).
 *
 * Idempotent: Duplikate (Modul-Level, gleiche module_id mehrfach) werden vor dem
 * Index bereinigt (älteste Zeile pro Modul bleibt erhalten); der Index wird nur
 * angelegt, wenn er nicht existiert.
 */
final class Version000022Date202602180001 extends SimpleMigrationStep {
    public function __construct(private readonly IDBConnection $db) {
    }

    public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
        // 1) Duplikate auf Modul-Ebene bereinigen: pro module_id nur die älteste Zeile behalten.
        $this->db->executeStatement(
            'DELETE r1 FROM oc_flz_bq_lecturer_requests r1
             INNER JOIN oc_flz_bq_lecturer_requests r2
               ON r1.module_id = r2.module_id AND r1.module_id IS NOT NULL AND r1.id > r2.id'
        );

        // 2) Unique-Index nur anlegen, wenn nicht vorhanden (idempotent).
        $exists = $this->db->executeQuery(
            'SELECT COUNT(*) FROM information_schema.statistics
             WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?',
            ['oc_flz_bq_lecturer_requests', 'flz_bq_request_module_unique']
        );
        $cnt = (int)($exists->fetchOne() ?: 0);
        $exists->closeCursor();
        if ($cnt === 0) {
            $this->db->executeStatement(
                'ALTER TABLE oc_flz_bq_lecturer_requests
                 ADD UNIQUE INDEX flz_bq_request_module_unique (module_id)'
            );
        }
    }
}
