<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * E1 (Trennung flzibf aus flzbqplanung, freigegeben): Die IBF-WP-Sync-Tabellen
 * (Vertrag ibf-wp-sync-v1) wandern in die App flzibf (flzibf_fortbildungen,
 * flzibf_termine, flzibf_anmeldungen, flzibf_sync_state). Diese Migration
 * droppt die historischen flz_bq_ibf_*-Tabellen idempotent. Die historischen
 * Migrationen Version000005–000008 bleiben unverändert (Archiv-Historie).
 */
final class Version000023Date202612190001 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        $schema = $schemaClosure();
        // Reihenfolge wichtig: Kindtabellen zuerst (FKs verweisen auf flz_bq_ibf_fortbildungen),
        // sonst schlägt der Drop in MySQL mit Integrity-Constraint-Violation fehl.
        foreach (['flz_bq_ibf_anmeldungen', 'flz_bq_ibf_termine', 'flz_bq_ibf_sync_state', 'flz_bq_ibf_fortbildungen'] as $table) {
            if ($schema->hasTable($table)) {
                $schema->dropTable($table);
            }
        }
        return $schema;
    }
}
