<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Service;

use DomainException;
use OCA\FlzBqPlanning\Contract\TeachingStore;
use OCA\FlzBqPlanning\Exception\ConflictException;

final class TeachingService {
    private const REQUEST_TRANSITIONS = [
        'requested' => ['confirmed', 'declined', 'cancelled'],
        'confirmed' => ['cancelled'],
    ];

    public function createLecturer(
        TeachingStore $store,
        string $kind,
        string $nextcloudUid,
        string $displayName,
        string $email,
        string $actorUid,
        string $phone = '',
    ): int {
        $kind = trim($kind);
        $nextcloudUid = trim($nextcloudUid);
        $displayName = trim($displayName);
        $email = trim($email);
        $phone = trim($phone);
        $actorUid = $this->actor($actorUid);
        if (!in_array($kind, ['internal', 'external'], true)) {
            throw new DomainException('Dozentinnen müssen intern oder extern sein.');
        }
        if ($kind === 'internal') {
            if (!preg_match('/^[A-Za-z0-9_.@-]{1,64}$/', $nextcloudUid) || $displayName !== '' || $email !== '' || $phone !== '') {
                throw new DomainException('Interne PFKs werden ausschließlich über ihre Nextcloud-UID referenziert.');
            }
        } else {
            if ($nextcloudUid !== '' || $displayName === '' || strlen($displayName) > 128
                || strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                throw new DomainException('Externe Dozentinnen benötigen Name und gültige E-Mail-Adresse.');
            }
            $this->assertValidPhone($phone);
        }
        return $store->createLecturer([
            'kind' => $kind,
            'nextcloudUid' => $kind === 'internal' ? $nextcloudUid : null,
            'displayName' => $kind === 'external' ? $displayName : null,
            'email' => $kind === 'external' ? $email : null,
            // Z56: Telefonnummer (nur extern)
            'phone' => $kind === 'external' && $phone !== '' ? $phone : null,
            'createdBy' => $actorUid,
        ]);
    }

    /**
     * Z56: Dozentin bearbeiten (Name/E-Mail/Telefon) — externe Dozentinnen inkl. Telefon,
     * interne PFKs ohne Telefon. Versionsprüfung gegen zwischenzeitliche Änderungen.
     * @return array<string,mixed>
     */
    public function updateLecturer(
        TeachingStore $store,
        int $lecturerId,
        string $displayName,
        string $email,
        string $phone,
        int $expectedVersion,
        string $actorUid,
    ): array {
        $lecturer = $store->lecturer($lecturerId);
        $displayName = trim($displayName);
        $email = trim($email);
        $phone = trim($phone);
        if (($lecturer['kind'] ?? '') === 'internal') {
            if ($phone !== '') {
                throw new DomainException('Interne PFKs dürfen keine Telefonnummer erhalten.');
            }
            $displayName = '';
            $email = '';
        } else {
            if ($displayName === '' || strlen($displayName) > 128
                || strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                throw new DomainException('Externe Dozentinnen benötigen Name und gültige E-Mail-Adresse.');
            }
            $this->assertValidPhone($phone);
        }
        return $store->updateLecturer($lecturerId, [
            'displayName' => $displayName !== '' ? $displayName : null,
            'email' => $email !== '' ? $email : null,
            'phone' => $phone !== '' ? $phone : null,
        ], $expectedVersion, $this->actor($actorUid));
    }

    /** Z56: großzügige Telefon-Validierung (optional, max 64 Zeichen). */
    private function assertValidPhone(string $phone): void {
        if ($phone === '') {
            return;
        }
        if (strlen($phone) > 64 || preg_match('/^[+0-9][0-9 ()\-\/.]{2,63}$/u', $phone) !== 1) {
            throw new DomainException('Die Telefonnummer ist ungültig (erlaubt: Ziffern, +, Leerzeichen, - / ( ) . , max. 64 Zeichen).');
        }
    }

    /** @return array<string,mixed> */
    public function setLead(
        TeachingStore $store,
        int $runId,
        int $lecturerId,
        int $expectedRunVersion,
        string $actorUid,
    ): array {
        $run = $store->run($runId);
        $lecturer = $store->lecturer($lecturerId);
        if (($run['status'] ?? '') !== 'draft') {
            throw new DomainException('Die verantwortliche PFK kann nur im BQ-Entwurf geändert werden.');
        }
        if ((int)($run['version'] ?? 0) !== $expectedRunVersion) {
            throw new DomainException('Der BQ-Durchlauf wurde zwischenzeitlich geändert.');
        }
        if (($lecturer['kind'] ?? '') !== 'internal' || ($lecturer['active'] ?? false) !== true) {
            throw new DomainException('Als verantwortliche PFK ist nur eine aktive interne PFK zulässig.');
        }
        $run = $store->setLead($runId, $lecturerId, $expectedRunVersion, $this->actor($actorUid));
        // Z46: Haupt-PFK in alle Run-Module mit lead-Marker aufloesen
        $store->setLeadOnModules($runId, $lecturerId);
        return $run;
    }

