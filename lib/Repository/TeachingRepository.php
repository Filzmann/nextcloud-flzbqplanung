<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Repository;

use DomainException;
use OCA\FlzBqPlanning\Contract\TeachingStore;
use OCA\FlzBqPlanning\Exception\ConflictException;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;
use Throwable;

final class TeachingRepository implements TeachingStore {
    public function __construct(private IDBConnection $db, private ITimeFactory $clock) {
    }

    public function createLecturer(array $lecturer): int {
        $now = $this->now();
        $qb = $this->db->getQueryBuilder();
        $qb->insert('flz_bq_lecturers')->values([
            'kind' => $qb->createNamedParameter($lecturer['kind']),
            'nextcloud_uid' => $qb->createNamedParameter($lecturer['nextcloudUid']),
            'display_name' => $qb->createNamedParameter($lecturer['displayName']),
            'email' => $qb->createNamedParameter($lecturer['email']),
            // Z56: Telefonnummer (optional, externe Dozent*innen)
            'phone' => $qb->createNamedParameter($lecturer['phone'] ?? null, ($lecturer['phone'] ?? null) === null ? IQueryBuilder::PARAM_NULL : IQueryBuilder::PARAM_STR),
            'active' => $qb->createNamedParameter(1, IQueryBuilder::PARAM_INT),
            'version' => $qb->createNamedParameter(1, IQueryBuilder::PARAM_INT),
            'created_by' => $qb->createNamedParameter($lecturer['createdBy']),
            'created_at' => $qb->createNamedParameter($now),
            'updated_by' => $qb->createNamedParameter($lecturer['createdBy']),
            'updated_at' => $qb->createNamedParameter($now),
        ])->executeStatement();
        return (int)$qb->getLastInsertId();
    }

    public function lecturers(?string $kind = null): array {
        $qb = $this->db->getQueryBuilder();
        $qb->select('*')->from('flz_bq_lecturers');
        if ($kind !== null) {
            if (!in_array($kind, ['internal', 'external'], true)) {
                throw new DomainException('Der Dozentinnentyp ist ungültig.');
            }
            $qb->where($qb->expr()->eq('kind', $qb->createNamedParameter($kind)));
        }
        $result = $qb->orderBy('kind', 'ASC')->addOrderBy('id', 'ASC')->executeQuery();
        try {
            return array_map([$this, 'mapLecturer'], $result->fetchAllAssociative());
        } finally {
            $result->closeCursor();
        }
    }

    public function lecturer(int $lecturerId): array {
        return $this->one('flz_bq_lecturers', $lecturerId, [$this, 'mapLecturer'], 'Die Dozentin wurde nicht gefunden.');
    }

    public function updateLecturerStatus(
        int $lecturerId,
        bool $fromActive,
        bool $toActive,
        int $expectedVersion,
        string $actorUid,
    ): array {
        $qb = $this->db->getQueryBuilder();
        $affected = $qb->update('flz_bq_lecturers')
            ->set('active', $qb->createNamedParameter($toActive ? 1 : 0, IQueryBuilder::PARAM_INT))
            ->set('version', $qb->createFunction('version + 1'))
            ->set('updated_by', $qb->createNamedParameter($actorUid))
            ->set('updated_at', $qb->createNamedParameter($this->now()))
            ->where($qb->expr()->eq('id', $qb->createNamedParameter($lecturerId, IQueryBuilder::PARAM_INT)))
            ->andWhere($qb->expr()->eq('active', $qb->createNamedParameter($fromActive ? 1 : 0, IQueryBuilder::PARAM_INT)))
            ->andWhere($qb->expr()->eq('version', $qb->createNamedParameter($expectedVersion, IQueryBuilder::PARAM_INT)))
            ->executeStatement();
        if ($affected !== 1) {
            throw new DomainException('Das Dozentinnenprofil wurde zwischenzeitlich geändert.');
        }
        return $this->lecturer($lecturerId);
    }

