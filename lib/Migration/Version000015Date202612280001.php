<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\IConfig;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Z43: Template-Picker fuer BQ-Durchlaeufe ohne Curriculum-Vorlage —
 * `flz_bq_runs` ergaenzt um `template_assigned` (TINYINT(1) NOT NULL DEFAULT 0).
 * 0 = noch keine Wahl getroffen (Run-Editor zeigt zuerst den Vorlagen-Picker),
 * 1 = Vorlage zugewiesen ODER "Leere Vorlage" gewaehlt (Snapshot mit 0 Modulen).
 * Additiv + idempotent; bestehende Daten bleiben unveraendert (Bestand ohne
 * template_id ist legacy und bekommt template_assigned = 0 -> Picker erscheint).
 *
 * Z68 (CI Store-Review Dry-Run): Der Backfill darf NICHT in changeSchema laufen —
 * auf frischer Installation wird das Schema erst nach allen changeSchema-Aufrufen
 * angewendet, die Tabelle existiert zu diesem Zeitpunkt in der DB noch nicht
 * ("no such table" -> WARN im nextcloud.log). Deshalb postSchemaChange + Exists-Check.
 */
final class Version000015Date202612280001 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if ($schema->hasTable('flz_bq_runs')) {
            $table = $schema->getTable('flz_bq_runs');
            if (!$table->hasColumn('template_assigned')) {
                $table->addColumn('template_assigned', Types::SMALLINT, ['notnull' => true, 'default' => 0, 'length' => 1]);
            }
        }

        // Z43: Run-Modul-Snapshot erhaelt eigene Farbe (VARCHAR(7) NULL) — identische
        // Darstellung wie im Vorlagen-Planer (Farb-Chip); additiv, Bestand bleibt ''.
        if ($schema->hasTable('flz_bq_modules')) {
            $modules = $schema->getTable('flz_bq_modules');
            if (!$modules->hasColumn('color')) {
                $modules->addColumn('color', Types::STRING, ['notnull' => false, 'length' => 7, 'default' => '']);
            }
        }

        return $schema;
    }

    public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
        $this->backfill($output);
    }

    /** Bestand mit template_id -> template_assigned = 1 (idempotent). */
    private function backfill(IOutput $output): void {
        $conn = \OCP\Server::get(IDBConnection::class);
        // Z68: Schema-Exists-Check gegen information_schema — auf frischer Installation
        // (oder wenn die Tabelle aus einem Grund fehlt) wird OHNE WARN uebersprungen.
        $prefix = (string)\OCP\Server::get(IConfig::class)->getSystemValue('dbtableprefix', 'oc_');
        $exists = (int)$conn->executeQuery(
            'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            [$prefix . 'flz_bq_runs'],
        )->fetchOne();
        if ($exists === 0) {
            return;
        }
        try {
            $conn->executeStatement('UPDATE ' . $prefix . 'flz_bq_runs SET template_assigned = 1 WHERE template_id IS NOT NULL AND template_assigned = 0');
            $output->info('Z43 backfill: template_assigned=1 fuer Runs mit template_id');
        } catch (\Throwable $e) {
            // "no such table" (Race/fehlende Tabelle) ist kein Fehler — leise ueberspringen.
            if (str_contains($e->getMessage(), 'no such table')) {
                return;
            }
            $output->warning('Z43 backfill skipped: ' . $e->getMessage());
        }
    }
}
