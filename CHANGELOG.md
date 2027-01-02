# Changelog

## Unreleased

- Detail-Rechte in der Berechtigungsmatrix bearbeitbar: neuer `BqPermissionChangeHandler` (V1, `DetailedPermissionChangeHandler`, Fähigkeit `right-change`) registriert über `RegisterPermissionChangeHandlersEvent` (class_exists-guardiert). grant/revoke auf `bq.*`-Zeilen bildet die Gruppe über `OrganizationRolePolicy` auf die Organigrammrolle ab und schreibt die native `permission_roles_*`-Liste (neu: `RoleSettingsService::updateCapability` für die Einzel-Capability). Unbekannte Gruppen/Capabilities werden abgelehnt. Tests: PermissionChangeHandlerTest, PHP-Suite 444 grün, JS/L10n grün. Version 0.5.0-dev.16.


- Capability-Brücke (2026-12-29): Neue Konstantenklasse `lib/Permission/BqCapability.php` verknüpft die Runtime-Capabilities der `AuthorizationService` (`planning`, `teaching`, `publishing`, `pfkPool`) über `RUNTIME_KEY_MAP` mit genau den Matrix-Keys (`bq.*`), die `BqPermissionProvider` projiziert; Settings- und Admin-Access-Keys kommen ebenfalls aus der Konstantenklasse. Vertragstest `tests/Z68BqCapabilityContractTest.php` sichert die vollständige Abdeckung beider Richtungen. PHP- und JS-Suite grün.

- - Graduelle Berechtigungen (2026-12-29, Simon): Admin-Vollzugriff aufgeteilt — `bq.admin_access.manage` (Freigaben erteilen/widerrufen) und `bq.admin_access.read` (Historie lesen). Test: PermissionProviderTest, PHP-Suite grün.

- info.xml: Marketing-Positionierung (DSGVO/Self-Hosted/AGPL, Filzmann-Brand) in summary/description; website/bugs-URL ergaenzt; l10n-Kataloge synchronisiert.
- Browser-Bundle `js/shared` auf `flz_shared` 0.4.0 neu gebaut (inkl. `tabs.js`, Lock-Version 0.4.0). Die Tab-Logik in `js/main.js` nutzt statt lokaler Handler `shared.ui.Tabs` (`root` = App-Wurzel, `tabSelector` = `[role="tab"][data-tab-target]`, `onChange` aktualiert die horizontale Scroll-Proxy); `templates/index.php` lädt `shared/tabs` vor `main.js`. Verhalten (Klick, ArrowLeft/Right/Home/End, `aria-selected`, Roving-Tabindex, Panel-Umschaltung über `aria-controls`) unverändert. Tote Admin-Grant-Warnungs-CSS-Blöcke mit Fremdpräfixen (`flz-room-`/`recr-`/`data-protection-admin-grant-warning` inkl. `summary`/`__details`) aus `css/style.css` entfernt. Vertragstests auf Bundle 0.4.0/Dateiliste/`tabs.js` angepasst (`tests/run-js.mjs`, `tests/shared-bundle-runtime-smoke.mjs`); `php tests/run.php` und `node tests/run-js.mjs` grün.

- Migration auf das zentrale Kategorie-A-Modul `SuiteNavigation` aus `flz_shared` 0.5.0 (orgsuite-SuiteMenuCapability-Consumer-Regel Simon 2026-12-01): Vendor-Bundle `vendor/flz-shared` neu gebaut (Lock-Version 0.5.0, inkl. `SuiteNavigation/StandaloneNavigationListener` und `SuiteMenuReader` mit korrekter NC-Schnittstelle `OCP\INavigationManager`, `TYPE_APPS === 'link'`). `lib/Listener/StandaloneNavigationListener.php` ist jetzt eine dünne Subklasse des Vendor-Listeners (app-lokal nur App-ID `flzbqplanung`, Suite `flz` und der exakte Navigationseintrag: id/app `flzbqplanung`, Order 85, Name „BQ-Planer“, Route `flzbqplanung.page.index`); die DI-Registrierung in `Application.php` übergibt die Parameter inkl. `OCP\Capabilities\ICapabilitiesManager` für den Vendor-`SuiteMenuReader`. Ein app-lokaler `SuiteMenuGateway` existierte nicht. Tests auf die Vendor-Klassen umgebogen (`tests/Ui/StandaloneNavigationListenerTest.php` mit allen Szenarien inkl. `menu_apps.flz`-Fallback, Strukturtest `tests/Ui/StandaloneNavigationListenerCapabilityTest.php`, `tests/FrameworkContractTest.php`); `php tests/run.php` und `node tests/run-js.mjs` grün.

- 2026-11-29: Die ausgefüllte lokale Abnahmevorlage geleert. Der Eintrag vom
  4.10.26 (Jahreszahl wie im Formular) markierte A1, A3, B2 und B3 als
  erfolgreich, A2 und A7 als nicht geprüft; die übrigen Fälle waren
  unmarkiert. Zu A2 waren automatisierte Vertrags- und Persistenztests
  vorhanden, die Runtime-/Browserabnahme blieb offen. Zu A7 ergab die
  DDEV-Auflösung `valid=true` mit 20 Rollen; eine ältere Adapterregression
  war reproduziert und der aktuelle Stand bestand den Test. Deaktivierung,
  Entfernung und Reinstallation von `flz_organization` blieben ungeprüft;
  der ursprüngliche zeitliche TDD-Ablauf war nicht belegt. Laut Formular war
  die app-spezifische Nacharbeit umgesetzt, während manuelle Nachweise offen
  blieben. Dieser Vermerk ist keine Freigabe-Evidence.

