# Filzmann BQ-Planer

Der Filzmann BQ-Planer ist eine eigenständige Nextcloud-App für die terminliche und
inhaltliche Planung von Basisqualifizierungen.

Offene app-lokale Aufgaben stehen in [ROADMAP.md](ROADMAP.md); der geltende
Produkt- und Architekturvertrag steht in `AGENTS.md` und diesem README.

Er ist über den kanonischen LocalBase-Produktkatalog in die Filzmann Nextcloud Plugins-Navigation
eingeordnet. Der aktuelle Entwicklungsstand wird noch nicht in Full-Suite-
oder Einzelprodukt-Bundles ausgeliefert.

- **Menü**: Ohne aktive OrgSuite registriert die App ihren eigenen Hauptnavigationseintrag „BQ-Planer“ (id/app `flzbqplanung`, Order 85, Route `flzbqplanung.page.index`); bei aktiver OrgSuite entscheidet der öffentliche `SuiteMenuCapability`-Vertrag (verbindliche Fallback-Regel Simon 2026-12-01: eigener Eintrag auch bei `menu_enabled === false` oder wenn `flzbqplanung` in `menu_apps.flz` fehlt). Die Consumer-Regel liegt zentral im Kategorie-A-Modul `SuiteNavigation` aus dem app-lokalen Vendor-Bundle `flz_shared` 0.5.0 (`SuiteMenuReader` auf der öffentlichen `OCP\Capabilities\ICapabilitiesManager`-API); private Nextcloud-APIs werden nicht verwendet. Navigation erteilt keine Rechte.

- **Browser-Bundle**: `js/shared` ist das app-lokale Browser-Bundle aus `flz_shared` (Paket `@filzmann/shared-browser` 0.4.0, Lock in `js/shared/flz-shared.lock.json`, global `window.OCA.FlzBqPlanning.Shared`). Die Tab-Logik der App-Oberfläche (Klick, Pfeiltasten sowie Anfang/Ende, `aria-selected`, Roving-Tabindex, Panel-Umschaltung über `aria-controls`) läuft über `shared.ui.Tabs`; `shared/tabs` wird in `templates/index.php` vor `main.js` geladen. Das sichtbare Verhalten ist unverändert.

Der erste Planungskern umfasst:

- konfigurierbare Kursdauer in Arbeitstagen und konfigurierbaren Starttag;
- erklärbare Monatsvorschläge unter Berücksichtigung von Ferien, Feiertagen,
  Brücken- und weiteren Sperrtagen;
- Praxisreflexionsvorschläge nach einem, drei und vier Monaten;
- versionierte Curriculum-Snapshots, deren Module umgeordnet und einzeln
  terminiert werden können; und
- eine Haupt-PFK mit optionalen abweichenden Dozentinnen je Modul.

Monatliche Vorschläge beziehen den versionierten LocalBase-Jahreskalender für
Schulferien und gesetzliche Feiertage ein. Brückentage werden als
kommagetrennte ISO-Daten konfiguriert. Ein veralteter Kalenderstand bleibt mit
sichtbarer Einschränkung nutzbar; bei fehlenden oder inkompatiblen Daten wird
kein automatischer Vorschlag ausgegeben.

Die Jahresvorschau prüft alle zwölf Monate in einem Lauf und weist je Monat
den automatischen Vorschlag, verworfene Starttermine samt Konfliktgründen oder
den Grund für einen fehlenden Vorschlag aus. Ein Monat ohne freien Termin
verdeckt die übrigen Monatsergebnisse nicht.

Der persistente Admin-Arbeitsstand ergänzt BQ-Durchläufe und frei terminierbare
Curriculum-Module mit optimistischer Versionierung. Reguläre Durchläufe haben
aktuell höchstens zehn Plätze. Es gibt keine Warteliste; zusätzliche
Nachholplätze werden ausschließlich an einzelnen Modulen ausgewiesen.
Teilnehmerinnen und Umbuchungen zwischen früheren und späteren BQs bleiben in
Filzmann Recruitment.

