<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Privacy;

use InvalidArgumentException;
use OCA\FlzDataProtection\PublicApi\V1\PersonalDataEntry;
use OCA\FlzDataProtection\PublicApi\V1\PersonalDataPage;
use OCA\FlzDataProtection\PublicApi\V1\PersonalDataProvider;
use OCA\FlzDataProtection\PublicApi\V1\PersonalDataRequest;
use OCA\FlzDataProtection\PublicApi\V1\ProviderDescriptor;

final class BqPersonalDataProvider implements PersonalDataProvider {
    public function __construct(private BqPrivacySource $source) {}

    public function descriptor(): ProviderDescriptor {
        return new ProviderDescriptor('flzbqplanung', 'Filzmann BQ-Planer', '1.0', ['nextcloud-user', 'ibf-anmeldung'], ['personal-data'], 500);
    }

    public function collect(PersonalDataRequest $request): PersonalDataPage {
        $subjectType = $request->subject()->subjectType();
        if (!in_array($subjectType, ['nextcloud-user', 'ibf-anmeldung'], true)) {
            return new PersonalDataPage('not_applicable');
        }
        if ($request->cursor() !== null) throw new InvalidArgumentException('Filzmann BQ-Planer unterstützt kein Cursor-Paging.');
        if ($subjectType === 'ibf-anmeldung') {
            return $this->collectRegistrations($request);
        }
        $rows = $this->source->forSubject($request->subject()->subjectId(), $request->pageLimit() + 1);
        $limited = count($rows) > $request->pageLimit();
        if ($limited) $rows = array_slice($rows, 0, $request->pageLimit());
        $items = array_map(fn(array $row): PersonalDataEntry => $this->item($row), $rows);
        if ($items === []) return new PersonalDataPage('not_applicable');
        return new PersonalDataPage($limited ? 'partial' : 'complete', $items, $limited ? ['Ausgabelimit erreicht; weitere interne BQ-Bezüge können vorhanden sein.'] : []);
    }

