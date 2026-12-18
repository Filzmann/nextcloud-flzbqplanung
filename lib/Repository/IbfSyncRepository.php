<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Repository;

use OCP\AppFramework\Utility\ITimeFactory;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * Persistenz für den IBF-WP-Sync (Vertrag ibf-wp-sync-v1).
 * Fremdschlüssel: wp_post_id / wp_anmeldung_id (unique) — Upsert über
 * select-then-write; SQL ausschließlich über QueryBuilder mit gebundenen
 * Parametern.
 */
class IbfSyncRepository {
    public function __construct(private IDBConnection $db, private ITimeFactory $clock) {
    }

    private function now(): string {
        return $this->clock->now()->format('Y-m-d H:i:s');
    }

    /**
     * Quell-Zeitstempel (WP sendet ISO-8601, z. B. 2026-12-17T10:00:35+00:00)
     * in das DATETIME-Format Y-m-d H:i:s (UTC) der Sync-Tabellen normalisieren.
     */
    public static function normalizeSourceDateTime(string $value, ?string $fallback = null): string {
        $ts = strtotime($value);
        if ($ts !== false) {
            return gmdate('Y-m-d H:i:s', $ts);
        }
        if ($fallback !== null && ($fb = strtotime($fallback)) !== false) {
            return gmdate('Y-m-d H:i:s', $fb);
        }
        return gmdate('Y-m-d H:i:s');
    }

    /* ---------- Sync-State (Idempotenz über event_id) ---------- */

    public function eventSeen(string $eventId): bool {
        $qb = $this->db->getQueryBuilder();
        $result = $qb->select('id')->from('flz_bq_ibf_sync_state')
            ->where($qb->expr()->eq('event_id', $qb->createNamedParameter($eventId)))
            ->setMaxResults(1)->executeQuery();
        try {
            return $result->fetchAssociative() !== false;
        } finally {
            $result->closeCursor();
        }
    }

    public function recordEvent(string $eventId, string $event): void {
        $qb = $this->db->getQueryBuilder();
        $qb->insert('flz_bq_ibf_sync_state')->values([
            'event_id' => $qb->createNamedParameter($eventId),
            'event' => $qb->createNamedParameter($event),
            'received_at' => $qb->createNamedParameter($this->now()),
        ])->executeStatement();
    }

    /* ---------- Fortbildungen ---------- */

    public function findFortbildungByWpId(int $wpPostId): ?array {
        $qb = $this->db->getQueryBuilder();
        $result = $qb->select('*')->from('flz_bq_ibf_fortbildungen')
            ->where($qb->expr()->eq('wp_post_id', $qb->createNamedParameter($wpPostId, IQueryBuilder::PARAM_INT)))
            ->setMaxResults(1)->executeQuery();
        try {
            $row = $result->fetchAssociative();
            return $row === false ? null : $this->mapFortbildung($row);
        } finally {
            $result->closeCursor();
        }
    }