Planungsverantwortliche bearbeiten eine zentrale, optimistisch versionierte
Curriculum-Vorlage aus stabilen Modulschlüsseln, Titeln, Dauern und
Reihenfolge. Sie enthält bewusst keine Termine. Beim Anlegen eines Durchlaufs
werden ihre Module transaktional als eigener Snapshot kopiert und zunächst als
`Noch nicht terminiert` geführt. Spätere Vorlagenänderungen wirken nur auf
neue Durchläufe; vorhandene Snapshots bleiben eigenständig bearbeitbar und
unverändert. Erst ein vollständig terminierter Snapshot kann veröffentlicht
werden.

Module eines Entwurfs können mit Schutz vor parallelen Änderungen bearbeitet
werden. Zeitlich überlappende Module eines Durchlaufs werden sichtbar
gekennzeichnet, ohne daraus eine zusätzliche fachliche Verbotsregel abzuleiten.
Auch Bezeichnung, Zeitraum und reguläre Kapazität eines Entwurfs bleiben
bearbeitbar, sofern der neue Zeitraum weiterhin alle terminierten Module
enthält und den konfigurierten Planungsregeln entspricht.
Die Reihenfolge der Module kann im Entwurf schrittweise geändert werden;
parallele Änderungen werden über die Durchlaufversion abgewehrt.

Der Dozentinnenbereich verwaltet interne PFKs als Nextcloud-UID und externe
Dozentinnen mit Name und E-Mail. Eine Haupt-PFK gilt für den gesamten
Durchlauf; bestätigte externe Anfragen überschreiben sie nur am jeweiligen
Modul. Der aktuelle Stand dokumentiert Anfrage, Zusage, Ablehnung und Absage,
versendet jedoch noch keine E-Mail.

Interne PFKs werden über die feste semantische Organigrammrolle `pfk`
ausgewählt. Die Speicherung löst deren aktuelle Nextcloud-Gruppe über den
öffentlichen V1-Snapshot von `flz_organization` auf und prüft Existenz sowie
Gruppenmitgliedschaft erneut serverseitig; der dabei angezeigte Nextcloud-Name
wird nicht zusätzlich im Dozentinnenprofil gespeichert. Profile können
versionsgesichert zwischen `Aktiv` und `Inaktiv` wechseln. Inaktive Profile
bleiben für bestehende Planungsbezüge erhalten, sind aber für neue
Zuordnungen nicht auswählbar.

Der Monats- und Jahresvorschlag weist die Vollständigkeit von Schulferien,
gesetzlichen Feiertagen und BQ-eigenen Sperrtagen getrennt aus. Nur wenn die
externen Kalenderquellen aktuell und vollständig sind, wird der Stand als
vollständig geprüft bezeichnet.

Die Adminoberfläche gliedert die vorhandenen Funktionen wie die übrigen
Fachapps in die per Maus und Tastatur bedienbaren Tabs `Durchläufe`,
`Dozentinnen` und `Einstellungen`.
Die app-lokale Steuerung des temporären Admin-Vollzugriffs ist in einem
nativen, tastaturbedienbaren Klappbereich gebündelt; Rechte, Auditdaten und
serverseitige Prüfungen bleiben unverändert app-lokal.

