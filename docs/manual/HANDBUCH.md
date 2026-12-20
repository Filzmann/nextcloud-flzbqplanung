# Filzmann BQ-Planer

Der BQ-Planer plant Basisqualifizierungen terminlich und inhaltlich: Kursdauer,
monatliche Vorschläge unter Berücksichtigung von Ferien und Feiertagen,
Curriculum-Module mit Drag & Drop sowie Dozenten-Zuordnung.

## Für Anwenderinnen und Anwender

### Durchläufe und Übersicht (Hauptansicht)

Die Hauptansicht listet die geplanten BQ-Durchläufe. Neue Durchläufe legen Sie über
Starttag und Kursdauer an; die App schlägt passende Monate vor und berücksichtigt
dabei Ferien, Feiertage, Brücken- und Sperrtage (über den öffentlichen
Jahreskalender-Vertrag von `flz_organization`).

![Hauptansicht mit synthetischen Demo-Daten](screenshots/hauptansicht.png)

### Durchläufe bearbeiten, Curriculum und Dozenten (Bedienung)

In der Durchlaufbearbeitung ordnen Sie die Curriculum-Module per Drag & Drop und
terminieren sie einzeln; versionierte Curriculum-Snapshots bleiben erhalten.
Praxisreflexionen werden nach einem, drei und vier Monaten vorgeschlagen. Im
Dozenten-Tab sehen und bearbeiten Sie die Zuordnung der Dozentinnen und Dozenten.

![Bedienung mit synthetischen Demo-Daten](screenshots/bedienung.png)

![Dozenten-Tab mit synthetischen Demo-Daten](screenshots/dozenten.png)

## Für Administratorinnen und Administratoren

### Einrichtung

Aktivieren Sie die App. Der BQ-Planer ist bis zur dokumentierten Release-Reife in der
Navigation sichtbar, aber aus den Full-Suite-/Einzelprodukt-Bundles ausgeschlossen.
Konfigurieren Sie Vorlagen, Module und Dozenten im Admin-Bereich.

![Admin-Bereich mit synthetischen Demo-Daten](screenshots/admin.png)

### Demo-Content

`occ flzbqplanung:demo:seed` / `occ flzbqplanung:demo:cleanup`; zentral
(de-)aktivierbar über `flz_organization`.

### Querverträge zu anderen Apps

- **flz_organization** liefert den öffentlichen Jahreskalender (V1) und den
  Kalenderkontext mit Feiertagen — ohne Provider plant die App fail-closed ohne
  Feiertagsberücksichtigung.
- **flzcalendar** kann die geplanten BQ-Termine übernehmen; es ist ratsam, BQ-Planer
  und Kalender gemeinsam zu betreiben.
- **flzrecruitment** meldet neu eingestellte Kräfte über `ApplicationHiredEvent`
  (V1), die der BQ-Planer als Inbox konsumiert.

## Anhang für Entwicklerinnen und Entwickler: offene Verträge (V1)

- `ProductFamilyCapability` (Version 1.0), Produktfamilie `flz`.
- Provider: `CalendarBlockedPeriodProvider` (V1); Consumer: öffentlicher
  flz_shared-Jahreskalender V1 über app-eigenen Port sowie
  `ApplicationHiredEvent` (flzrecruitment).
- Demo-Content-Vertrag DC-01: `flzbqplanung:demo:seed` / `flzbqplanung:demo:cleanup`.
- Fail-closed, additive Änderungen, deny by default — siehe
  `docs/contracts/public-v1-registry.md` (Parent).

Alle Screenshots in diesem Handbuch zeigen ausschließlich synthetische Demo-Daten.
