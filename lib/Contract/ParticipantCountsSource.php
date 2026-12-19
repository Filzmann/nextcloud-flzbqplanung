<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Contract;

/**
 * Port für den Capability-Vertrag ibf-participant-counts-v1 (Provider: App
 * flzibf). Liefert ausschließlich Aggregate (Fortbildungstitel => Anzahl
 * aktiver Anmeldungen), nie personenbezogene Anmeldungsdaten. Fehlender oder
 * inkompatibler Provider => leere Aggregate (gültiger Standalone-Zustand).
 */
interface ParticipantCountsSource {
    /** @return array<string,int> */
    public function countsByTitle(): array;

    public function countForTitle(string $fortbildungTitle): int;
}
