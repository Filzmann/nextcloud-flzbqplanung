<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Service;

use OCA\FlzBqPlanning\AppInfo\Application;
use OCA\FlzBqPlanning\Repository\RunRepository;
use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\Service\DemoAccountProvisioningService;
use OCP\IAppConfig;

/**
 * Zweck: Installiert die synthetischen Demo-BQ-Durchläufe des Demokontos
 * flz-demo-bq-planung (Gruppe Buero) und räumt sie vollständig wieder auf.
 * Vertrag: Bestehende fremde Konten und schreibgeschützte Gruppen werden vom
 * Provisioning-Preflight vor jeder Änderung abgewiesen.
 * Demo-Content-Vertrag V1 (DC-01): install()/cleanup() wirken ausschließlich auf
 * app-eigene Daten (BQ-Durchläufe des Demokontos) und die über die gemeinsame
 * Suite-Demokonto-Registry registrierten Demokonten; setActive() setzt nur den
 * app-eigenen AppConfig-Status.
 * ZM-07: Demo-Durchläufe bleiben dauerhaft im Status 'draft' und werden niemals
 * veröffentlicht; die read-only Event-Inbox von flzrecruitment wird niemals
 * beschrieben (niemals hired).
 */
final class BqDemoPackService implements DemoContentPackInterface {
    public const PACK_ID = 'flzbqplanung-demo';
    // Reale Rollengruppe statt Demo-Gruppe, damit sie produktiv weiterverwendet wird.
    public const DEMO_GROUP = 'Buero';
    public const DEMO_UID = 'flz-demo-bq-planung';
    private const ACTIVE_KEY = 'demo_content_active';

    public function __construct(
        private DemoAccountProvisioningService $accounts,
        private RunRepository $runs,
        private IAppConfig $config,
    ) {}

    public function packId(): string {
        return self::PACK_ID;
    }

    /**
     * @return array{accounts:array<string,mixed>,runs:list<int>,modules:int}
     */
    public function install(): array {
        $accounts = $this->accounts->provision(self::PACK_ID, [
            [
                'uid' => self::DEMO_UID,
                'displayName' => 'Demo BQ-Planung',
                'groups' => [self::DEMO_GROUP],
            ],
        ]);

        $existingLabels = array_column($this->runs->runsByCreator(self::DEMO_UID), 'label');
        $runIds = [];
        $moduleCount = 0;
        foreach (self::demoRuns() as $demo) {
            if (in_array($demo['label'], $existingLabels, true)) {
                continue; // idempotent: vorhandenen Demo-Durchlauf nicht duplizieren
            }
            $runId = $this->runs->createRun([
                'label' => $demo['label'],
                'startsOn' => $demo['startsOn'],
                'endsOn' => $demo['endsOn'],
                'capacity' => $demo['capacity'],
                // Kein Snapshot der zentralen Vorlage: Demo-Daten bleiben app-eigen und isoliert.
                'templateSkipAutoAssign' => true,
                'createdBy' => self::DEMO_UID,
            ]);
            $runIds[] = $runId;
            $version = 1;
            foreach ($demo['modules'] as $module) {
                $this->runs->addModule($runId, $module, $version, self::DEMO_UID);
                $version++;
                $moduleCount++;
            }
        }

        $this->setActive(true);
        return ['accounts' => $accounts, 'runs' => $runIds, 'modules' => $moduleCount];
    }

    /**
     * Entfernt die app-eigenen Demo-Durchläufe des Demokontos endgültig und ruft
     * das Cleanup der registrierten Demokonten/Demo-Gruppen des Packs auf.
     * Idempotent; Fremddaten werden weder hier noch im Provisioning-Service angefasst.
     *
     * @return array{deletedRuns:int,deletedUsers:int,deletedGroups:int,keptGroups:list<string>}
     */
    public function cleanup(): array {
        $deletedRuns = 0;
        foreach ($this->runs->runsByCreator(self::DEMO_UID) as $run) {
            // totale Löschung (kein Archiv): Demo-Daten verlassen die App vollständig
            $this->runs->deleteRun((int)$run['id'], false, self::DEMO_UID);
            $deletedRuns++;
        }
        $accounts = $this->accounts->cleanup(self::PACK_ID);
        $this->setActive(false);
        return ['deletedRuns' => $deletedRuns] + $accounts;
    }

    public function isActive(): bool {
        return $this->config->getValueBool(Application::APP_ID, self::ACTIVE_KEY, false);
    }

    public function setActive(bool $active): void {
        $this->config->setValueBool(Application::APP_ID, self::ACTIVE_KEY, $active);
    }

    /**
     * Ausschließlich synthetische Demo-Daten des Demokontos. Alle Durchläufe
     * bleiben im Status 'draft' (createRun setzt 'draft'), damit sie niemals als
     * verfügbare BQ an Recruitment gemeldet werden (ZM-07).
     *
     * @return list<array{label:string,startsOn:string,endsOn:string,capacity:int,modules:list<array<string,mixed>>}>
     */
    private static function demoRuns(): array {
        return [
            [
                'label' => 'Demo-BQ 1/2027 (Beispiel)',
                'startsOn' => '2027-01-08',
                'endsOn' => '2027-01-18',
                'capacity' => 10,
                'modules' => [
                    [
                        'moduleKey' => 'demo-grundlagen',
                        'title' => 'Demo: Grundlagen der Basisqualifizierung',
                        'minutes' => 210,
                        'date' => '2027-01-08',
                        'startsAt' => '09:00',
                        'endsAt' => '12:30',
                        'additionalCapacity' => 0,
                    ],
                    [
                        'moduleKey' => 'demo-recht',
                        'title' => 'Demo: Arbeitsrechtliche Grundlagen',
                        'minutes' => 90,
                        'date' => '2027-01-11',
                        'startsAt' => '09:00',
                        'endsAt' => '10:30',
                        'additionalCapacity' => 0,
                    ],
                    [
                        'moduleKey' => 'demo-praxis',
                        'title' => 'Demo: Praxisreflexion nach einem Monat',
                        'minutes' => 60,
                        'date' => '2027-02-08',
                        'startsAt' => '09:00',
                        'endsAt' => '10:00',
                        'additionalCapacity' => 2,
                    ],
                ],
            ],
            [
                'label' => 'Demo-BQ 2/2027 (Beispiel)',
                'startsOn' => '2027-02-05',
                'endsOn' => '2027-02-15',
                'capacity' => 8,
                'modules' => [
                    [
                        'moduleKey' => 'demo-kommunikation',
                        'title' => 'Demo: Kommunikation im Pflegeteam',
                        'minutes' => 120,
                        'date' => '2027-02-05',
                        'startsAt' => '09:00',
                        'endsAt' => '11:00',
                        'additionalCapacity' => 0,
                    ],
                    [
                        'moduleKey' => 'demo-hygiene',
                        'title' => 'Demo: Hygiene und Infektionsschutz',
                        'minutes' => 90,
                        'date' => '2027-02-08',
                        'startsAt' => '09:00',
                        'endsAt' => '10:30',
                        'additionalCapacity' => 0,
                    ],
                ],
            ],
        ];
    }
}
