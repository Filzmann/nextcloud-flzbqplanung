<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Tages-Uhrzeiten der Curriculum-Vorlage (additiv, idempotent):
 * - flz_bq_templates: `weekday_times` (TEXT NULL, JSON: {"1":{"start":"09:00","end":"16:00"}, ...}
 *   fuer die Wochentage 1-6 (Mo-Sa); Sonntag (7) erhaelt keine Tageszeiten.
 * Die Spalte wird nur angelegt, wenn sie fehlt.
 */
final class Version000009Date202612220001 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if ($schema->hasTable('flz_bq_templates')) {
            $table = $schema->getTable('flz_bq_templates');
            if (!$table->hasColumn('weekday_times')) {
                $table->addColumn('weekday_times', Types::TEXT, ['notnull' => false]);
            }
        }

        return $schema;
    }
}
