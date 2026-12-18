<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Repository;

use DateTimeInterface;
use DomainException;
use OCA\FlzBqPlanning\Contract\RunStore;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;
use Throwable;

final class RunRepository implements RunStore {
    public function __construct(
        private IDBConnection $db,
        private ITimeFactory $clock,
        private CurriculumTemplateRepository $templates,
    ) {
    }

    public function createRun(array $run): int {
        $this->db->beginTransaction();
        try {
            $template = $this->templates->current();
            if ($template === null || ($template['modules'] ?? []) === []) {
                throw new DomainException('Vor dem ersten BQ-Durchlauf muss die zentrale Curriculum-Vorlage angelegt werden.');
            }
            $now = $this->now();
            $qb = $this->db->getQueryBuilder();
            $qb->insert('flz_bq_runs')
                ->values([
                    'label' => $qb->createNamedParameter($run['label']),
                    'starts_on' => $qb->createNamedParameter($run['startsOn']),
                    'ends_on' => $qb->createNamedParameter($run['endsOn']),
                    'capacity' => $qb->createNamedParameter($run['capacity'], IQueryBuilder::PARAM_INT),
                    'status' => $qb->createNamedParameter('draft'),
                    'version' => $qb->createNamedParameter(1, IQueryBuilder::PARAM_INT),
                    'template_id' => $qb->createNamedParameter((int)$template['id'], IQueryBuilder::PARAM_INT),
                    'template_version' => $qb->createNamedParameter((int)$template['version'], IQueryBuilder::PARAM_INT),
                    'created_by' => $qb->createNamedParameter($run['createdBy']),
                    'created_at' => $qb->createNamedParameter($now),
                    'updated_by' => $qb->createNamedParameter($run['createdBy']),
                    'updated_at' => $qb->createNamedParameter($now),
                ])
                ->executeStatement();
            $runId = (int)$qb->getLastInsertId();

            foreach ($template['modules'] as $position => $module) {
                $moduleInsert = $this->db->getQueryBuilder();
                $moduleInsert->insert('flz_bq_modules')->values([
                    'run_id' => $moduleInsert->createNamedParameter($runId, IQueryBuilder::PARAM_INT),
                    'module_key' => $moduleInsert->createNamedParameter($module['moduleKey']),
                    'title' => $moduleInsert->createNamedParameter($module['title']),
                    'minutes' => $moduleInsert->createNamedParameter($module['minutes'], IQueryBuilder::PARAM_INT),
                    'module_date' => $moduleInsert->createNamedParameter(null, IQueryBuilder::PARAM_NULL),
                    'starts_at' => $moduleInsert->createNamedParameter(null, IQueryBuilder::PARAM_NULL),
                    'ends_at' => $moduleInsert->createNamedParameter(null, IQueryBuilder::PARAM_NULL),
                    'additional_capacity' => $moduleInsert->createNamedParameter(0, IQueryBuilder::PARAM_INT),
                    'position' => $moduleInsert->createNamedParameter($position, IQueryBuilder::PARAM_INT),
                    'version' => $moduleInsert->createNamedParameter(1, IQueryBuilder::PARAM_INT),
                    'created_by' => $moduleInsert->createNamedParameter($run['createdBy']),
                    'created_at' => $moduleInsert->createNamedParameter($now),
                ])->executeStatement();
            }
            $this->db->commit();
            return $runId;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function updateRun(int $runId, array $run, int $expectedVersion, string $actorUid): array {
        $qb = $this->db->getQueryBuilder();
        $affected = $qb->update('flz_bq_runs')
            ->set('label', $qb->createNamedParameter($run['label']))
            ->set('starts_on', $qb->createNamedParameter($run['startsOn']))
            ->set('ends_on', $qb->createNamedParameter($run['endsOn']))
            ->set('capacity', $qb->createNamedParameter($run['capacity'], IQueryBuilder::PARAM_INT))
            ->set('version', $qb->createFunction('version + 1'))
            ->set('updated_by', $qb->createNamedParameter($actorUid))
            ->set('updated_at', $qb->createNamedParameter($this->now()))
            ->where($qb->expr()->eq('id', $qb->createNamedParameter($runId, IQueryBuilder::PARAM_INT)))
            ->andWhere($qb->expr()->eq('status', $qb->createNamedParameter('draft')))
            ->andWhere($qb->expr()->eq('version', $qb->createNamedParameter($expectedVersion, IQueryBuilder::PARAM_INT)))
            ->executeStatement();
        if ($affected !== 1) {
            throw new DomainException('Der BQ-Durchlauf wurde zwischenzeitlich geändert.');
        }
        return $this->run($runId);
    }

    public function runs(): array {
        $qb = $this->db->getQueryBuilder();
        $result = $qb->select('*')
            ->from('flz_bq_runs')
            ->orderBy('starts_on', 'ASC')
            ->addOrderBy('id', 'ASC')
            ->executeQuery();
        try {
            return array_map([$this, 'mapRun'], $result->fetchAllAssociative());
        } finally {
            $result->closeCursor();
        }
    }

    public function run(int $runId): array {
        $qb = $this->db->getQueryBuilder();
        $result = $qb->select('*')
            ->from('flz_bq_runs')
            ->where($qb->expr()->eq('id', $qb->createNamedParameter($runId, IQueryBuilder::PARAM_INT)))
            ->executeQuery();
        try {
            $row = $result->fetchAssociative();
        } finally {
            $result->closeCursor();
        }
        if ($row === false) {
            throw new DomainException('Der BQ-Durchlauf wurde nicht gefunden.');
        }
        return $this->mapRun($row);
    }

    public function addModule(int $runId, array $module, int $expectedVersion, string $actorUid): int {
        $this->db->beginTransaction();
        try {
            $version = $this->db->getQueryBuilder();
            $affected = $version->update('flz_bq_runs')
                ->set('version', $version->createFunction('version + 1'))
                ->set('updated_by', $version->createNamedParameter($actorUid))
                ->set('updated_at', $version->createNamedParameter($this->now()))
                ->where($version->expr()->eq('id', $version->createNamedParameter($runId, IQueryBuilder::PARAM_INT)))
                ->andWhere($version->expr()->eq('status', $version->createNamedParameter('draft')))
                ->andWhere($version->expr()->eq('version', $version->createNamedParameter($expectedVersion, IQueryBuilder::PARAM_INT)))
                ->executeStatement();
            if ($affected !== 1) {
                throw new DomainException('Der BQ-Durchlauf wurde zwischenzeitlich geändert.');
            }

            $position = count($this->modules($runId));
            $qb = $this->db->getQueryBuilder();
            $qb->insert('flz_bq_modules')
                ->values([
                    'run_id' => $qb->createNamedParameter($runId, IQueryBuilder::PARAM_INT),
                    'module_key' => $qb->createNamedParameter($module['moduleKey']),
                    'title' => $qb->createNamedParameter($module['title']),
                    'minutes' => $qb->createNamedParameter($module['minutes'], IQueryBuilder::PARAM_INT),
                    'module_date' => $qb->createNamedParameter($module['date']),
                    'starts_at' => $qb->createNamedParameter($module['startsAt']),
                    'ends_at' => $qb->createNamedParameter($module['endsAt']),
                    'additional_capacity' => $qb->createNamedParameter($module['additionalCapacity'], IQueryBuilder::PARAM_INT),
                    'position' => $qb->createNamedParameter($position, IQueryBuilder::PARAM_INT),
                    'version' => $qb->createNamedParameter(1, IQueryBuilder::PARAM_INT),
                    'created_by' => $qb->createNamedParameter($actorUid),
                    'created_at' => $qb->createNamedParameter($this->now()),
                ])
                ->executeStatement();
            $id = (int)$qb->getLastInsertId();
            $this->db->commit();
            return $id;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function modules(int $runId): array {
        $qb = $this->db->getQueryBuilder();
        $result = $qb->select('*')
            ->from('flz_bq_modules')
            ->where($qb->expr()->eq('run_id', $qb->createNamedParameter($runId, IQueryBuilder::PARAM_INT)))
            ->orderBy('position', 'ASC')
            ->addOrderBy('id', 'ASC')
            ->executeQuery();
        try {
            return array_map([$this, 'mapModule'], $result->fetchAllAssociative());
        } finally {
            $result->closeCursor();
        }
    }

    public function updateModule(
        int $runId,
        int $moduleId,
        array $module,
        int $expectedRunVersion,
        int $expectedModuleVersion,
        string $actorUid,
    ): array {
        $this->db->beginTransaction();
        try {
            $run = $this->db->getQueryBuilder();
            $runAffected = $run->update('flz_bq_runs')
                ->set('version', $run->createFunction('version + 1'))
                ->set('updated_by', $run->createNamedParameter($actorUid))
                ->set('updated_at', $run->createNamedParameter($this->now()))
                ->where($run->expr()->eq('id', $run->createNamedParameter($runId, IQueryBuilder::PARAM_INT)))
                ->andWhere($run->expr()->eq('status', $run->createNamedParameter('draft')))
                ->andWhere($run->expr()->eq('version', $run->createNamedParameter($expectedRunVersion, IQueryBuilder::PARAM_INT)))
                ->executeStatement();
            if ($runAffected !== 1) {
                throw new DomainException('Der BQ-Durchlauf wurde zwischenzeitlich geändert.');
            }

            $qb = $this->db->getQueryBuilder();
            $moduleAffected = $qb->update('flz_bq_modules')
                ->set('title', $qb->createNamedParameter($module['title']))
                ->set('minutes', $qb->createNamedParameter($module['minutes'], IQueryBuilder::PARAM_INT))
                ->set('module_date', $qb->createNamedParameter($module['date']))
                ->set('starts_at', $qb->createNamedParameter($module['startsAt']))
                ->set('ends_at', $qb->createNamedParameter($module['endsAt']))
                ->set('additional_capacity', $qb->createNamedParameter($module['additionalCapacity'], IQueryBuilder::PARAM_INT))
                ->set('version', $qb->createFunction('version + 1'))
                ->where($qb->expr()->eq('id', $qb->createNamedParameter($moduleId, IQueryBuilder::PARAM_INT)))
                ->andWhere($qb->expr()->eq('run_id', $qb->createNamedParameter($runId, IQueryBuilder::PARAM_INT)))
                ->andWhere($qb->expr()->eq('version', $qb->createNamedParameter($expectedModuleVersion, IQueryBuilder::PARAM_INT)))
                ->executeStatement();
            if ($moduleAffected !== 1) {
                throw new DomainException('Das Curriculum-Modul wurde zwischenzeitlich geändert.');
            }
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }

        foreach ($this->modules($runId) as $updated) {
            if ((int)$updated['id'] === $moduleId) {
                return $updated;
            }
        }
        throw new DomainException('Das aktualisierte Curriculum-Modul wurde nicht gefunden.');
    }

    /**
     * Z36.2: Platzierung eines Run-Moduls (day_index + abgeleitetes module_date +
     * starts_at/ends_at) auf Run-Ebene. dayIndex null = zurueck in den Pool.
     */
    public function placeModule(
        int $runId,
        int $moduleId,
        ?int $dayIndex,
        string $date,
        string $startsAt,
        string $endsAt,
        int $expectedRunVersion,
        int $expectedModuleVersion,
        string $actorUid,
    ): array {
        $this->db->beginTransaction();
        try {
            $run = $this->db->getQueryBuilder();
            $runAffected = $run->update('flz_bq_runs')
                ->set('version', $run->createFunction('version + 1'))
                ->set('updated_by', $run->createNamedParameter($actorUid))
                ->set('updated_at', $run->createNamedParameter($this->now()))
                ->where($run->expr()->eq('id', $run->createNamedParameter($runId, IQueryBuilder::PARAM_INT)))
                ->andWhere($run->expr()->eq('status', $run->createNamedParameter('draft')))
                ->andWhere($run->expr()->eq('version', $run->createNamedParameter($expectedRunVersion, IQueryBuilder::PARAM_INT)))
                ->executeStatement();
            if ($runAffected !== 1) {
                throw new DomainException('Der BQ-Durchlauf wurde zwischenzeitlich geändert.');
            }

            $qb = $this->db->getQueryBuilder();
            $dayParam = $dayIndex === null
                ? $qb->createNamedParameter(null, IQueryBuilder::PARAM_NULL)
                : $qb->createNamedParameter($dayIndex, IQueryBuilder::PARAM_INT);
            $moduleAffected = $qb->update('flz_bq_modules')
                ->set('day_index', $dayParam)
                ->set('module_date', $qb->createNamedParameter($date))
                ->set('starts_at', $qb->createNamedParameter($startsAt))
                ->set('ends_at', $qb->createNamedParameter($endsAt))
                ->set('version', $qb->createFunction('version + 1'))
                ->where($qb->expr()->eq('id', $qb->createNamedParameter($moduleId, IQueryBuilder::PARAM_INT)))
                ->andWhere($qb->expr()->eq('run_id', $qb->createNamedParameter($runId, IQueryBuilder::PARAM_INT)))
                ->andWhere($qb->expr()->eq('version', $qb->createNamedParameter($expectedModuleVersion, IQueryBuilder::PARAM_INT)))
                ->executeStatement();
            if ($moduleAffected !== 1) {
                throw new DomainException('Das Curriculum-Modul wurde zwischenzeitlich geändert.');
            }
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }

        foreach ($this->modules($runId) as $updated) {
            if ((int)$updated['id'] === $moduleId) {
                return $updated;
            }
        }
        throw new DomainException('Das aktualisierte Curriculum-Modul wurde nicht gefunden.');
    }

    public function reorderModules(int $runId, array $orderedModuleIds, int $expectedVersion, string $actorUid): array {
        $this->db->beginTransaction();
        try {
            $run = $this->db->getQueryBuilder();
            $runAffected = $run->update('flz_bq_runs')
                ->set('version', $run->createFunction('version + 1'))
                ->set('updated_by', $run->createNamedParameter($actorUid))
                ->set('updated_at', $run->createNamedParameter($this->now()))
                ->where($run->expr()->eq('id', $run->createNamedParameter($runId, IQueryBuilder::PARAM_INT)))
                ->andWhere($run->expr()->eq('status', $run->createNamedParameter('draft')))
                ->andWhere($run->expr()->eq('version', $run->createNamedParameter($expectedVersion, IQueryBuilder::PARAM_INT)))
                ->executeStatement();
            if ($runAffected !== 1) {
                throw new DomainException('Der BQ-Durchlauf wurde zwischenzeitlich geändert.');
            }

            foreach ($orderedModuleIds as $position => $moduleId) {
                $qb = $this->db->getQueryBuilder();
                $affected = $qb->update('flz_bq_modules')
                    ->set('position', $qb->createNamedParameter($position, IQueryBuilder::PARAM_INT))
                    ->set('version', $qb->createFunction('version + 1'))
                    ->where($qb->expr()->eq('id', $qb->createNamedParameter($moduleId, IQueryBuilder::PARAM_INT)))
                    ->andWhere($qb->expr()->eq('run_id', $qb->createNamedParameter($runId, IQueryBuilder::PARAM_INT)))
                    ->executeStatement();
                if ($affected !== 1) {
                    throw new DomainException('Die Modulreihenfolge konnte nicht vollständig gespeichert werden.');
                }
            }
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
        return $this->modules($runId);
    }

    public function changeStatus(int $runId, string $from, string $to, int $expectedVersion, string $actorUid): array {
        $qb = $this->db->getQueryBuilder();
        $affected = $qb->update('flz_bq_runs')
            ->set('status', $qb->createNamedParameter($to))
            ->set('version', $qb->createFunction('version + 1'))
            ->set('updated_by', $qb->createNamedParameter($actorUid))
            ->set('updated_at', $qb->createNamedParameter($this->now()))
            ->where($qb->expr()->eq('id', $qb->createNamedParameter($runId, IQueryBuilder::PARAM_INT)))
            ->andWhere($qb->expr()->eq('status', $qb->createNamedParameter($from)))
            ->andWhere($qb->expr()->eq('version', $qb->createNamedParameter($expectedVersion, IQueryBuilder::PARAM_INT)))
            ->executeStatement();
        if ($affected !== 1) {
            throw new DomainException('Der BQ-Durchlauf wurde zwischenzeitlich geändert.');
        }
        return $this->run($runId);
    }

    /** @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function mapRun(array $row): array {
        return [
            'id' => (int)$row['id'],
            'label' => (string)$row['label'],
            'startsOn' => $this->dateValue($row['starts_on']),
            'endsOn' => $this->dateValue($row['ends_on']),
            'capacity' => (int)$row['capacity'],
            'status' => (string)$row['status'],
            'version' => (int)$row['version'],
            'leadLecturerId' => ($row['lead_lecturer_id'] ?? null) === null ? null : (int)$row['lead_lecturer_id'],
            'templateId' => ($row['template_id'] ?? null) === null ? null : (int)$row['template_id'],
            'templateVersion' => ($row['template_version'] ?? null) === null ? null : (int)$row['template_version'],
        ];
    }

    /** @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function mapModule(array $row): array {
        $scheduled = $row['module_date'] !== null && $row['starts_at'] !== null && $row['ends_at'] !== null;
        return [
            'id' => (int)$row['id'],
            'runId' => (int)$row['run_id'],
            'moduleKey' => (string)$row['module_key'],
            'title' => (string)$row['title'],
            'minutes' => (int)$row['minutes'],
            'date' => $this->dateValue($row['module_date']),
            'startsAt' => $row['starts_at'] === null ? '' : (string)$row['starts_at'],
            'endsAt' => $row['ends_at'] === null ? '' : (string)$row['ends_at'],
            'scheduleStatus' => $scheduled ? 'scheduled' : 'unscheduled',
            'additionalCapacity' => (int)$row['additional_capacity'],
            'position' => (int)$row['position'],
            'version' => (int)$row['version'],
            'lecturerId' => $row['lecturer_id'] === null ? null : (int)$row['lecturer_id'],
            // Z36.2: Platzierung auf Run-Ebene (NULL = Pool/ungeplant)
            'dayIndex' => ($row['day_index'] ?? null) === null ? null : (int)$row['day_index'],
            'libraryModuleId' => ($row['library_module_id'] ?? null) === null ? null : (int)$row['library_module_id'],
        ];
    }

    private function dateValue(mixed $value): string {
        if ($value === null) {
            return '';
        }
        return $value instanceof DateTimeInterface ? $value->format('Y-m-d') : substr((string)$value, 0, 10);
    }

    private function now(): string {
        return gmdate('Y-m-d H:i:s', $this->clock->getTime());
    }
}