    /**
     * Art. 15 für IBF-Anmeldungen (ibf-wp-sync-v1): Kennung ist die
     * E-Mail-Adresse der angemeldeten Person.
     */
    private function collectRegistrations(PersonalDataRequest $request): PersonalDataPage {
        $email = strtolower(trim($request->subject()->subjectId()));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return new PersonalDataPage('not_applicable');
        }
        $rows = $this->source->forRegistration($email, $request->pageLimit() + 1);
        $limited = count($rows) > $request->pageLimit();
        if ($limited) $rows = array_slice($rows, 0, $request->pageLimit());
        $items = array_map(fn(array $row): PersonalDataEntry => $this->registration($row, $email), $rows);
        if ($items === []) return new PersonalDataPage('not_applicable');
        return new PersonalDataPage($limited ? 'partial' : 'complete', $items, $limited ? ['Ausgabelimit erreicht; weitere IBF-Anmeldungen können vorhanden sein.'] : []);
    }

    /** @param array<string, mixed> $row */
    private function registration(array $row, string $email): PersonalDataEntry {
        $felder = json_decode((string)($row['felder'] ?? '[]'), true) ?: [];
        return new PersonalDataEntry(
            categoryId: 'ibf_registration',
            categoryLabel: 'IBF-Fortbildungsanmeldung',
            reference: 'ibf-anmeldung:' . (int)$row['wp_anmeldung_id'],
            summary: 'Anmeldung für „' . (string)$row['title'] . '“ (WP-Referenz ' . (int)$row['wp_post_id'] . ')',
            purpose: 'Durchführung und Verwaltung der innerbetrieblichen Fortbildung',
            source: 'Übernommene Anmeldung aus dem WordPress-Plugin flz_ibf_anmeldung (ibf-wp-sync-v1)',
            recipientCategories: ['Berechtigte BQ-Planungsrollen', 'WordPress-Quellsystem nur bis zur ACK-Quittung; danach pseudonyme Referenz'],
            retention: 'P3Y nach Veranstaltungsende; in WordPress nach ACK pseudonymisiert, Pufferfrist max. 30 Tage.',
            thirdCountryTransfer: 'Kein Drittlandtransfer vorgesehen.',
            automatedDecision: 'Keine automatisierte Entscheidung mit rechtlicher Wirkung; Last-Write-Wins dient nur der Synchronisation.',
            thirdPartyContentNotice: 'Keine Daten anderer Personen enthalten.',
            attributes: [
                'E-Mail' => $email,
                'Fortbildung' => (string)$row['title'],
                'Status' => (string)$row['status'],
                'Angemeldet am' => self::dateTime($row['source_created_at']),
                'Zuletzt synchronisiert' => self::dateTime($row['source_updated_at']),
                'Zusatzfelder' => implode(', ', array_keys($felder)),
                'Interne Notiz vorhanden' => ($row['notiz'] ?? '') !== '' ? 'ja' : 'nein',
                'WordPress-Anmeldungs-ID' => (int)$row['wp_anmeldung_id'],
            ],
        );
    }

    private function item(array $row): PersonalDataEntry {
        return match ((string)$row['kind']) {
            'admin_access' => $this->adminAccess($row),
            'profile' => $this->entry('lecturer_profile', 'Internes Dozentinnenprofil', $row, 'Internes Dozentinnenprofil', 'Verwaltung des internen Lehrendenpools', [
                'Aktiv'=>(bool)$row['active'], 'Angelegt am'=>self::date($row['created_at']), 'Geändert am'=>self::date($row['updated_at']),
            ]),
            'lead' => $this->entry('lead_assignment', 'Hauptdozentinnen-Zuordnung', $row, 'Hauptdozentin für ' . (string)$row['label'], 'Planung der durchgängigen fachlichen Leitung eines BQ-Durchlaufs', [
                'Durchlauf'=>(string)$row['label'], 'Beginn'=>self::date($row['starts_on']), 'Ende'=>self::date($row['ends_on']), 'Status'=>(string)$row['status'],
            ]),
            'module' => $this->entry('module_assignment', 'Modulzuordnung', $row, (string)$row['title'] . ' am ' . self::date($row['module_date']), 'Planung einer konkreten Lehrtätigkeit im BQ-Curriculum', [
                'Modul'=>(string)$row['title'], 'Datum'=>self::date($row['module_date']), 'Beginn'=>(string)$row['starts_at'], 'Ende'=>(string)$row['ends_at'],
            ]),
            default => $this->activity($row),
        };
    }

    private function adminAccess(array $row): PersonalDataEntry {
        $subjectRoles=[];
        foreach (['target_uid'=>'Ziel der Vollzugriffsfreigabe','granted_by'=>'Freigebendes Mitglied von Datenschutzbeauftragte','revoked_by'=>'Widerrufendes Mitglied von Datenschutzbeauftragte'] as $field=>$label) {
            if (($row[$field]??null)===$row['subject_uid']) $subjectRoles[]=$label;
        }
        $actualEnd=$row['revoked_at']??$row['ends_at'];
        return new PersonalDataEntry(
            categoryId:'admin-access',categoryLabel:'Zeitlich begrenzter Admin-Vollzugriff',reference:'admin-access:'.(int)$row['id'],
            summary:'Admin-Vollzugriff vom '.self::dateTime($row['starts_at']),purpose:'Nachweis einer zeitlich begrenzten administrativen BQ-Freigabe',
            source:'Freigabesteuerung in der BQ-Fachoberfläche',recipientCategories:['Betroffene Person und ausdrücklich berechtigte Datenschutz-Prüfrolle'],
            retention:'Keine feste Löschfrist festgelegt; die sicherheitsrelevante Freigabehistorie bleibt bis zu einer gesonderten Aufbewahrungsentscheidung erhalten.',
            thirdCountryTransfer:'Der BQ-Planer selbst sieht keine Drittlandübermittlung vor.',automatedDecision:'Der Server beendet den Vollzugriff spätestens nach 24 Stunden automatisch.',
            thirdPartyContentNotice:'Kennungen anderer beteiligter Personen werden nicht ausgegeben.',attributes:['Eigene Rolle im Vorgang'=>implode(', ',$subjectRoles),'Beginn'=>self::dateTime($row['starts_at']),'Geplantes Ende'=>self::dateTime($row['ends_at']),'Tatsächliches Ende'=>self::dateTime($actualEnd),'Status'=>$row['revoked_at']===null?'planmäßig beendet oder noch aktiv':'widerrufen'],
        );
    }

    private function activity(array $row): PersonalDataEntry {
        $label = match ((string)$row['activity']) {
            'run_updated' => 'Durchlauf bearbeitet',
            'module_created' => 'Curriculum-Modul angelegt',
            'curriculum_template_updated' => 'Curriculum-Vorlage bearbeitet',
            'lecturer_updated' => 'Dozentinnenprofil bearbeitet',
            default => 'Dozentinnenanfrage bearbeitet',
        };
        return $this->entry('planning_activity', 'Bearbeitungsnachweis', $row, $label, 'Nachvollziehbarkeit administrativer BQ-Planung', ['Vorgang'=>$label, 'Zeitpunkt'=>self::date($row['occurred_at'])], (string)$row['activity']);
    }

    private function entry(string $category, string $label, array $row, string $summary, string $purpose, array $attributes, ?string $referenceKind = null): PersonalDataEntry {
        return new PersonalDataEntry(
            categoryId:$category, categoryLabel:$label, reference:($referenceKind ?? $category) . ':' . (int)$row['id'], summary:$summary,
            purpose:$purpose, source:'BQ-Planungsdaten mit explizitem Bezug zur angefragten Nextcloud-UID',
            recipientCategories:['Nextcloud-Administrierende und künftig ausdrücklich berechtigte BQ-Planungsverantwortliche'],
            retention:'Keine feste Löschfrist festgelegt; Retention-Trigger und Maßnahmen sind noch fachlich zu entscheiden.',
            thirdCountryTransfer:'Der BQ-Planer selbst sieht keine Drittlandübermittlung vor.',
            automatedDecision:'Planungsvorschläge unterstützen die Terminierung; es findet keine automatisierte Entscheidung mit rechtlicher oder vergleichbar erheblicher Wirkung statt.',
            thirdPartyContentNotice:'Andere interne oder externe Lehrkräfte und deren Kontaktdaten werden nicht ausgegeben.', attributes:$attributes,
        );
    }

    private static function date(mixed $value): string {
        if ($value instanceof \DateTimeInterface) return $value->format('d.m.Y');
        $timestamp = strtotime((string)$value);
        return $timestamp === false ? (string)$value : date('d.m.Y', $timestamp);
    }

    private static function dateTime(mixed $value): string {
        if ($value instanceof \DateTimeInterface) return $value->format(DATE_ATOM);
        $timestamp=strtotime((string)$value);
        return $timestamp===false?(string)$value:date(DATE_ATOM,$timestamp);
    }
}
