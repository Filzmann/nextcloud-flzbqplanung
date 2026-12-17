# Architektur – Filzmann BQ-Planer

## Verantwortung

Der BQ-Planer ist die kanonische Quelle für BQ-Durchläufe,
Curriculum-Snapshots, Unterrichtstermine, Lehrendenprofile und
Praxisreflexionen. Filzmann Recruitment bleibt Eigentümerin von Bewerbungen,
Eignungsentscheidungen und Teilnehmerzuordnungen.

## Verträge

- Die zentrale Curriculum-Vorlage ist die kanonische Quelle für
  Modulschlüssel, Titel, Dauer und Ausgangsreihenfolge. Sie enthält keine
  Termine und wird mit optimistischer Versionierung bearbeitet. Jeder neue
  Durchlauf kopiert die aktuelle Version transaktional in einen eigenen,
  zunächst unterminierten Snapshot. Vorlagenänderungen verändern vorhandene
  Snapshots nicht; diese bleiben im Entwurf unabhängig terminier- und
  verschiebbar.
- Automatische Vorschläge beachten Arbeitstage sowie den read-only
  LocalBase-Vertrag für Ferien und Feiertage. Ein fehlender Provider wird
  sichtbar und niemals als konfliktfreie Leerliste interpretiert.
- Externe Lehrendenprofile enthalten nur stabile App-ID, Name und notwendige
  Kontaktadresse; interne PFKs werden über geprüfte Nextcloud-UIDs
  referenziert. Auswahl und Speicherung sind auf Mitglieder der semantischen
  Organigrammrolle `pfk` begrenzt; ihre aktuelle Nextcloud-Gruppe wird aus dem
  öffentlichen V1-Snapshot von `flz_organization` aufgelöst. Der
  Such-Anzeigename wird nicht zusätzlich im
  Profil persistiert. Inaktivsetzen erhält bestehende Lehrbezüge, verhindert
  aber neue Zuordnungen.
- **ZM-07-Minimal-Vertrag (implementiert, Consumer-Seite):** Der optionale
  Provider `flzrecruitment` publiziert `ApplicationHiredEvent`
  (PublicApi V1) bei jeder Einstellung. `ApplicationHiredListener` bucht das
  Ereignis in die begrenzte Inbox `bq_hiring_event_inbox` (AppConfig-Schlüssel
  `bq_hiring_events_v1`, höchstens 100 Einträge, älteste werden überschrieben).
  Gespeichert werden ausschließlich die Vorgangskennung `applicationId`, der
  Bereichsschlüssel `areaKey` und der Zeitpunkt `occurredAt` — keine Namen,
  keine Kontaktdaten, keine Akteninhalte. Der Vertrag ist read-only und hat
  keinen Rückkanal zu flzrecruitment; ohne installiertes und aktiviertes
  flzrecruitment ist der Listener ein No-Op (gültiger Standalone-Zustand).

## Suite-Navigation

`lib/Listener/StandaloneNavigationListener.php` ist eine dünne Subklasse des
Kategorie-A-Moduls `SuiteNavigation` aus dem app-lokalen Vendor-Bundle
`flz_shared` 0.5.0 (`OCA\FlzBqPlanning\Vendor\Filzmann\Shared\SuiteNavigation`).
Ohne aktive OrgSuite registriert die App ihren eigenen Hauptnavigationseintrag
(id/app `flzbqplanung`, Order 85, Name „BQ-Planer“, Route
`flzbqplanung.page.index`); bei aktiver OrgSuite entscheidet der öffentliche
`SuiteMenuCapability`-Vertrag (verbindliche Fallback-Regel Simon 2026-12-01:
eigener Eintrag auch bei `menu_enabled === false` oder wenn die eigene App-ID
in `menu_apps.flz` fehlt). Gelesen wird die Capability ausschließlich über den
Vendor-`SuiteMenuReader` von der öffentlichen OCP-Capabilities-API
(`OCP\Capabilities\ICapabilitiesManager`); private Nextcloud-APIs
(`\OC\CapabilitiesManager`, `Server::get`) werden nicht verwendet. Die korrekte
NC-Schnittstelle ist `OCP\INavigationManager` (`TYPE_APPS === 'link'`).
Navigation erteilt keine Rechte.

## Browser-Bundle (flz_shared)

`js/shared` ist das app-lokale Browser-Bundle des zentralen Pakets
`@filzmann/shared-browser` in Version 0.4.0 (Lock-Datei
`js/shared/flz-shared.lock.json`, global `window.OCA.FlzBqPlanning.Shared`;
Rebuild via `php scripts/build-app-bundle.php --app-id=flzbqplanung
--app-namespace=FlzBqPlanning --component=browser --target=…/js/shared` aus
`flz_shared`). Die ARIA-Tablist der App-Oberfläche (`role="tablist"`/
`role="tab"`/`role="tabpanel"` in `templates/index.php`) wird von
`js/main.js` über `shared.ui.Tabs` betrieben (`root` = App-Wurzel,
`tabSelector` = `[role="tab"][data-tab-target]`, `onChange` stößt die
horizontale Scroll-Proxy-Aktualisierung an); `shared/tabs` wird vor `main.js`
geladen. Klick, ArrowLeft/Right/Home/End, Roving-Tabindex, `aria-selected` und
Panel-Umschaltung über `aria-controls` entsprechen dem bisherigen lokalen
Verhalten. Tabs werden nicht dynamisch neu erzeugt, daher ist kein
`refresh()` nach Re-Render nötig.

