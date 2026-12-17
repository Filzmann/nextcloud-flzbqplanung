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
 * Z30: Globale Modul-Bibliothek (additiv, idempotent, bestehende Daten bleiben
 * erhalten):
 * - neue Tabelle `flz_bq_module_library`: globale Module (module_key unique, title,
 *   minutes, color, created/updated).
 * - `flz_bq_template_modules` ergaenzt um `module_id` (INT NULL, FK auf
 *   flz_bq_module_library) — die Zeile bleibt die PLATZIERUNG (template_id, day_index,
 *   starts_at/ends_at, position) und referenziert ab jetzt das globale Modul.
 *
 * Datenmigration (einmalig, idempotent): jede bestehende Platzierung mit
 * module_id NULL bekommt ein globale Modul zugeordnet — Duplikate mit gleicher
 * Kombination (title, minutes, color) werden zu DEM SELBEN globalen Modul
 * zusammengefuehrt. module_key wird aus dem Titel slugifiziert und bei
 * Kollision mit numerischem Suffix eindeutig gemacht.
 */
final class Version000013Date202612260001 extends SimpleMigrationStep {
    public function __construct(
        private readonly IDBConnection $db,
    ) {
    }

    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if (!$schema->hasTable('flz_bq_module_library')) {
            $modules = $schema->createTable('flz_bq_module_library');
            $modules->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'length' => 20]);
            $modules->addColumn('module_key', Types::STRING, ['notnull' => true, 'length' => 64]);
            $modules->addColumn('title', Types::STRING, ['notnull' => true, 'length' => 128]);
            $modules->addColumn('minutes', Types::INTEGER, ['notnull' => true, 'default' => 0]);
            $modules->addColumn('color', Types::STRING, ['notnull' => false, 'length' => 7, 'default' => '']);
            $modules->addColumn('created_by', Types::STRING, ['notnull' => false, 'length' => 64]);
            $modules->addColumn('created_at', Types::DATETIME, ['notnull' => false]);
            $modules->addColumn('updated_by', Types::STRING, ['notnull' => false, 'length' => 64]);
            $modules->addColumn('updated_at', Types::DATETIME, ['notnull' => false]);
            $modules->setPrimaryKey(['id']);
            $modules->addUniqueIndex(['module_key'], 'flz_bq_module_lib_key_uniq');
        }

        if ($schema->hasTable('flz_bq_template_modules')) {
            $table = $schema->getTable('flz_bq_template_modules');
            if (!$table->hasColumn('module_id')) {
                $table->addColumn('module_id', Types::BIGINT, ['notnull' => false, 'length' => 20]);
                $table->addIndex(['module_id'], 'flz_bq_tmpl_mod_module_idx');
            }
        }

        return $schema;
    }

    public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
        // Idempotent: nur Platzierungen ohne module_id anfassen.
        $select = $this->db->getQueryBuilder();
        $select->select('id', 'module_key', 'title', 'minutes', 'color')
            ->from('flz_bq_template_modules')
            ->where($select->expr()->isNull('module_id'));
        $result = $select->executeQuery();
        $rows = $result->fetchAllAssociative();
        $result->closeCursor();

        foreach ($rows as $row) {
            $moduleId = $this->findOrCreateGlobalModule(
                (string)$row['title'],
                (int)$row['minutes'],
                (string)($row['color'] ?? ''),
                (string)($row['module_key'] ?? ''),
            );
            $update = $this->db->getQueryBuilder();
            $update->update('flz_bq_template_modules')
                ->set('module_id', $update->createNamedParameter($moduleId, IQueryBuilder::PARAM_INT))
                ->where($update->expr()->eq('id', $update->createNamedParameter((int)$row['id'], IQueryBuilder::PARAM_INT)))
                ->andWhere($update->expr()->isNull('module_id')) // idempotent
                ->executeStatement();
        }
    }

    /**
     * Globales Modul per (title, minutes, color) finden oder anlegen.
     * module_key wird slugifiziert und bei Kollision mit Suffix eindeutig.
     */
    private function findOrCreateGlobalModule(string $title, int $minutes, string $color, string $preferredKey): int {
        $find = $this->db->getQueryBuilder();
        $find->select('id')
            ->from('flz_bq_module_library')
            ->where($find->expr()->eq('title', $find->createNamedParameter($title)))
            ->andWhere($find->expr()->eq('minutes', $find->createNamedParameter($minutes, IQueryBuilder::PARAM_INT)))
            ->andWhere($find->expr()->eq('color', $find->createNamedParameter($color)));
        $result = $find->executeQuery();
        try {
            $existing = $result->fetchOne();
        } finally {
            $result->closeCursor();
        }
        if ($existing !== false) {
            return (int)$existing;
        }

        $key = $this->uniqueKey($preferredKey !== '' ? $preferredKey : $title);
        $now = gmdate('Y-m-d H:i:s');
        $insert = $this->db->getQueryBuilder();
        $insert->insert('flz_bq_module_library')->values([
            'module_key' => $insert->createNamedParameter($key),
            'title' => $insert->createNamedParameter($title),
            'minutes' => $insert->createNamedParameter($minutes, IQueryBuilder::PARAM_INT),
            'color' => $insert->createNamedParameter($color),
            'created_at' => $insert->createNamedParameter($now),
            'updated_at' => $insert->createNamedParameter($now),
        ])->executeStatement();
        return (int)$this->db->lastInsertId('flz_bq_module_library');
    }

    private function uniqueKey(string $title): string {
        $slug = strtolower((string)preg_replace('/[^a-zA-Z0-9]+/', '-', trim($title)));
        $slug = trim((string)preg_replace('/-{2,}/', '-', $slug), '-');
        if ($slug === '' || !preg_match('/^[a-z0-9]/', $slug)) {
            $slug = 'modul-' . $slug;
        }
        $slug = substr($slug, 0, 64);
        if (!preg_match('/^[a-z0-9][a-z0-9-]{0,63}$/', $slug)) {
            $slug = 'modul';
        }
        $existing = $this->db->getQueryBuilder();
        $existing->select('module_key')->from('flz_bq_module_library');
        $res = $existing->executeQuery();
        try {
            $keys = array_map('strval', array_column($res->fetchAllAssociative(), 'module_key'));
        } finally {
            $res->closeCursor();
        }
        if (!in_array($slug, $keys, true)) {
            return $slug;
        }
        $suffix = 2;
        while (in_array($slug . '-' . $suffix, $keys, true)) {
            $suffix++;
        }
        return substr($slug . '-' . $suffix, 0, 64);
    }
}
