<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Contract;

interface CurriculumTemplateStore {
    /** @return array<string,mixed>|null */
    public function current(): ?array;

    /**
     * Uebersicht aller Curriculum-Vorlagen (id, key, title, version, Modulanzahl),
     * aufsteigend nach id. Beantwortet in der UI die Frage nach allen Vorlagen.
     *
     * @return list<array<string,mixed>>
     */
    public function list(): array;

    /**
     * @param list<array{moduleKey:string,title:string,minutes:int}> $modules
     * @return array<string,mixed>
     */
    public function save(string $title, array $modules, int $expectedVersion, string $actorUid): array;

    /**
     * Einzelnes Modul der zentralen Vorlage anlegen (Vorlagen-Planer "Neu").
     * Erhöht die Vorlagenversion. Liefert die aktualisierte Vorlage.
     *
     * @return array<string,mixed>
     */
    public function addModule(string $moduleKey, string $title, int $minutes, string $color, ?int $dayIndex, string $actorUid, ?string $startsAt = null, ?string $endsAt = null): array;

    /**
     * Modul einem konkreten Kurstag zuordnen (dayIndex 1..workdayCount ab
     * startWeekday, null = ungeplant/Pool) und innerhalb des Tages
     * positionieren (beforeModuleId = davor einordnen, null = ans Ende).
     * startsAt/endsAt (HH:MM) setzen die Startzeit des Modul-Blocks in der
     * Tages-Spalte; null = Tagesbeginn laut Vorlage.
     * Erhöht die Vorlagenversion. Liefert die Vorlage.
     *
     * @return array<string,mixed>
     */
    public function moveModule(int $moduleId, ?int $dayIndex, ?int $beforeModuleId, string $actorUid, ?string $startsAt = null, ?string $endsAt = null): array;

    /**
     * Modultitel/-dauer/-farbe/-kurstag/-startzeit aktualisieren
     * (Modulschlüssel bleibt stabil; dayIndex 1..workdayCount oder null=Pool).
     * Erhöht die Vorlagenversion. Wirft ConflictException, wenn $expectedVersion
     * nicht null ist und nicht der aktuellen Version entspricht.
     *
     * @return array<string,mixed>
     */
    public function updateModule(int $moduleId, string $title, int $minutes, string $color, ?int $dayIndex, ?int $expectedVersion, string $actorUid, ?string $startsAt = null, ?string $endsAt = null): array;

    /**
     * Nur die Bezeichnung der zentralen Vorlage umbenennen (Module bleiben
     * unveraendert). Erhoeht die Vorlagenversion. Wirft ConflictException bei
     * Versionskonflikt.
     *
     * @return array<string,mixed>
     */
    public function saveTitle(string $title, int $expectedVersion, string $actorUid): array;

    /**
     * Zentrale Tages-Uhrzeiten der Vorlage speichern (ein Paar start/end gilt
     * fuer alle BQ-Tage Mo-Sa; Sonntag bleibt ohne Zeiten). Ablage in
     * flz_bq_templates.day_start / day_end (VARCHAR(5), HH:MM).
     * Erhöht die Vorlagenversion. Wirft ConflictException, wenn $expectedVersion
     * nicht null ist und nicht der aktuellen Version entspricht.
     *
     * @param array{start:string,end:string} $dayTimes
     * @return array<string,mixed>
     */
    public function saveDayTimes(array $dayTimes, ?int $expectedVersion, string $actorUid): array;
}