Das granulare Modell trennt die vier Berechtigungen Planung, Lehre,
Veröffentlichung und Verwaltung des internen PFK-Pools von der
Organisationszugehörigkeit. Im Nextcloud-Adminbereich werden je Berechtigung
stabile Rollen-Keys aus dem Organigramm von `flz_organization` gewählt. Standardmäßig ist
jeweils nur die stellvertretende PDL aktiviert; PDL und PFK können einzeln
hinzugenommen werden. Die aktuellen Nextcloud-Gruppen werden erst beim Zugriff
aus dessen öffentlichem V1-Snapshot aufgelöst. LocalBase ist keine zweite
Organisationsquelle. Fehlende oder ungültige Snapshots,
fehlende Gruppen und unbekannte Rollen erteilen kein Recht. Die Eignung als
interne PFK bleibt unabhängig von diesen Aktionsrechten fest an `pfk`
gebunden. Ein ausschließlich für den internen PFK-Pool berechtigtes Konto
erhält keine Durchlaufdaten, externen Profile, Kontaktdaten oder Anfragen.
Native Nextcloud-Administrierende erhalten fachlichen Vollzugriff
weiterhin nur über eine app-lokale,
UID-genaue Freigabe von höchstens 24 Stunden. Beginn, geplantes Ende und
Widerruf werden protokolliert. Ausschließlich Mitglieder der nativen Gruppe
`Datenschutzbeauftragte` können in der BQ-Fachoberfläche die Historie lesen
und Freigaben für aktuelle Administrationskonten erteilen oder widerrufen;
native Administration allein genügt nicht. Ein fehlender Vollzugriff wird dem
betroffenen Administrationskonto sicher angezeigt, während ein Direktlink zur
Steuerung nur bei gleichzeitiger Datenschutz- und Adminrolle erscheint. Die Oberfläche blendet
unzulässige Aktionen aus, während jeder API-Pfad die Fähigkeit zusätzlich
serverseitig prüft. Eine Anwesenheitsrolle wird erst mit den zugehörigen
Fachfunktionen aktiviert.

Der PermissionProvider weist die wirksamen Gruppenprojektionen der vier
semantischen Rollenzuordnungen und die kombinierte
Bedingung aus nativer Administration plus aktiver App-Freigabe getrennt aus.
Der PersonalDataProvider umfasst die eigene Rolle in der Freigabehistorie,
ohne Kennungen anderer beteiligter Personen offenzulegen. Externe
Dozentinnen bleiben bis zu einem sicheren externen Subject-Vertrag
zurückgestellt.

Der Processing-Metadata-Provider beschreibt ergänzend die vier Verarbeitungen
Durchlauf/Curriculum/Terminplanung, Dozentinnenprofile und Zuordnungen,
extern dokumentierte Dozentinnenanfragen sowie temporären Admin-Vollzugriff
aus `resources/privacy-processing.json`. Der Katalog enthält keine
personenbezogenen Laufzeitdaten. Offene Rechtsgrundlagen, Empfänger-,
Retention-, Backup-, Kommunikations- und externe Subject-Entscheidungen
bleiben als `PRIVACY-DECISION-REQUIRED` sichtbar.

Die App führt keine Bewerbungsakte und trifft keine Eignungs- oder
Einstellungsentscheidung. Eine spätere Anbindung an Filzmann Recruitment verwendet
nur einen kleinen optionalen, versionierten Vertrag.

Der nachgewiesene Plattformbereich umfasst Nextcloud 33 bis 35 mit PHP ab
Version 8.3. Die Untergrenze wurde über Fresh Install auf Nextcloud 33.0.9
und Upgrades mit synthetischen BQ-Bestandsdaten auf Nextcloud 34.0.4 und
35.0.1 geprüft. Die aktuelle openDesk-Zielversion war nicht Teil dieses
Kompatibilitätslaufs.

## Lokale Entwicklung

```bash
php tests/run.php
node tests/run-js.mjs
```

Lokale URL nach gesondert freizugebender Aktivierung:
`https://nextcloud-dev.ddev.site/index.php/apps/flzbqplanung/`.

## Dokumentation

- [Architektur](docs/architecture.md)
- [Datenschutz](PRIVACY.md)
- [Lokalisierungsinventar](docs/l10n-inventory.md)
- [Manuelle Abnahme](docs/manual-acceptance.md)
- [Handbuch](docs/manual/HANDBUCH.md)
- [Roadmap](ROADMAP.md)
- [Changelog](CHANGELOG.md)
- [Arbeitsregeln](AGENTS.md)
