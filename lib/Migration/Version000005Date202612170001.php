<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * IBF-WP-Sync (Vertrag ibf-wp-sync-v1): additive Tabellen für Fortbildungen,
 * Terminblöcke, Anmeldungen und Sync-State. WP-Post-ID / WP-Anmeldungs-ID sind
 * unique Fremdschlüssel (Idempotenz über Upsert).
 */
final class Version000005Date202612170001 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if (!$schema->hasTable('flz_bq_ibf_fortbildungen')) {
            $t = $schema->createTable('flz_bq_ibf_fortbildungen');
            $t->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
            $t->addColumn('wp_post_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
            $t->addColumn('title', Types::STRING, ['notnull' => true, 'length' => 255]);
            $t->addColumn('zielgruppe', Types::STRING, ['notnull' => true, 'length' => 255, 'default' => '']);
            $t->addColumn('ort', Types::STRING, ['notnull' => true, 'length' => 255, 'default' => '']);
            $t->addColumn('kapazitaet', Types::INTEGER, ['notnull' => true, 'unsigned' => true, 'default' => 0]);
            $t->addColumn('anmeldeschluss', Types::STRING, ['notnull' => true, 'length' => 10, 'default' => '']);
            $t->addColumn('sichtbar', Types::SMALLINT, ['notnull' => true, 'unsigned' => true, 'default' => 1]);
            $t->addColumn('felder', Types::TEXT, ['notnull' => true, 'default' => '']);
            $t->addColumn('source_updated_at', Types::DATETIME_IMMUTABLE, ['notnull' => true]);
            $t->addColumn('created_at', Types::DATETIME_IMMUTABLE, ['notnull' => true]);
            $t->addColumn('updated_at', Types::DATETIME_IMMUTABLE, ['notnull' => true]);
            $t->setPrimaryKey(['id']);
            $t->addUniqueIndex(['wp_post_id'], 'flz_bq_ibf_fb_wp_post_uniq');
        }

        if (!$schema->hasTable('flz_bq_ibf_termine')) {
            $t = $schema->createTable('flz_bq_ibf_termine');
            $t->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
            $t->addColumn('fortbildung_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
            $t->addColumn('datum', Types::DATE_IMMUTABLE, ['notnull' => true]);
            $t->addColumn('beginn', Types::STRING, ['notnull' => true, 'length' => 5]);
            $t->addColumn('ende', Types::STRING, ['notnull' => true, 'length' => 5]);
            $t->addColumn('position', Types::INTEGER, ['notnull' => true, 'unsigned' => true, 'default' => 0]);
            $t->setPrimaryKey(['id']);
            $t->addIndex(['fortbildung_id', 'position'], 'flz_bq_ibf_termin_fb_pos_idx');
            $t->addForeignKeyConstraint($schema->getTable('flz_bq_ibf_fortbildungen'), ['fortbildung_id'], ['id'], ['onDelete' => 'CASCADE'], 'flz_bq_ibf_termin_fb_fk');
        }

        if (!$schema->hasTable('flz_bq_ibf_anmeldungen')) {
            $t = $schema->createTable('flz_bq_ibf_anmeldungen');
            $t->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
            $t->addColumn('wp_anmeldung_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
            $t->addColumn('fortbildung_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
            $t->addColumn('name', Types::STRING, ['notnull' => true, 'length' => 255]);
            $t->addColumn('email', Types::STRING, ['notnull' => true, 'length' => 255]);
            $t->addColumn('status', Types::STRING, ['notnull' => true, 'length' => 20]);
            $t->addColumn('felder', Types::TEXT, ['notnull' => true, 'default' => '']);
            $t->addColumn('notiz', Types::TEXT, ['notnull' => true, 'default' => '']);
            $t->addColumn('source_created_at', Types::DATETIME_IMMUTABLE, ['notnull' => true]);
            $t->addColumn('source_updated_at', Types::DATETIME_IMMUTABLE, ['notnull' => true]);
            $t->addColumn('created_at', Types::DATETIME_IMMUTABLE, ['notnull' => true]);
            $t->addColumn('updated_at', Types::DATETIME_IMMUTABLE, ['notnull' => true]);
            $t->setPrimaryKey(['id']);
            $t->addUniqueIndex(['wp_anmeldung_id'], 'flz_bq_ibf_an_wp_anmeldung_uniq');
            $t->addIndex(['fortbildung_id'], 'flz_bq_ibf_an_fb_idx');
            $t->addForeignKeyConstraint($schema->getTable('flz_bq_ibf_fortbildungen'), ['fortbildung_id'], ['id'], ['onDelete' => 'CASCADE'], 'flz_bq_ibf_an_fb_fk');
        }

        if (!$schema->hasTable('flz_bq_ibf_sync_state')) {
            $t = $schema->createTable('flz_bq_ibf_sync_state');
            $t->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
            $t->addColumn('event_id', Types::STRING, ['notnull' => true, 'length' => 64]);
            $t->addColumn('event', Types::STRING, ['notnull' => true, 'length' => 64]);
            $t->addColumn('received_at', Types::DATETIME_IMMUTABLE, ['notnull' => true]);
            $t->setPrimaryKey(['id']);
            $t->addUniqueIndex(['event_id'], 'flz_bq_ibf_sync_event_uniq');
        }

        return $schema;
    }
}