    /** Z56: Dozentin bearbeiten (displayName/email/phone) mit Versionsprüfung. */
    public function updateLecturer(int $lecturerId, array $fields, int $expectedVersion, string $actorUid): array {
        $qb = $this->db->getQueryBuilder();
        $displayName = array_key_exists('displayName', $fields) ? $fields['displayName'] : null;
        $email = array_key_exists('email', $fields) ? $fields['email'] : null;
        $phone = array_key_exists('phone', $fields) ? $fields['phone'] : null;
        $param = static fn (?string $value) => $qb->createNamedParameter($value, $value === null ? IQueryBuilder::PARAM_NULL : IQueryBuilder::PARAM_STR);
        $affected = $qb->update('flz_bq_lecturers')
            ->set('display_name', $param($displayName))
            ->set('email', $param($email))
            ->set('phone', $param($phone))
            ->set('version', $qb->createFunction('version + 1'))
            ->set('updated_by', $qb->createNamedParameter($actorUid))
            ->set('updated_at', $qb->createNamedParameter($this->now()))
            ->where($qb->expr()->eq('id', $qb->createNamedParameter($lecturerId, IQueryBuilder::PARAM_INT)))
            ->andWhere($qb->expr()->eq('version', $qb->createNamedParameter($expectedVersion, IQueryBuilder::PARAM_INT)))
            ->executeStatement();
        if ($affected !== 1) {
            throw new DomainException('Das Dozentinnenprofil wurde zwischenzeitlich geändert.');
        }
        return $this->lecturer($lecturerId);
    }

    public function run(int $runId): array {
        return $this->one('flz_bq_runs', $runId, static fn (array $row): array => [
            'id' => (int)$row['id'],
            'label' => (string)($row['label'] ?? ''),
            'status' => (string)$row['status'],
            'version' => (int)$row['version'],
            'leadLecturerId' => $row['lead_lecturer_id'] === null ? null : (int)$row['lead_lecturer_id'],
        ], 'Der BQ-Durchlauf wurde nicht gefunden.');
    }

    public function module(int $moduleId): array {
        return $this->one('flz_bq_modules', $moduleId, fn (array $row): array => [
            'id' => (int)$row['id'],
            'runId' => (int)$row['run_id'],
            'title' => (string)$row['title'],
            'date' => $this->dateValue($row['module_date'] ?? null),
            'startsAt' => ($row['starts_at'] ?? null) === null ? '' : (string)$row['starts_at'],
            'endsAt' => ($row['ends_at'] ?? null) === null ? '' : (string)$row['ends_at'],
            'version' => (int)$row['version'],
            'lecturerMode' => (string)($row['lecturer_mode'] ?? 'none'),
            'lecturerId' => $row['lecturer_id'] === null ? null : (int)$row['lecturer_id'],
        ], 'Das Curriculum-Modul wurde nicht gefunden.');
    }

    public function setLead(int $runId, int $lecturerId, int $expectedVersion, string $actorUid): array {
        $qb = $this->db->getQueryBuilder();
        $affected = $qb->update('flz_bq_runs')
            ->set('lead_lecturer_id', $qb->createNamedParameter($lecturerId, IQueryBuilder::PARAM_INT))
            ->set('version', $qb->createFunction('version + 1'))
            ->set('updated_by', $qb->createNamedParameter($actorUid))
            ->set('updated_at', $qb->createNamedParameter($this->now()))
            ->where($qb->expr()->eq('id', $qb->createNamedParameter($runId, IQueryBuilder::PARAM_INT)))
            ->andWhere($qb->expr()->eq('status', $qb->createNamedParameter('draft')))
            ->andWhere($qb->expr()->eq('version', $qb->createNamedParameter($expectedVersion, IQueryBuilder::PARAM_INT)))
            ->executeStatement();
        if ($affected !== 1) throw new DomainException('Der BQ-Durchlauf wurde zwischenzeitlich geändert.');
        return $this->run($runId);
    }

