<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\DB\Types;
use OCP\IAppConfig;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Konkreter Kurstag (day_index) statt Wochentag in der Curriculum-Vorlage
 * (additiv, idempotent):
 * - flz_bq_template_modules: `day_index` (INT NULL) — 1..workdayCount ab dem
 *   konfigurierten startWeekday (Default Freitag=5); NULL = Pool (ungeplant).
 *
 * Datenmigration (einmalig, idempotent): day_index wird aus dem Altbestand
 * `weekday` abgeleitet als Position in der zyklischen Folge ab startWeekday:
 *   day_index = ((weekday - startWeekday) mod 7) + 1   (Mo=1..So=7)
 * Beispiel startWeekday=5 (Freitag): Freitag(5) -> 1, Samstag(6) -> 2,
 * Sonntag(7) -> 3, Montag(1) -> 4 ... Donnerstag(4) -> 7.
 * Pool-Module (weekday NULL) bleiben NULL. `weekday` bleibt als Altbestand-
 * Spalte erhalten (lesender Fallback im Repository), wird aber nicht mehr
 * beschrieben.
 */
final class Version000012Date202612250001 extends SimpleMigrationStep {
    public function __construct(
        private readonly IDBConnection $db,
        private readonly IAppConfig $appConfig,
    ) {
    }

    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if ($schema->hasTable('flz_bq_template_modules')) {
            $table = $schema->getTable('flz_bq_template_modules');
            if (!$table->hasColumn('day_index')) {
                $table->addColumn('day_index', Types::INTEGER, ['notnull' => false]);
            }
        }

        return $schema;
    }

    public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
        $startWeekday = max(1, min(6, $this->appConfig->getValueInt('flzbqplanung', 'start_weekday', 5)));
        $select = $this->db->getQueryBuilder();
        $select->select('id', 'weekday')
            ->from('flz_bq_template_modules')
            ->where($select->expr()->isNull('day_index'))
            ->andWhere($select->expr()->isNotNull('weekday'));
        $result = $select->executeQuery();
        $rows = $result->fetchAllAssociative();
        $result->closeCursor();

        foreach ($rows as $row) {
            $weekday = (int)$row['weekday'];
            if ($weekday < 1 || $weekday > 7) {
                continue;
            }
            $dayIndex = ((($weekday - $startWeekday) % 7) + 7) % 7 + 1;
            $update = $this->db->getQueryBuilder();
            $update->update('flz_bq_template_modules')
                ->set('day_index', $update->createNamedParameter($dayIndex, IQueryBuilder::PARAM_INT))
                ->where($update->expr()->eq('id', $update->createNamedParameter((int)$row['id'], IQueryBuilder::PARAM_INT)))
                ->andWhere($update->expr()->isNull('day_index')) // idempotent: nur unbehandelte Zeilen
                ->executeStatement();
        }
    }
}