## Rechte und Releasegrenze

Planung, Lehre, Veröffentlichung und Verwaltung des internen PFK-Pools sind
getrennte serverseitige Fähigkeiten. Die AppConfig speichert dafür nur die
semantischen Rollen-Keys `deputy_pdl`, `pdl` und `pfk`; standardmäßig ist jede
Fähigkeit `deputy_pdl` zugeordnet. PDL und PFK werden ausschließlich je
Fähigkeit explizit aktiviert. Der öffentliche V1-Snapshot von
`flz_organization` ist die kanonische Quelle für die aktuellen Gruppen-IDs;
LocalBase ist keine zweite Organisationsquelle. Ungültige oder fehlende
Snapshots, fehlende Gruppen und manipulierte Rollen bleiben ohne Wirkung. Die
Eignung als interne PFK ist davon getrennt und erfordert stets die Rolle
`pfk`. Die Zuordnung wird ausschließlich im Nextcloud-Adminbereich geändert.
Pool-only-Zugriff liefert weder Durchlaufdaten noch externe
Dozentinnenprofile oder Anfragen aus und darf interne Profile ausschließlich
über die eigene PFK-Pool-Fähigkeit verändern.
Native Administration benötigt für fachlichen Vollzugriff eine app-lokale,
zeitlich begrenzte Freigabe. Ausschließlich Mitglieder der nativen Gruppe
`Datenschutzbeauftragte` dürfen die Freigabehistorie lesen und Freigaben für
aktuelle native Administrationskonten in der BQ-Fachoberfläche erteilen oder
widerrufen. Die authentifizierten Endpunkte sind deshalb nicht an die native
Adminroute gebunden; Schreibrequests bleiben CSRF-geschützt und prüfen Rolle,
Zielkonto und Dauer serverseitig. Rollenverlust, ungültige Ziele,
Persistenzfehler, Ablauf und Verlust des nativen Adminstatus verweigern ohne
zusätzliche Fachrechte. Ein fehlender Vollzugriff wird ausschließlich dem
betroffenen Administrationskonto angezeigt; der direkte Sprung zur Steuerung
erscheint nur beim selben Konto mit zusätzlicher Datenschutzrolle. Die App bleibt bis zu den dokumentierten
Datenschutz-, Rechte-, Integrations- und Stagingnachweisen aus Bundles
ausgeschlossen.

## Processing-Metadaten

`resources/privacy-processing.json` ist die einzige app-eigene Policyquelle
für `bq_run_curriculum_and_schedule_management`,
`lecturer_profile_and_assignment_management`,
`external_lecturer_request_tracking` und `temporary_admin_full_access`. Der
öffentliche V1-Provider von `flz_data_protection` lädt den Katalog lazy
und veröffentlicht keine personenbezogenen Laufzeitdaten.

Die Trennung folgt dem vorhandenen Modell: Durchläufe und Module halten
Termin- und Curriculum-Snapshots samt interner Bearbeitungsreferenzen;
Dozentinnenprofile unterscheiden geprüfte interne Nextcloud-UIDs von
minimalen externen Name-/E-Mail-Profilen; Anfragen dokumentieren nur den
außerhalb der App erfolgten Kommunikationsstatus und speichern weder
Nachrichten noch Bewerbungs- oder Teilnehmerdaten. Die Adminfreigabe bleibt
eine eigene, UID-genaue und höchstens 24 Stunden wirksame Verarbeitung.

Der PersonalDataProvider liefert interne PFK- und Bearbeitungsbezüge. Externe
Profile und Anfragen bleiben bis zu einem authentifizierten externen
Subject-Vertrag ausgeschlossen; Name oder E-Mail sind keine Identifikation.
Fachlicher Data Owner ist das Personalreferat beziehungsweise die
BQ-Koordination; IKT bleibt auf den technischen Betrieb begrenzt und
Datenschutzbeauftragte entscheiden über Policies und begründete Holds.
Externe Profile und Anfragen werden zwölf Monate nach Ablehnung, Absage oder
Ende des letzten zugehörigen Kurses gelöscht, sofern kein aktiver oder
zukünftiger Bezug besteht. In fachlich erforderlichen historischen
Curriculumstrukturen wird dabei die Personenreferenz entfernt.

Rechtsgrundlagen, Backup/Restore, der Lifecycle interner PFK-Bezüge und der
externe Kommunikationsanbieter bleiben explizite
`PRIVACY-DECISION-REQUIRED`-Einträge. Externe Betroffenenrechte benötigen
denselben dokumentierten, bereits verifizierten Kontaktkanal; Name oder E-Mail
genügen nicht. Kommunikation über
einen externen Dienst bleibt bis zur anbieterbezogenen Freigabe deaktiviert.
Die Aufbewahrungsregel ist Policy, kein Ausführungsnachweis; Löschung,
Referenzintegrität, Restore und Fehlerpfade müssen app-lokal getestet werden.