    /** Z46: Haupt-PFK in alle Run-Module mit lecturer_mode='lead' aufloesen. */
    public function setLeadOnModules(int $runId, int $lecturerId): int {
        $qb = $this->db->getQueryBuilder();
        return (int)$qb->update('flz_bq_modules')
            ->set('lecturer_id', $qb->createNamedParameter($lecturerId, IQueryBuilder::PARAM_INT))
            ->where($qb->expr()->eq('run_id', $qb->createNamedParameter($runId, IQueryBuilder::PARAM_INT)))
            ->andWhere($qb->expr()->eq('lecturer_mode', $qb->createNamedParameter('lead')))
            ->executeStatement();
    }

    public function activeRequestForModule(int $moduleId): ?array {
        $qb = $this->db->getQueryBuilder();
        $result = $qb->select('*')->from('flz_bq_lecturer_requests')
            ->where($qb->expr()->eq('module_id', $qb->createNamedParameter($moduleId, IQueryBuilder::PARAM_INT)))
            ->andWhere($qb->expr()->orX(
                $qb->expr()->eq('status', $qb->createNamedParameter('requested')),
                $qb->expr()->eq('status', $qb->createNamedParameter('confirmed')),
            ))->setMaxResults(1)->executeQuery();
        try {
            $row = $result->fetchAssociative();
            return $row === false ? null : $this->mapRequest($row);
        } finally {
            $result->closeCursor();
        }
    }