    /** @return array<string,mixed> */
    public function updateLecturerStatus(
        TeachingStore $store,
        int $lecturerId,
        string $targetStatus,
        int $expectedVersion,
        string $actorUid,
    ): array {
        if (!in_array($targetStatus, ['active', 'inactive'], true)) {
            throw new DomainException('Der Dozentinnenstatus muss aktiv oder inaktiv sein.');
        }
        $lecturer = $store->lecturer($lecturerId);
        if ((int)($lecturer['version'] ?? 0) !== $expectedVersion) {
            throw new DomainException('Das Dozentinnenprofil wurde zwischenzeitlich geändert.');
        }
        $current = ($lecturer['active'] ?? false) === true;
        $target = $targetStatus === 'active';
        if ($current === $target) {
            throw new DomainException('Das Dozentinnenprofil besitzt diesen Status bereits.');
        }
        return $store->updateLecturerStatus(
            $lecturerId,
            $current,
            $target,
            $expectedVersion,
            $this->actor($actorUid),
        );
    }

    public function createRequest(
        TeachingStore $store,
        int $moduleId,
        int $lecturerId,
        int $expectedRunVersion,
        int $expectedModuleVersion,
        string $actorUid,
    ): int {
        $module = $store->module($moduleId);
        $run = $store->run((int)($module['runId'] ?? 0));
        $lecturer = $store->lecturer($lecturerId);
        if (($run['status'] ?? '') !== 'draft') {
            throw new DomainException('Externe Anfragen können nur im BQ-Entwurf erstellt werden.');
        }
        if ((int)($run['version'] ?? 0) !== $expectedRunVersion) {
            throw new DomainException('Der BQ-Durchlauf wurde zwischenzeitlich geändert.');
        }
        if ((int)($module['version'] ?? 0) !== $expectedModuleVersion) {
            throw new DomainException('Das Curriculum-Modul wurde zwischenzeitlich geändert.');
        }
        if (($lecturer['kind'] ?? '') !== 'external' || ($lecturer['active'] ?? false) !== true) {
            throw new DomainException('Anfragen benötigen eine aktive externe Dozentin aus dem Pool.');
        }
        if ($store->activeRequestForModule($moduleId) !== null) {
            throw new DomainException('Für dieses Modul besteht bereits eine aktive Dozentinnenanfrage.');
        }
        return $store->createRequest([
            'moduleId' => $moduleId,
            'lecturerId' => $lecturerId,
            'status' => 'requested',
        ], $expectedRunVersion, $expectedModuleVersion, $this->actor($actorUid));
    }

    /** @return array<string,mixed> */
    public function transitionRequest(
        TeachingStore $store,
        int $requestId,
        string $targetStatus,
        int $expectedVersion,
        string $actorUid,
    ): array {
        $request = $store->request($requestId);
        $current = (string)($request['status'] ?? '');
        if ((int)($request['version'] ?? 0) !== $expectedVersion) {
            throw new DomainException('Die Dozentinnenanfrage wurde zwischenzeitlich geändert.');
        }
        if (!in_array($targetStatus, self::REQUEST_TRANSITIONS[$current] ?? [], true)) {
            throw new DomainException('Dieser Statuswechsel der Dozentinnenanfrage ist nicht zulässig.');
        }
        return $store->transitionRequest(
            $requestId,
            $current,
            $targetStatus,
            $expectedVersion,
            $this->actor($actorUid),
            $targetStatus === 'confirmed' ? 'assign' : ($current === 'confirmed' ? 'clear' : 'none'),
        );
    }

    /**
     * Z54: Zuordnung Dozentin×Durchlauf (Run-Level) setzen — Status planned|requested|confirmed
     * plus optionaler Freitext-Kommentar. Upsert: eine Zeile pro Dozentin×Run.
     * @return array<string,mixed>
     */
    public function setRunAssignment(
        TeachingStore $store,
        int $runId,
        int $lecturerId,
        string $status,
        ?string $comment,
        string $actorUid,
    ): array {
        $status = trim($status);
        if (!in_array($status, ['planned', 'requested', 'confirmed'], true)) {
            throw new DomainException('Unbekannter Zuordnungsstatus (geplant/angefragt/eingebucht).');
        }
        $run = $store->run($runId);
        $lecturer = $store->lecturer($lecturerId);
        // Z67: Run-Level-Zuordnungen („gesamter Durchlauf“) nur für interne PFKs —
        // externe Dozentinnen werden ausschließlich pro Modul (mit konkretem Termin) zugeordnet (Z59).
        if (($lecturer['kind'] ?? '') === 'external') {
            throw new DomainException('Run-Level-Zuordnungen (gesamter Durchlauf) sind nur für interne PFKs möglich. Externe Dozentinnen werden pro Modul zugeordnet.');
        }
        $isExternalActive = ($lecturer['kind'] ?? '') === 'external' && ($lecturer['active'] ?? false) === true;
        if ($status !== 'planned' && !$isExternalActive) {
            throw new DomainException('Anfragen benötigen eine aktive externe Dozentin aus dem Pool.');
        }
        if ($status !== 'planned' && ($run['status'] ?? '') !== 'draft') {
            throw new DomainException('Anfragen können nur im BQ-Entwurf erfasst werden.');
        }
        $comment = $comment === null ? null : trim($comment);
        if ($comment === '') {
            $comment = null;
        }
        return $store->setRunAssignment($runId, $lecturerId, $status, $comment, $this->actor($actorUid));
    }

