<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Contract;

interface RunStore {
    /**
     * @param array<string,mixed> $run
     * Z48: mit 'templateSkipAutoAssign' => true unterdrueckt der Store die Legacy-
     * Autozuweisung der zentralen Vorlage; der Snapshot wird danach vom Service
     * via assignTemplate() gezogen (template) bzw. "leer" gelassen (templateEmpty).
     */
    public function createRun(array $run): int;

    /** @param array<string,mixed> $run
     * @return array<string,mixed>
     */
    public function updateRun(int $runId, array $run, int $expectedVersion, string $actorUid): array;

    /** @return list<array<string,mixed>> */
    public function runs(): array;

    /** @return array<string,mixed> */
    public function run(int $runId): array;

    /** @param array<string,mixed> $module */
    public function addModule(int $runId, array $module, int $expectedVersion, string $actorUid): int;

    /** @param array<string,mixed> $module
     * @return array<string,mixed>
     */
    public function updateModule(
        int $runId,
        int $moduleId,
        array $module,
        int $expectedRunVersion,
        int $expectedModuleVersion,
        string $actorUid,
    ): array;

    /** @return list<array<string,mixed>> */
    public function modules(int $runId): array;

    /** @param list<int> $orderedModuleIds
     * @return list<array<string,mixed>>
     */
    public function reorderModules(int $runId, array $orderedModuleIds, int $expectedVersion, string $actorUid): array;

    /**
     * Z36.2: Platzierung eines Run-Moduls (day_index + starts_at/ends_at + abgeleitetes
     * module_date) auf Run-Ebene. dayIndex null = zurueck in den Pool (ungeplant).
     * @return array<string,mixed>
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
    ): array;

    /** @return array<string,mixed> */
    public function changeStatus(int $runId, string $from, string $to, int $expectedVersion, string $actorUid): array;

    /**
     * Z43: Curriculum-Vorlage einem Run zuweisen — Snapshot der Vorlagen-Module
     * auf Run-Ebene (template_id + template_version + template_assigned=1, alte
     * Run-Module werden ersetzt). $templateId null mit leeren $modules =
     * „Leere Vorlage“ (Snapshot mit 0 Modulen).
     *
     * @param list<array<string,mixed>> $modules Snapshot-Zeilen (moduleKey,title,minutes,color,dayIndex,startsAt,endsAt,libraryModuleId)
     * @return array<string,mixed> aktualisierter Run
     */
    public function assignTemplate(
        int $runId,
        ?int $templateId,
        int $templateVersion,
        array $modules,
        int $expectedVersion,
        string $actorUid,
    ): array;

    /**
     * Z43: Run-Modul (Snapshot-Zeile) endgueltig aus dem Run entfernen.
     * @return array<string,mixed> aktualisierter Run
     */
    public function deleteModule(int $runId, int $moduleId, int $expectedRunVersion, string $actorUid): array;

    /**
     * Z50: Run löschen. $archive = true setzt nur das deleted_at-Flag (historische
     * Runs: Datensatz, Module und Anmeldungen bleiben erhalten); $archive = false
     * löscht den Run samt Modul-Platzierungen endgültig. Idempotent bei Archiv.
     *
     * @return array{mode:'archived'|'deleted',changed:bool}
     */
    public function deleteRun(int $runId, bool $archive, string $actorUid): array;

    /**
     * Z50: Run inkl. archivierter Datensätze laden (null = existiert nicht).
     * @return array<string,mixed>|null
     */
    public function runIncludingArchived(int $runId): ?array;
}
