<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * IBF-WP-Sync v1.1 (Vertrag ibf-wp-sync-v1, §11): additive Erweiterung der
 * Fortbildungs-Tabelle um `kurzbeschreibung` (Mapping auf WP post_content).
 * Idempotent: Spalte wird nur angelegt, wenn sie fehlt.
 */
final class Version000006Date202612190001 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if ($schema->hasTable('flz_bq_ibf_fortbildungen')) {
            $table = $schema->getTable('flz_bq_ibf_fortbildungen');
            if (!$table->hasColumn('kurzbeschreibung')) {
                // TEXT-Spalten duerfen in MariaDB kein NOT NULL-Default haben -> nullable.
                $table->addColumn('kurzbeschreibung', Types::TEXT, ['notnull' => false]);
            }
            $wpPostId = $table->getColumn('wp_post_id');
            if ($wpPostId->getUnsigned()) {
                // Reservierter negativer Platzhalter-Bereich fuer NC-erzeugte Fortbildungen (Vertrag §11).
                $table->changeColumn('wp_post_id', ['notnull' => true, 'unsigned' => false]);
            }
        }

        return $schema;
    }
}
