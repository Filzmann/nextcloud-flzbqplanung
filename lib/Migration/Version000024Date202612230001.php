<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Migration;

use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Schema-Drift-Reparatur (PRR-Befund 2026-12-23): Version000022 legte den
 * Unique-Index flz_bq_request_module_unique per raw SQL an; das deklarative
 * Schema kennt ihn nicht, daher meldet occ db:schema:check „unexpected index".
 * Diese Migration droppt den Index idempotent. Die historischen Migrationen
 * bleiben unverändert (Archiv-Historie).
 */
final class Version000024Date202612230001 extends SimpleMigrationStep {
    public function __construct(
        private readonly IDBConnection $db,
    ) {
    }

    public function changeSchema(IOutput $output, \Closure $schemaClosure, array $options): void {
        $exists = $this->db->executeQuery(
            'SELECT COUNT(*) FROM information_schema.statistics
             WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?',
            ['oc_flz_bq_lecturer_requests', 'flz_bq_request_module_unique']
        );
        $cnt = (int)($exists->fetchOne() ?: 0);
        $exists->closeCursor();
        if ($cnt > 0) {
            $this->db->executeStatement(
                'ALTER TABLE oc_flz_bq_lecturer_requests
                 DROP INDEX flz_bq_request_module_unique'
            );
        }
    }
}