    /**
     * Fortbildung per Fremdschlüssel upsert'en. Liefert interne ID.
     */
    public function upsertFortbildung(array $fb): int {
        $existing = $this->findFortbildungByWpId((int)$fb['wp_post_id']);
        $now = $this->now();
        $felderJson = json_encode($fb['felder'] ?? [], JSON_UNESCAPED_UNICODE) ?: '[]';
        if ($existing === null) {
            $qb = $this->db->getQueryBuilder();
            $qb->insert('flz_bq_ibf_fortbildungen')->values([
                'wp_post_id' => $qb->createNamedParameter((int)$fb['wp_post_id'], IQueryBuilder::PARAM_INT),
                'title' => $qb->createNamedParameter((string)$fb['title']),
                'kurzbeschreibung' => $qb->createNamedParameter((string)($fb['kurzbeschreibung'] ?? '')),
                'zielgruppe' => $qb->createNamedParameter((string)($fb['zielgruppe'] ?? '')),
                'ort' => $qb->createNamedParameter((string)($fb['ort'] ?? '')),
                'kapazitaet' => $qb->createNamedParameter((int)($fb['kapazitaet'] ?? 0), IQueryBuilder::PARAM_INT),
                'anmeldeschluss' => $qb->createNamedParameter((string)($fb['anmeldeschluss'] ?? '')),
                'sichtbar' => $qb->createNamedParameter(!empty($fb['sichtbar']) ? 1 : 0, IQueryBuilder::PARAM_INT),
                'kategorie' => $qb->createNamedParameter((string)($fb['kategorie'] ?? '')),
                'farbe' => $qb->createNamedParameter((string)($fb['farbe'] ?? '')),
                'felder' => $qb->createNamedParameter($felderJson),
                'source_updated_at' => $qb->createNamedParameter(self::normalizeSourceDateTime((string)$fb['updated_at'])),
                'created_at' => $qb->createNamedParameter($now),
                'updated_at' => $qb->createNamedParameter($now),
            ])->executeStatement();
            return (int)$qb->getLastInsertId();
        }
        $qb = $this->db->getQueryBuilder();
        $qb->update('flz_bq_ibf_fortbildungen')
            ->set('title', $qb->createNamedParameter((string)$fb['title']))
            ->set('kurzbeschreibung', $qb->createNamedParameter((string)($fb['kurzbeschreibung'] ?? '')))
            ->set('zielgruppe', $qb->createNamedParameter((string)($fb['zielgruppe'] ?? '')))
            ->set('ort', $qb->createNamedParameter((string)($fb['ort'] ?? '')))
            ->set('kapazitaet', $qb->createNamedParameter((int)($fb['kapazitaet'] ?? 0), IQueryBuilder::PARAM_INT))
            ->set('anmeldeschluss', $qb->createNamedParameter((string)($fb['anmeldeschluss'] ?? '')))
            ->set('sichtbar', $qb->createNamedParameter(!empty($fb['sichtbar']) ? 1 : 0, IQueryBuilder::PARAM_INT))
            ->set('kategorie', $qb->createNamedParameter((string)($fb['kategorie'] ?? '')))
            ->set('farbe', $qb->createNamedParameter((string)($fb['farbe'] ?? '')))
            ->set('felder', $qb->createNamedParameter($felderJson))
            ->set('source_updated_at', $qb->createNamedParameter(self::normalizeSourceDateTime((string)$fb['updated_at'])))
            ->set('updated_at', $qb->createNamedParameter($now))
            ->where($qb->expr()->eq('wp_post_id', $qb->createNamedParameter((int)$fb['wp_post_id'], IQueryBuilder::PARAM_INT)))
            ->executeStatement();
        return (int)$existing['id'];
    }

    /**
     * Terminblöcke einer Fortbildung ersetzen (delete + insert, idempotent).
     *
     * @param array<int, array{datum: string, beginn: string, ende: string}> $termine
     */
    public function replaceTermine(int $fortbildungId, array $termine): void {
        $qb = $this->db->getQueryBuilder();
        $qb->delete('flz_bq_ibf_termine')
            ->where($qb->expr()->eq('fortbildung_id', $qb->createNamedParameter($fortbildungId, IQueryBuilder::PARAM_INT)))
            ->executeStatement();
        $position = 0;
        foreach ($termine as $t) {
            $position++;
            $qb = $this->db->getQueryBuilder();
            $qb->insert('flz_bq_ibf_termine')->values([
                'fortbildung_id' => $qb->createNamedParameter($fortbildungId, IQueryBuilder::PARAM_INT),
                'datum' => $qb->createNamedParameter((string)$t['datum']),
                'beginn' => $qb->createNamedParameter((string)$t['beginn']),
                'ende' => $qb->createNamedParameter((string)$t['ende']),
                'position' => $qb->createNamedParameter($position, IQueryBuilder::PARAM_INT),
            ])->executeStatement();
        }
    }

    public function deleteFortbildungByWpId(int $wpPostId): bool {
        $existing = $this->findFortbildungByWpId($wpPostId);
        if ($existing === null) {
            return false;
        }
        $qb = $this->db->getQueryBuilder();
        $qb->delete('flz_bq_ibf_fortbildungen')
            ->where($qb->expr()->eq('wp_post_id', $qb->createNamedParameter($wpPostId, IQueryBuilder::PARAM_INT)))
            ->executeStatement();
        return true;
    }