- ZM-07 Minimal-Vertrag: Optionaler Consumer `ApplicationHiredListener` für
  `OCA\FlzRecruitment\PublicApi\V1\ApplicationHiredEvent` mit begrenzter
  Inbox (`bq_hiring_events_v1`, max. 100 Einträge, nur Vorgangskennungen);
  ohne aktiviertes flzrecruitment No-Op. Processing-Katalog um
  `bq_hiring_event_inbox` ergänzt (Rechtsgrundlage bleibt
  PRIVACY-DECISION-REQUIRED).

- L10N-Migration (ZM-06): sichtbare Texte über Nextcloud-l10n (deutsche Quelltexte, Kataloge `l10n/en.*` + `l10n/en_GB.*`), inkl. `tests/Ui/L10nCatalogContractTest.php` und `docs/l10n-inventory.md`.

- BQ-Berechtigungen und Organisationsgruppen getrennt: Planung, Lehre,
  Veröffentlichung und interner PFK-Pool werden im Nextcloud-Adminbereich
  einzeln den semantischen Organigrammrollen stellvertretende PDL, PDL und PFK
  zugeordnet. Alle vier Berechtigungen liegen standardmäßig bei der
  stellvertretenden PDL. Die Gruppenauflösung erfolgt fail-closed über den
  öffentlichen V1-Organisations-Snapshot von flz_organization ohne zweite
  LocalBase-Organisationsquelle;
  interne PFK-Eignung bleibt unabhängig an `pfk` gebunden und Pool-only-Zugriff
  legt weder Durchlaufdaten noch externe Profile oder Kontaktdaten offen.
- Der aktuelle Organisations-Snapshot wurde in DDEV als gültig mit 20 Rollen
  geprüft. Ein nachträglicher Regressionstest gegen die ältere, zuvor gestagte
  Quelle reproduzierte deren LocalBase-Fallback bei inkompatiblem Provider;
  die aktuelle Quelle besteht den Test ohne Fallback. Der ursprüngliche
  zeitliche TDD-Ablauf ist nicht belegt. Deaktivierungs-, Entfernungs- und
  Reinstall-Verhalten bleibt gemäß ROADMAP offen.
- Die Nacharbeit aus der manuellen Staging-Abnahme zeigt Ferien-, Feiertags-
  und BQ-Sperrtagsquellen einzeln an, begrenzt interne PFK-Auswahl auf die
  semantische Organigrammrolle Pflegefachkräfte, macht den versionsgesicherten
  Aktiv/Inaktiv-Status jeder Dozentin zugänglich bearbeitbar und bündelt die
  unverändert app-lokale Adminfreigabe in einem Tastatur-fähigen Klappbereich.
  Die zentrale Curriculum-Vorlage ist versionsgesichert bearbeitbar; neue
  Durchläufe erhalten daraus unabhängige, zunächst unterminierte Snapshots,
  während vorhandene Durchläufe unverändert bleiben.
- Nextcloud 35.0.1 durch Fresh Install, Upgrade 34→35 sowie Provider-,
  Berechtigungs-, Runtime-, UI-/API- und Asset-Smokes nachgewiesen und den
  unterstützten Bereich auf die lückenlosen Hauptversionen 33 bis 35
  erweitert. Nextcloud 36 bleibt ungeprüft.
- Die app-lokale Admin-Vollzugriffssteuerung aus dem technischen Adminbereich
  in die rollenabhängige BQ-Fachoberfläche verschoben. Nur
  `Datenschutzbeauftragte` können Historie lesen sowie Freigaben für aktuelle
  native Administrationskonten erteilen oder widerrufen; native Administration
  allein, gewöhnliche Konten und manipulierte Ziele bleiben mutationsfrei
  abgewiesen. Sichere Hinweis- und Direktlinkregeln sowie Datenschutz- und
  Berechtigungsprojektionen wurden daran angeglichen.
- App-eigenen Processing-Metadata-Katalog für vier BQ-Verarbeitungen über den
  öffentlichen Datenschutz-V1-Vertrag veröffentlicht.
- Dokumentations- und Steuerungsstruktur vereinheitlicht.
- Controller verwenden für HTTP-Statuscodes die auf Nextcloud 33 und 34
  vorhandene öffentliche Klasse `OCP\AppFramework\Http`.
- Die Einstiegsseite verwendet den öffentlichen `NoAdminRequired`-Import, so
  dass über semantische Organigrammrollen berechtigte Personen die Oberfläche erreichen, während die
  zentrale serverseitige Fachprüfung unverändert deny-by-default bleibt.
- Der PermissionProvider-Listener implementiert den öffentlichen
  Nextcloud-EventListener-Vertrag und wird dadurch von der
  Berechtigungsmatrix tatsächlich registriert.
- Der unterstützte Nextcloud-Bereich beginnt nach einem vollständigen
  Fresh-Install-Nachweis auf 33.0.7 und einem erfolgreichen Upgrade mit
  synthetischen BQ-Bestandsdaten auf 34.0.2 nun bei Nextcloud 33.

## 0.5.0-dev.2

- Aktueller Entwicklungsstand des BQ-Planers bei Einführung dieses
  Changelogs; der implementierte Umfang steht in `README.md`.