    public function createRequest(array $request, int $expectedRunVersion, int $expectedModuleVersion, string $actorUid): int {
        $module = $this->module((int)$request['moduleId']);
        $this->db->beginTransaction();
        try {
            $run = $this->db->getQueryBuilder();
            $runAffected = $run->update('flz_bq_runs')
                ->set('version', $run->createFunction('version + 1'))
                ->set('updated_by', $run->createNamedParameter($actorUid))
                ->set('updated_at', $run->createNamedParameter($this->now()))
                ->where($run->expr()->eq('id', $run->createNamedParameter($module['runId'], IQueryBuilder::PARAM_INT)))
                ->andWhere($run->expr()->eq('status', $run->createNamedParameter('draft')))
                ->andWhere($run->expr()->eq('version', $run->createNamedParameter($expectedRunVersion, IQueryBuilder::PARAM_INT)))
                ->executeStatement();
            if ($runAffected !== 1) throw new DomainException('Der BQ-Durchlauf wurde zwischenzeitlich geändert.');

            $moduleQb = $this->db->getQueryBuilder();
            $moduleAffected = $moduleQb->update('flz_bq_modules')
                ->set('version', $moduleQb->createFunction('version + 1'))
                ->where($moduleQb->expr()->eq('id', $moduleQb->createNamedParameter($request['moduleId'], IQueryBuilder::PARAM_INT)))
                ->andWhere($moduleQb->expr()->eq('version', $moduleQb->createNamedParameter($expectedModuleVersion, IQueryBuilder::PARAM_INT)))
                ->executeStatement();
            if ($moduleAffected !== 1) throw new DomainException('Das Curriculum-Modul wurde zwischenzeitlich geändert.');

            $now = $this->now();
            $qb = $this->db->getQueryBuilder();
            $qb->insert('flz_bq_lecturer_requests')->values([
                'module_id' => $qb->createNamedParameter($request['moduleId'], IQueryBuilder::PARAM_INT),
                'lecturer_id' => $qb->createNamedParameter($request['lecturerId'], IQueryBuilder::PARAM_INT),
                'status' => $qb->createNamedParameter('requested'),
                'version' => $qb->createNamedParameter(1, IQueryBuilder::PARAM_INT),
                'created_by' => $qb->createNamedParameter($actorUid),
                'created_at' => $qb->createNamedParameter($now),
                'updated_by' => $qb->createNamedParameter($actorUid),
                'updated_at' => $qb->createNamedParameter($now),
            ])->executeStatement();
            $id = (int)$qb->getLastInsertId();
            $this->db->commit();
            return $id;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function request(int $requestId): array {
        return $this->one('flz_bq_lecturer_requests', $requestId, [$this, 'mapRequest'], 'Die Dozentinnenanfrage wurde nicht gefunden.');
    }

    public function requests(): array {
        $qb = $this->db->getQueryBuilder();
        $result = $qb->select('*')->from('flz_bq_lecturer_requests')
            ->orderBy('id', 'DESC')->executeQuery();
        try {
            return array_map([$this, 'mapRequest'], $result->fetchAllAssociative());
        } finally {
            $result->closeCursor();
        }
    }

    public function transitionRequest(
        int $requestId,
        string $from,
        string $to,
        int $expectedVersion,
        string $actorUid,
        string $assignmentAction,
    ): array {
        $request = $this->request($requestId);
        $this->db->beginTransaction();
        try {
            $qb = $this->db->getQueryBuilder();
            $affected = $qb->update('flz_bq_lecturer_requests')
                ->set('status', $qb->createNamedParameter($to))
                ->set('version', $qb->createFunction('version + 1'))
                ->set('updated_by', $qb->createNamedParameter($actorUid))
                ->set('updated_at', $qb->createNamedParameter($this->now()))
                ->where($qb->expr()->eq('id', $qb->createNamedParameter($requestId, IQueryBuilder::PARAM_INT)))
                ->andWhere($qb->expr()->eq('status', $qb->createNamedParameter($from)))
                ->andWhere($qb->expr()->eq('version', $qb->createNamedParameter($expectedVersion, IQueryBuilder::PARAM_INT)))
                ->executeStatement();
            if ($affected !== 1) throw new DomainException('Die Dozentinnenanfrage wurde zwischenzeitlich geändert.');

            if ($assignmentAction !== 'none') {
                $module = $this->db->getQueryBuilder();
                $value = $assignmentAction === 'assign'
                    ? $module->createNamedParameter($request['lecturerId'], IQueryBuilder::PARAM_INT)
                    : $module->createNamedParameter(null);
                $module->update('flz_bq_modules')
                    ->set('lecturer_id', $value)
                    ->set('version', $module->createFunction('version + 1'))
                    ->where($module->expr()->eq('id', $module->createNamedParameter($request['moduleId'], IQueryBuilder::PARAM_INT)));
                if ($assignmentAction === 'clear') {
                    $module->andWhere($module->expr()->eq('lecturer_id', $module->createNamedParameter($request['lecturerId'], IQueryBuilder::PARAM_INT)));
                }
                $module->executeStatement();
            }
            $this->db->commit();
            return $this->request($requestId);
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    /**
     * Z54: Run-Level-Zuordnung Dozentin×Durchlauf upsert (module_id NULL, run_id gesetzt).
     * @return array<string,mixed>
     */
    public function setRunAssignment(int $runId, int $lecturerId, string $status, ?string $comment, string $actorUid): array {
        $this->run($runId);
        $this->db->beginTransaction();
        try {
            $find = $this->db->getQueryBuilder();
            $result = $find->select('*')->from('flz_bq_lecturer_requests')
                ->where($find->expr()->eq('run_id', $find->createNamedParameter($runId, IQueryBuilder::PARAM_INT)))
                ->andWhere($find->expr()->eq('lecturer_id', $find->createNamedParameter($lecturerId, IQueryBuilder::PARAM_INT)))
                ->andWhere($find->expr()->isNull('module_id'))
                ->setMaxResults(1)->executeQuery();
            try {
                $existing = $result->fetchAssociative();
            } finally {
                $result->closeCursor();
            }
            $now = $this->now();
            if ($existing !== false) {
                $qb = $this->db->getQueryBuilder();
                $qb->update('flz_bq_lecturer_requests')
                    ->set('status', $qb->createNamedParameter($status))
                    ->set('comment', $qb->createNamedParameter($comment, $comment === null ? IQueryBuilder::PARAM_NULL : IQueryBuilder::PARAM_STR))
                    ->set('version', $qb->createFunction('version + 1'))
                    ->set('updated_by', $qb->createNamedParameter($actorUid))
                    ->set('updated_at', $qb->createNamedParameter($now))
                    ->where($qb->expr()->eq('id', $qb->createNamedParameter((int)$existing['id'], IQueryBuilder::PARAM_INT)))
                    ->executeStatement();
                $id = (int)$existing['id'];
            } else {
                $qb = $this->db->getQueryBuilder();
                $qb->insert('flz_bq_lecturer_requests')->values([
                    'module_id' => $qb->createNamedParameter(null, IQueryBuilder::PARAM_NULL),
                    'run_id' => $qb->createNamedParameter($runId, IQueryBuilder::PARAM_INT),
                    'lecturer_id' => $qb->createNamedParameter($lecturerId, IQueryBuilder::PARAM_INT),
                    'status' => $qb->createNamedParameter($status),
                    'comment' => $qb->createNamedParameter($comment, $comment === null ? IQueryBuilder::PARAM_NULL : IQueryBuilder::PARAM_STR),
                    'version' => $qb->createNamedParameter(1, IQueryBuilder::PARAM_INT),
                    'created_by' => $qb->createNamedParameter($actorUid),
                    'created_at' => $qb->createNamedParameter($now),
                    'updated_by' => $qb->createNamedParameter($actorUid),
                    'updated_at' => $qb->createNamedParameter($now),
                ])->executeStatement();
                $id = (int)$qb->getLastInsertId();
            }
            $this->db->commit();
            return $this->request($id);
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    /**
     * Z59: Modul-Level-Zuordnung Dozentin×Modul mit konkretem Termin upsert —
     * moduleId gesetzt; runId und moduleDate werden aus dem Modul abgeleitet.
     * @return array<string,mixed>
     */
    public function setModuleAssignment(int $moduleId, int $lecturerId, string $status, ?string $comment, string $actorUid): array {
        $module = $this->module($moduleId);
        $runId = (int)$module['runId'];
        $moduleDate = ($module['date'] ?? '') === '' ? null : (string)$module['date'];
        $this->db->beginTransaction();
        try {
            // Z62: pro Modul max. 1 Dozentin — bestehende Modul-Level-Zeile einer anderen Dozentin -> 409
            $other = $this->db->getQueryBuilder();
            $otherResult = $other->select('id', 'lecturer_id')->from('flz_bq_lecturer_requests')
                ->where($other->expr()->eq('module_id', $other->createNamedParameter($moduleId, IQueryBuilder::PARAM_INT)))
                ->andWhere($other->expr()->neq('lecturer_id', $other->createNamedParameter($lecturerId, IQueryBuilder::PARAM_INT)))
                ->setMaxResults(1)->executeQuery();
            try {
                $otherRow = $otherResult->fetchAssociative();
            } finally {
                $otherResult->closeCursor();
            }
            if ($otherRow !== false) {
                throw new ConflictException('Dieses Modul ist bereits einer anderen Dozentin zugeordnet.');
            }
            $find = $this->db->getQueryBuilder();
            $result = $find->select('*')->from('flz_bq_lecturer_requests')
                ->where($find->expr()->eq('module_id', $find->createNamedParameter($moduleId, IQueryBuilder::PARAM_INT)))
                ->andWhere($find->expr()->eq('lecturer_id', $find->createNamedParameter($lecturerId, IQueryBuilder::PARAM_INT)))
                ->setMaxResults(1)->executeQuery();
            try {
                $existing = $result->fetchAssociative();
            } finally {
                $result->closeCursor();
            }
            $now = $this->now();
            if ($existing !== false) {
                $qb = $this->db->getQueryBuilder();
                $qb->update('flz_bq_lecturer_requests')
                    ->set('run_id', $qb->createNamedParameter($runId, IQueryBuilder::PARAM_INT))
                    ->set('module_date', $qb->createNamedParameter($moduleDate, $moduleDate === null ? IQueryBuilder::PARAM_NULL : IQueryBuilder::PARAM_STR))
                    ->set('status', $qb->createNamedParameter($status))
                    ->set('comment', $qb->createNamedParameter($comment, $comment === null ? IQueryBuilder::PARAM_NULL : IQueryBuilder::PARAM_STR))
                    ->set('version', $qb->createFunction('version + 1'))
                    ->set('updated_by', $qb->createNamedParameter($actorUid))
                    ->set('updated_at', $qb->createNamedParameter($now))
                    ->where($qb->expr()->eq('id', $qb->createNamedParameter((int)$existing['id'], IQueryBuilder::PARAM_INT)))
                    ->executeStatement();
                $id = (int)$existing['id'];
            } else {
                $qb = $this->db->getQueryBuilder();
                $qb->insert('flz_bq_lecturer_requests')->values([
                    'module_id' => $qb->createNamedParameter($moduleId, IQueryBuilder::PARAM_INT),
                    'run_id' => $qb->createNamedParameter($runId, IQueryBuilder::PARAM_INT),
                    'module_date' => $qb->createNamedParameter($moduleDate, $moduleDate === null ? IQueryBuilder::PARAM_NULL : IQueryBuilder::PARAM_STR),
                    'lecturer_id' => $qb->createNamedParameter($lecturerId, IQueryBuilder::PARAM_INT),
                    'status' => $qb->createNamedParameter($status),
                    'comment' => $qb->createNamedParameter($comment, $comment === null ? IQueryBuilder::PARAM_NULL : IQueryBuilder::PARAM_STR),
                    'version' => $qb->createNamedParameter(1, IQueryBuilder::PARAM_INT),
                    'created_by' => $qb->createNamedParameter($actorUid),
                    'created_at' => $qb->createNamedParameter($now),
                    'updated_by' => $qb->createNamedParameter($actorUid),
                    'updated_at' => $qb->createNamedParameter($now),
                ])->executeStatement();
                $id = (int)$qb->getLastInsertId();
            }
            $this->db->commit();
            return $this->request($id);
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    private function one(string $table, int $id, callable $mapper, string $missingMessage): array {
        $qb = $this->db->getQueryBuilder();
        $result = $qb->select('*')->from($table)
            ->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)))
            ->executeQuery();
        try {
            $row = $result->fetchAssociative();
        } finally {
            $result->closeCursor();
        }
        if ($row === false) throw new DomainException($missingMessage);
        return $mapper($row);
    }

    private function mapLecturer(array $row): array {
        return [
            'id' => (int)$row['id'], 'kind' => (string)$row['kind'],
            'nextcloudUid' => $row['nextcloud_uid'] === null ? null : (string)$row['nextcloud_uid'],
            'displayName' => $row['display_name'] === null ? null : (string)$row['display_name'],
            'email' => $row['email'] === null ? null : (string)$row['email'],
            // Z56: Telefonnummer
            'phone' => ($row['phone'] ?? null) === null ? null : (string)$row['phone'],
            'active' => (bool)$row['active'], 'version' => (int)$row['version'],
        ];
    }

    private function mapRequest(array $row): array {
        return [
            'id' => (int)$row['id'],
            'moduleId' => ($row['module_id'] ?? null) === null ? null : (int)$row['module_id'],
            // Z59: konkretes Datum des angefragten Moduls
            'moduleDate' => ($row['module_date'] ?? null) === null ? null : $this->dateValue($row['module_date']),
            'runId' => ($row['run_id'] ?? null) === null ? null : (int)$row['run_id'],
            'lecturerId' => (int)$row['lecturer_id'], 'status' => (string)$row['status'],
            'comment' => ($row['comment'] ?? null) === null ? null : (string)$row['comment'],
            'version' => (int)$row['version'],
        ];
    }

    private function now(): string {
        return gmdate('Y-m-d H:i:s', $this->clock->getTime());
    }

    private function dateValue(mixed $value): string {
        if ($value === null) {
            return '';
        }
        return $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : substr((string)$value, 0, 10);
    }
}
