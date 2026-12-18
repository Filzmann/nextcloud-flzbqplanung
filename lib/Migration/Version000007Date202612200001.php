<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * IBF-Löschen mit Modi (Vertrag ibf-wp-sync-v1): `deleted_at` an der
 * Fortbildungs-Tabelle. Historische Fortbildungen werden nur als gelöscht
 * markiert (Archiv: Anmeldungen bleiben erhalten), aktuelle/zukünftige werden
 * hart gelöscht. Idempotent: Spalte wird nur angelegt, wenn sie fehlt.
 */
final class Version000007Date202612200001 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if ($schema->hasTable('flz_bq_ibf_fortbildungen')) {
            $table = $schema->getTable('flz_bq_ibf_fortbildungen');
            if (!$table->hasColumn('deleted_at')) {
                $table->addColumn('deleted_at', Types::DATETIME, ['notnull' => false]);
            }
        }

        return $schema;
    }
}