    /**
     * Fremdschlüssel migrieren (NC-Platzhalter < 0 -> echte WP-Post-ID,
     * Vertrag §11). Liefert true, wenn ein Datensatz umgebogen wurde.
     */
    public function migrateWpPostId(int $fromWpPostId, int $toWpPostId): bool {
        if ($this->findFortbildungByWpId($toWpPostId) !== null) {
            return false; // Ziel existiert bereits — nicht überschreiben.
        }
        $qb = $this->db->getQueryBuilder();
        $qb->update('flz_bq_ibf_fortbildungen')
            ->set('wp_post_id', $qb->createNamedParameter($toWpPostId, IQueryBuilder::PARAM_INT))
            ->where($qb->expr()->eq('wp_post_id', $qb->createNamedParameter($fromWpPostId, IQueryBuilder::PARAM_INT)))
            ->executeStatement();
        return $this->findFortbildungByWpId($toWpPostId) !== null;
    }

    /**
     * Nächste NC-seitige Platzhalter-wp_post_id (reservierter negativer Bereich,
     * Vertrag §11): WP ersetzt sie beim Anlegen durch die echte Post-ID.
     */
    public function nextNegativeWpPostId(): int {
        $max = 0;
        foreach ($this->fortbildungen() as $fb) {
            if ($fb['wpPostId'] < 0) {
                $max = max($max, -$fb['wpPostId']);
            }
        }
        return -($max + 1);
    }

    /** @return list<array<string, mixed>> */
    /**
     * Fortbildungen auflisten. Ohne $includeDeleted werden als gelöscht
     * markierte (historische, archivierte) Datensätze ausgeblendet.
     *
     * @return list<array<string, mixed>>
     */
    public function fortbildungen(bool $includeDeleted = false): array {
        $qb = $this->db->getQueryBuilder();
        $result = $qb->select('*')->from('flz_bq_ibf_fortbildungen')
            ->orderBy('wp_post_id', 'ASC')->executeQuery();
        try {
            $rows = $result->fetchAllAssociative();
        } finally {
            $result->closeCursor();
        }
        if (!$includeDeleted) {
            $rows = array_values(array_filter($rows, static fn (array $row): bool => ($row['deleted_at'] ?? '') === '' || $row['deleted_at'] === null));
        }
        return array_map(fn (array $row): array => $this->mapFortbildung($row), $rows);
    }

    /**
     * Fortbildung als gelöscht markieren (Soft-Delete, Archiv-Modus für
     * historische Fortbildungen). Liefert false, wenn unbekannt.
     */
    public function markFortbildungDeleted(int $wpPostId, string $deletedAt): bool {
        $existing = $this->findFortbildungByWpId($wpPostId);
        if ($existing === null) {
            return false;
        }
        $qb = $this->db->getQueryBuilder();
        $qb->update('flz_bq_ibf_fortbildungen')
            ->set('deleted_at', $qb->createNamedParameter($deletedAt))
            ->set('updated_at', $qb->createNamedParameter($this->now()))
            ->where($qb->expr()->eq('wp_post_id', $qb->createNamedParameter($wpPostId, IQueryBuilder::PARAM_INT)))
            ->executeStatement();
        return true;
    }

    /**
     * Alle Anmeldungen einer Fortbildung löschen (Hart-Löschung personenbezogener
     * Daten im Modus "aktuell/zukünftig"). Liefert die Anzahl der Löschungen.
     */
    public function deleteAnmeldungenByFortbildungId(int $fortbildungId): int {
        $qb = $this->db->getQueryBuilder();
        return $qb->delete('flz_bq_ibf_anmeldungen')
            ->where($qb->expr()->eq('fortbildung_id', $qb->createNamedParameter($fortbildungId, IQueryBuilder::PARAM_INT)))
            ->executeStatement();
    }

    /**
     * Alle Terminblöcke einer Fortbildung löschen. Liefert die Anzahl der Löschungen.
     */
    public function deleteTermineByFortbildungId(int $fortbildungId): int {
        $qb = $this->db->getQueryBuilder();
        return $qb->delete('flz_bq_ibf_termine')
            ->where($qb->expr()->eq('fortbildung_id', $qb->createNamedParameter($fortbildungId, IQueryBuilder::PARAM_INT)))
            ->executeStatement();
    }

