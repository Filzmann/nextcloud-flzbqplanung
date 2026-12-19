<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Service;

use OC\CapabilitiesManager;
use OCA\FlzBqPlanning\Contract\ParticipantCountsSource;
use Throwable;

/**
 * Consumer des Capability-Vertrags ibf-participant-counts-v1 (Provider: App
 * flzibf, OCP\Capabilities\ICapability). flzibf veröffentlicht ausschließlich
 * Aggregate: ['flzibf' => ['ibf_participant_counts' => ['contract' =>
 * 'ibf-participant-counts-v1', 'counts' => [<fortbildungTitle> => <int>]]]] —
 * keine personenbezogenen Anmeldungsdaten.
 *
 * Fail-closed: fehlende App, fehlende/malformierte Capability oder ein
 * fehlschlagender CapabilitiesManager-Lesezugriff liefern leere Aggregate
 * (participants 0); das ist ein gültiger Standalone-Zustand. Es gibt keinen
 * SQL-, Reflection-, Datei- oder AppConfig-Fallback auf fremde IBF-Daten.
 *
 * Gelesen wird über den DI-registrierten nativen CapabilitiesManager
 * (NC 35 bietet keine öffentliche OCP-Reader-Schnittstelle; dasselbe Muster
 * nutzt der Vendor-SuiteMenuReader).
 */
final class ParticipantCountsReader implements ParticipantCountsSource {
    public const PROVIDER_APP_ID = 'flzibf';
    public const CONTRACT = 'ibf-participant-counts-v1';

    public function __construct(private ?CapabilitiesManager $capabilitiesManager = null) {}

    /**
     * @return array<string,int> Fortbildungstitel => Anzahl aktiver Anmeldungen
     */
    public function countsByTitle(): array {
        try {
            $capabilities = $this->capabilitiesManager?->getCapabilities() ?? [];
        } catch (Throwable) {
            return [];
        }
        $payload = $capabilities[self::PROVIDER_APP_ID]['ibf_participant_counts'] ?? null;
        if (!is_array($payload) || ($payload['contract'] ?? null) !== self::CONTRACT) {
            return [];
        }
        $counts = $payload['counts'] ?? null;
        if (!is_array($counts)) {
            return [];
        }
        $result = [];
        foreach ($counts as $title => $count) {
            if (is_string($title) && $title !== '' && is_int($count) && $count >= 0) {
                $result[$title] = $count;
            }
        }
        return $result;
    }

    /** Teilnehmerzahl (aktive Anmeldungen) zu einem Fortbildungstitel; 0 bei fehlendem Provider. */
    public function countForTitle(string $fortbildungTitle): int {
        return $this->countsByTitle()[$fortbildungTitle] ?? 0;
    }
}
