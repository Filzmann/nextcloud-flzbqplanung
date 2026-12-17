<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\DB\Types;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Zentrale Tages-Uhrzeiten der Curriculum-Vorlage (additiv, idempotent):
 * - flz_bq_templates: `day_start` / `day_end` (VARCHAR(5) NULL, HH:MM) —
 *   ein Paar gilt fuer ALLE BQ-Tage Mo-Sa (Sonntag bleibt ohne Zeiten).
 *
 * Datenmigration (einmalig, idempotent): Zeilen mit day_start NULL und
 * gesetztem weekday_times (Altbestand, pro Tag JSON) werden auf den
 * fruehesten Beginn und das spaeteste Ende ueber alle Tage migriert.
 * Zeilen ohne weekday_times bleiben NULL (Default 08:00-16:00 greift).
 * weekday_times bleibt als Altbestand-Spalte erhalten und wird nicht
 * angefasst; das Repository liest day_start/day_end mit Fallback auf
 * weekday_times.
 */
final class Version000011Date202612240001 extends SimpleMigrationStep {
    public function __construct(private readonly IDBConnection $db) {
    }

    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if ($schema->hasTable('flz_bq_templates')) {
            $table = $schema->getTable('flz_bq_templates');
            if (!$table->hasColumn('day_start')) {
                $table->addColumn('day_start', Types::STRING, ['notnull' => false, 'length' => 5]);
            }
            if (!$table->hasColumn('day_end')) {
                $table->addColumn('day_end', Types::STRING, ['notnull' => false, 'length' => 5]);
            }
        }

        return $schema;
    }

    public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
        $db = $this->db;
        $select = $db->getQueryBuilder();
        $select->select('id', 'weekday_times')
            ->from('flz_bq_templates')
            ->where($select->expr()->isNull('day_start'))
            ->andWhere($select->expr()->isNotNull('weekday_times'));
        $result = $select->executeQuery();
        $rows = $result->fetchAllAssociative();
        $result->closeCursor();

        foreach ($rows as $row) {
            $decoded = json_decode((string)$row['weekday_times'], true);
            if (!is_array($decoded)) {
                continue;
            }
            $starts = [];
            $ends = [];
            foreach ($decoded as $day => $times) {
                $day = filter_var($day, FILTER_VALIDATE_INT);
                if ($day === false || $day < 1 || $day > 6 || !is_array($times)) {
                    continue;
                }
                $start = is_string($times['start'] ?? null) ? $times['start'] : null;
                $end = is_string($times['end'] ?? null) ? $times['end'] : null;
                if (preg_match('/^\d{2}:\d{2}$/', (string)$start) === 1) {
                    $starts[] = $start;
                }
                if (preg_match('/^\d{2}:\d{2}$/', (string)$end) === 1) {
                    $ends[] = $end;
                }
            }
            if ($starts === [] || $ends === []) {
                continue;
            }
            // Lexikografisch min/max funktioniert bei HH:MM (zero-padded).
            $update = $db->getQueryBuilder();
            $update->update('flz_bq_templates')
                ->set('day_start', $update->createNamedParameter(min($starts)))
                ->set('day_end', $update->createNamedParameter(max($ends)))
                ->where($update->expr()->eq('id', $update->createNamedParameter((int)$row['id'], IQueryBuilder::PARAM_INT)))
                ->andWhere($update->expr()->isNull('day_start')) // idempotent: nur unbehandelte Zeilen
                ->executeStatement();
        }
    }
}