    /**
     * Z59: Zuordnung Dozentin×Modul mit konkretem Termin (Modul-Level) setzen —
     * Status planned|requested|confirmed plus optionaler Freitext-Kommentar.
     * Upsert: eine Zeile pro Dozentin×Modul; runId und moduleDate kommen aus dem Modul.
     * @return array<string,mixed>
     */
    public function setModuleAssignment(
        TeachingStore $store,
        int $moduleId,
        int $lecturerId,
        string $status,
        ?string $comment,
        string $actorUid,
    ): array {
        $status = trim($status);
        if (!in_array($status, ['planned', 'requested', 'confirmed'], true)) {
            throw new DomainException('Unbekannter Zuordnungsstatus (geplant/angefragt/eingebucht).');
        }
        $module = $store->module($moduleId);
        $run = $store->run((int)$module['runId']);
        $lecturer = $store->lecturer($lecturerId);
        $isExternalActive = ($lecturer['kind'] ?? '') === 'external' && ($lecturer['active'] ?? false) === true;
        if ($status !== 'planned' && !$isExternalActive) {
            throw new DomainException('Anfragen benötigen eine aktive externe Dozentin aus dem Pool.');
        }
        if ($status !== 'planned' && ($run['status'] ?? '') !== 'draft') {
            throw new DomainException('Anfragen können nur im BQ-Entwurf erfasst werden.');
        }
        // Z62: pro Run-Modul maximal 1 Dozentin — bestehende andere Zuordnung ablehnen (409)
        $assignedId = isset($module['lecturerId']) ? (int)$module['lecturerId'] : 0;
        if (($module['lecturerMode'] ?? '') === 'lead') {
            // lead-Modul: nur die lead-PFK des Runs darf zugeordnet werden
            $leadId = isset($run['leadLecturerId']) ? (int)$run['leadLecturerId'] : 0;
            if ($leadId > 0 && $leadId !== $lecturerId) {
                throw new ConflictException('Dieses Modul ist als „Verantwortliche PFK“ markiert und der Run-PFK zugeordnet.');
            }
        } elseif ($assignedId > 0 && $assignedId !== $lecturerId) {
            throw new ConflictException('Dieses Modul ist bereits einer anderen Dozentin zugeordnet.');
        }
        foreach ($store->requests() as $existing) {
            if (($existing['moduleId'] ?? null) === $moduleId && (int)($existing['lecturerId'] ?? 0) !== $lecturerId) {
                throw new ConflictException('Dieses Modul ist bereits einer anderen Dozentin zugeordnet.');
            }
        }
        $comment = $comment === null ? null : trim($comment);
        if ($comment === '') {
            $comment = null;
        }
        return $store->setModuleAssignment($moduleId, $lecturerId, $status, $comment, $this->actor($actorUid));
    }

    /**
     * Z63: Eine Anfrage über mehrere Module — persistiert pro Modul eine Zuordnung
     * (Unique-Regel Z62 pro Modul wird in setModuleAssignment enforced).
     * @param list<int> $moduleIds
     * @return list<array<string,mixed>>
     */
    public function setModuleAssignments(
        TeachingStore $store,
        array $moduleIds,
        int $lecturerId,
        string $status,
        ?string $comment,
        string $actorUid,
    ): array {
        $moduleIds = array_values(array_unique(array_map('intval', $moduleIds)));
        if ($moduleIds === []) {
            throw new DomainException('Es wurden keine Module für die Anfrage ausgewählt.');
        }
        $rows = [];
        foreach ($moduleIds as $moduleId) {
            $rows[] = $this->setModuleAssignment($store, $moduleId, $lecturerId, $status, $comment, $actorUid);
        }
        return $rows;
    }

    private function actor(string $actorUid): string {
        $actorUid = trim($actorUid);
        if ($actorUid === '') {
            throw new DomainException('Für diese Änderung ist eine handelnde Person erforderlich.');
        }
        return $actorUid;
    }
}