    /** @return list<array<string, mixed>> */
    public function termine(int $fortbildungId): array {
        $qb = $this->db->getQueryBuilder();
        $result = $qb->select('*')->from('flz_bq_ibf_termine')
            ->where($qb->expr()->eq('fortbildung_id', $qb->createNamedParameter($fortbildungId, IQueryBuilder::PARAM_INT)))
            ->orderBy('position', 'ASC')->executeQuery();
        try {
            return array_map(static fn (array $row): array => [
                'datum' => (string)$row['datum'],
                'beginn' => (string)$row['beginn'],
                'ende' => (string)$row['ende'],
            ], $result->fetchAllAssociative());
        } finally {
            $result->closeCursor();
        }
    }

    /* ---------- Anmeldungen ---------- */

    public function findAnmeldungByWpId(int $wpAnmeldungId): ?array {
        $qb = $this->db->getQueryBuilder();
        $result = $qb->select('*')->from('flz_bq_ibf_anmeldungen')
            ->where($qb->expr()->eq('wp_anmeldung_id', $qb->createNamedParameter($wpAnmeldungId, IQueryBuilder::PARAM_INT)))
            ->setMaxResults(1)->executeQuery();
        try {
            $row = $result->fetchAssociative();
            return $row === false ? null : $this->mapAnmeldung($row);
        } finally {
            $result->closeCursor();
        }
    }

    /**
     * Anmeldung per Fremdschlüssel upsert'en. Liefert interne ID.
     */
    public function upsertAnmeldung(array $an): int {
        $existing = $this->findAnmeldungByWpId((int)$an['wp_anmeldung_id']);
        $now = $this->now();
        $felderJson = json_encode($an['felder'] ?? [], JSON_UNESCAPED_UNICODE) ?: '[]';
        if ($existing === null) {
            $qb = $this->db->getQueryBuilder();
            $qb->insert('flz_bq_ibf_anmeldungen')->values([
                'wp_anmeldung_id' => $qb->createNamedParameter((int)$an['wp_anmeldung_id'], IQueryBuilder::PARAM_INT),
                'fortbildung_id' => $qb->createNamedParameter((int)$an['wp_post_id'], IQueryBuilder::PARAM_INT),
                'name' => $qb->createNamedParameter((string)$an['name']),
                'email' => $qb->createNamedParameter((string)$an['email']),
                'status' => $qb->createNamedParameter((string)$an['status']),
                'felder' => $qb->createNamedParameter($felderJson),
                'notiz' => $qb->createNamedParameter((string)($an['notiz'] ?? '')),
                'source_created_at' => $qb->createNamedParameter(self::normalizeSourceDateTime((string)($an['created_at'] ?? ''), $now)),
                'source_updated_at' => $qb->createNamedParameter(self::normalizeSourceDateTime((string)$an['updated_at'])),
                'created_at' => $qb->createNamedParameter($now),
                'updated_at' => $qb->createNamedParameter($now),
            ])->executeStatement();
            return (int)$qb->getLastInsertId();
        }
        $qb = $this->db->getQueryBuilder();
        $qb->update('flz_bq_ibf_anmeldungen')
            ->set('fortbildung_id', $qb->createNamedParameter((int)$an['wp_post_id'], IQueryBuilder::PARAM_INT))
            ->set('name', $qb->createNamedParameter((string)$an['name']))
            ->set('email', $qb->createNamedParameter((string)$an['email']))
            ->set('status', $qb->createNamedParameter((string)$an['status']))
            ->set('felder', $qb->createNamedParameter($felderJson))
            ->set('notiz', $qb->createNamedParameter((string)($an['notiz'] ?? '')))
            ->set('source_updated_at', $qb->createNamedParameter(self::normalizeSourceDateTime((string)$an['updated_at'])))
            ->set('updated_at', $qb->createNamedParameter($now))
            ->where($qb->expr()->eq('wp_anmeldung_id', $qb->createNamedParameter((int)$an['wp_anmeldung_id'], IQueryBuilder::PARAM_INT)))
            ->executeStatement();
        return (int)$existing['id'];
    }

    public function deleteAnmeldungByWpId(int $wpAnmeldungId): bool {
        $existing = $this->findAnmeldungByWpId($wpAnmeldungId);
        if ($existing === null) {
            return false;
        }
        $qb = $this->db->getQueryBuilder();
        $qb->delete('flz_bq_ibf_anmeldungen')
            ->where($qb->expr()->eq('wp_anmeldung_id', $qb->createNamedParameter($wpAnmeldungId, IQueryBuilder::PARAM_INT)))
            ->executeStatement();
        return true;
    }

