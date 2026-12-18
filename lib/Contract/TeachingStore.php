<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Contract;

interface TeachingStore {
    /** @param array<string,mixed> $lecturer */
    public function createLecturer(array $lecturer): int;

    /** @return list<array<string,mixed>> */
    public function lecturers(?string $kind = null): array;

    /** @return array<string,mixed> */
    public function lecturer(int $lecturerId): array;

    /** @return array<string,mixed> */
    public function updateLecturerStatus(
        int $lecturerId,
        bool $fromActive,
        bool $toActive,
        int $expectedVersion,
        string $actorUid,
    ): array;

    /**
     * Z56: Dozentin bearbeiten (displayName/email/phone) mit Versionsprüfung.
     * @param array<string,mixed> $fields
     * @return array<string,mixed>
     */
    public function updateLecturer(int $lecturerId, array $fields, int $expectedVersion, string $actorUid): array;

    /** @return array<string,mixed> */
    public function run(int $runId): array;

    /** @return array<string,mixed> */
    public function module(int $moduleId): array;

    /** @return array<string,mixed> */
    public function setLead(int $runId, int $lecturerId, int $expectedVersion, string $actorUid): array;

    /** Z46: Haupt-PFK in alle Run-Module mit lecturer_mode='lead' aufloesen. @return int Anzahl aktualisierter Module */
    public function setLeadOnModules(int $runId, int $lecturerId): int;

    public function activeRequestForModule(int $moduleId): ?array;

    /** @param array<string,mixed> $request */
    public function createRequest(array $request, int $expectedRunVersion, int $expectedModuleVersion, string $actorUid): int;

    /** @return array<string,mixed> */
    public function request(int $requestId): array;

    /** @return list<array<string,mixed>> */
    public function requests(): array;

    /** @return array<string,mixed> */
    public function transitionRequest(int $requestId, string $from, string $to, int $expectedVersion, string $actorUid, string $assignmentAction): array;

    /**
     * Z54: Zuordnung Dozentin×Durchlauf (Run-Level) upsert — moduleId NULL, runId gesetzt.
     * Status: planned|requested|confirmed; comment optional (null = löschen).
     * @return array<string,mixed>
     */
    public function setRunAssignment(int $runId, int $lecturerId, string $status, ?string $comment, string $actorUid): array;

    /**
     * Z59: Zuordnung Dozentin×Modul mit konkretem Termin (Modul-Level) upsert —
     * moduleId gesetzt, runId/moduleDate werden aus dem Modul abgeleitet.
     * Status: planned|requested|confirmed; comment optional (null = löschen).
     * @return array<string,mixed>
     */
    public function setModuleAssignment(int $moduleId, int $lecturerId, string $status, ?string $comment, string $actorUid): array;
}