    public function setAnmeldungStatus(int $wpAnmeldungId, string $status, string $sourceUpdatedAt): bool {
        $existing = $this->findAnmeldungByWpId($wpAnmeldungId);
        if ($existing === null) {
            return false;
        }
        $qb = $this->db->getQueryBuilder();
        $qb->update('flz_bq_ibf_anmeldungen')
            ->set('status', $qb->createNamedParameter($status))
            ->set('source_updated_at', $qb->createNamedParameter(self::normalizeSourceDateTime($sourceUpdatedAt)))
            ->set('updated_at', $qb->createNamedParameter($this->now()))
            ->where($qb->expr()->eq('wp_anmeldung_id', $qb->createNamedParameter($wpAnmeldungId, IQueryBuilder::PARAM_INT)))
            ->executeStatement();
        return true;
    }

    /**
     * Z45.3: Anzahl aktiver Anmeldungen zu einer Fortbildung anhand ihres Titels
     * (Run-Label "BQ JJJJ-MM" wird als Fortbildungstitel synchronisiert).
     * Stornierte/abgelehnte Anmeldungen zaehlen nicht.
     */
    public function countAnmeldungenByTitle(string $fortbildungTitle): int {
        $qb = $this->db->getQueryBuilder();
        $result = $qb->select($qb->func()->count('*', 'cnt'))
            ->from('flz_bq_ibf_anmeldungen', 'a')
            ->innerJoin('a', 'flz_bq_ibf_fortbildungen', 'f', $qb->expr()->eq('f.id', 'a.fortbildung_id'))
            ->where($qb->expr()->eq('f.title', $qb->createNamedParameter($fortbildungTitle)))
            ->andWhere($qb->expr()->notIn('a.status', $qb->createNamedParameter(['storniert', 'abgelehnt'], IQueryBuilder::PARAM_STR_ARRAY)))
            ->executeQuery();
        try {
            return (int)$result->fetchOne();
        } finally {
            $result->closeCursor();
        }
    }

    /** @return list<array<string, mixed>> */
    public function anmeldungen(?int $fortbildungId = null): array {
        $qb = $this->db->getQueryBuilder();
        $query = $qb->select('*')->from('flz_bq_ibf_anmeldungen');
        if ($fortbildungId !== null) {
            $query->where($qb->expr()->eq('fortbildung_id', $qb->createNamedParameter($fortbildungId, IQueryBuilder::PARAM_INT)));
        }
        $result = $query->orderBy('wp_anmeldung_id', 'ASC')->executeQuery();
        try {
            return array_map(fn (array $row): array => $this->mapAnmeldung($row), $result->fetchAllAssociative());
        } finally {
            $result->closeCursor();
        }
    }

    /* ---------- Mapping ---------- */

    /** @param array<string, mixed> $row */
    private function mapFortbildung(array $row): array {
        return [
            'id' => (int)$row['id'],
            'wpPostId' => (int)$row['wp_post_id'],
            'title' => (string)$row['title'],
            'kurzbeschreibung' => (string)($row['kurzbeschreibung'] ?? ''),
            'zielgruppe' => (string)$row['zielgruppe'],
            'ort' => (string)$row['ort'],
            'kapazitaet' => (int)$row['kapazitaet'],
            'anmeldeschluss' => (string)$row['anmeldeschluss'],
            'sichtbar' => (bool)$row['sichtbar'],
            'kategorie' => (string)($row['kategorie'] ?? ''),
            'farbe' => (string)($row['farbe'] ?? ''),
            'felder' => json_decode((string)$row['felder'], true) ?: [],
            'sourceUpdatedAt' => (string)$row['source_updated_at'],
            'deletedAt' => (string)($row['deleted_at'] ?? ''),
            'termine' => [],
        ];
    }

    /** @param array<string, mixed> $row */
    private function mapAnmeldung(array $row): array {
        return [
            'id' => (int)$row['id'],
            'wpAnmeldungId' => (int)$row['wp_anmeldung_id'],
            'wpPostId' => (int)$row['fortbildung_id'],
            'name' => (string)$row['name'],
            'email' => (string)$row['email'],
            'status' => (string)$row['status'],
            'felder' => json_decode((string)$row['felder'], true) ?: [],
            'notiz' => (string)$row['notiz'],
            'sourceUpdatedAt' => (string)$row['source_updated_at'],
        ];
    }
}
