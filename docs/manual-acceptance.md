# Manuelle Abnahme – Filzmann BQ-Planer

Dieses Formular dokumentiert ausschließlich wiederholbare manuelle Prüfungen.
Es ist keine Produktivfreigabe und enthält keine echten Personen- oder
Kontaktdaten.

## Umgebung

- Datum:
- Nextcloud-Version:
- App-Version und Commit:
- Prüfer*in:

## Kernablauf

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| A1 | Start und Assets | BQ-Planer direkt sowie über den FLZ-Einstieg öffnen; Browserkonsole und geladene CSS-/JavaScript-Ressourcen prüfen. | App, Styles und Skripte laden ohne Fehler; ein fehlender Menüeintrag erteilt keine Fachrechte. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A2 | Durchlauf und Curriculum-Snapshot | Die zentrale Vorlage mit mindestens zwei Modulen speichern, einen synthetischen Durchlauf anlegen, den zunächst unterminierten Snapshot terminieren und umordnen, danach die Vorlage ändern und alles neu laden. | Die Vorlagenversion steigt; der neue Durchlauf besitzt eine unabhängige, zunächst unterminierte Modulkopie. Terminierung, Reihenfolge und Vorlagenänderung verändern sich nicht gegenseitig; der Durchlauf bleibt vor vollständiger Terminierung unveröffentlichbar. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A3 | Kalenderquellen und Vorschlag | Je einen Stand mit vollständigen Ferien-, Feiertags- und Sperrtagsquellen sowie mit fehlendem oder nicht verfügbarem Provider prüfen. | Nur der vollständige Stand darf als konfliktfrei erscheinen; unvollständige Quellen bleiben sichtbar und erzeugen keinen automatischen Vorschlag. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A4 | Interne und externe Dozentinnen | Eine interne PFK über die Suche der Organigrammrolle Pflegefachkräfte auswählen, eine UID außerhalb ihrer aktuellen Nextcloud-Gruppe direkt absenden, ein minimales externes Profil anlegen und beide Profile jeweils inaktiv sowie wieder aktiv setzen; anschließend mit einem Konto, das ausschließlich den internen PFK-Pool verwalten darf, direkte Requests auf Durchläufe, externe Profile und Anfragen prüfen. | Nur vorhandene Mitglieder der semantischen Rolle `pfk` werden gesucht und als interne UID gespeichert; fremde UIDs und unberechtigte Requests bleiben mutationsfrei abgewiesen. Die reine PFK-Pool-Berechtigung liefert keine Durchlaufdaten, externen Profile, E-Mail-Adressen oder Anfragen. Externe Profile enthalten nur die erlaubten Minimaldaten. Jede berechtigte Tabellenzeile erklärt und erlaubt versionsgesichert ausschließlich `Aktiv` und `Inaktiv`; inaktive Profile bleiben historisch sichtbar, sind für neue Zuordnungen aber gesperrt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A5 | Veröffentlichung | Einen terminlich vollständigen Durchlauf veröffentlichen und unvollständige, abgesagte sowie manipulierte Varianten direkt anfragen. | Nur ein vollständiger, nicht abgesagter Durchlauf wird veröffentlicht; abgewiesene Requests verändern keinen Zustand. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A6 | Bedienbarkeit | Tabs, Tabellen, Curriculum, Dozentinnen und Dialoge nur per Tastatur bedienen; Fokus, 200-Prozent-Zoom, kleinen Viewport und beide Scrollrichtungen prüfen. | Alle Funktionen bleiben erreichbar, Fokus ist sichtbar, Tabellen schneiden keine Aktionen ab und es entsteht keine Tastaturfalle. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A7 | Organisationsprovider | In der lokalen DDEV-Instanz den öffentlichen Organisations-V1-Snapshot und seine Rollenprojektion prüfen; zusätzlich fehlenden, inkompatiblen und fehlerhaften Providerzustand prüfen. | Nur ein gültiger Snapshot liefert Rollen. Fehlender oder ungültiger Provider bleibt ohne LocalBase-Fallback und erteilt keine Rechte. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## Zeitlich begrenzter Admin-Vollzugriff

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| B1 | Datenschutzrolle ohne Adminrolle | Als nichtadministratives Mitglied von `Datenschutzbeauftragte` die isolierte Steuerung öffnen, Historie lesen und einem aktuellen nativen Testadmin für eine Stunde Zugriff erteilen. | Steuerung und Historie sind ohne BQ-Fachdaten erreichbar; die CSRF-geschützte Freigabe wird genau einmal app-lokal protokolliert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B2 | Native Administration allein | Als nativer Admin ohne Datenschutzrolle Hinweis, Status-, Freigabe- und Widerrufspfad direkt aufrufen. | Es erscheint nur der sichere Hinweis ohne Direktlink; Steuerung und Mutation werden ohne Historienänderung verweigert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B3 | Kombinierte Rollen | Dasselbe Konto zugleich als nativen Admin und Mitglied von `Datenschutzbeauftragte` ohne aktive Freigabe öffnen; Hinweis und Tabellenbereich per Tastatur bedienen. | Der Direktlink erscheint, Fokus bleibt sichtbar und der horizontale Tabellenbereich erreichbar; der Link selbst erteilt noch keinen Vollzugriff. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B4 | Manipulierte Ziele und Dauer | Als gewöhnliches Konto sowie mit leerem, fremdem oder nichtadministrativem Ziel und mit mehr als 24 Stunden direkte Requests senden. | Jeder Request wird ohne Freigabe- oder Auditmutation abgewiesen. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B5 | CSRF und Wirksamkeitsende | Schreibrequest ohne gültigen Token senden; danach eine gültige Freigabe widerrufen, ablaufen lassen und dem Ziel den nativen Adminstatus entziehen. | CSRF-Fehler mutieren nichts; Widerruf, Ablauf und Rollenverlust beenden den fachlichen Vollzugriff sofort. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## Ergebnis

- Ergebnis:
- Abweichungen und reproduzierbare Schritte:
- Belege ohne Echtdaten:

## Bedienungsregression (Release-Gate)

Verbindliches Prinzip ab 2026-12-04: „Was funktioniert, darf bleiben“. Vor
jedem Release ist eine nachvollziehbare Auswirkungsanalyse des erlernten
Bedienablaufs zu dokumentieren; unbegründete Bedienungsregressionen oder
fehlende verpflichtende Nachweise blockieren die reguläre Freigabe. Details
stehen im lokalen Skill `work-in-nextcloud-app` (Abschnitt „UI and
accessibility contract“).

Dokumentierter Referenzstand bei Einführung (2026-12-04): kein freigegebener Tag vorhanden; Entwicklungsreferenzstand `b5a9546` (HEAD), Nextcloud 35.0.3 (lokale DDEV-Runtime) – als Entwicklungsstand, nicht als freigegeben, kennzeichnen.

Automatisierter semantischer Browser-Smoke (lokales DDEV, synthetischer Testnutzer `flz-smoke`, 2026-12-04, Stand `b5a9546`, Nextcloud 35.0.3, synthetische Daten, keine Pixelvergleiche): ACCESS-DENIED – HTTP 403 serverseitig korrekt (Smoke-Nutzer ohne Fachrecht); kein App-Inhalt sichtbar. Flow: `tests/js/browser-ddev-smoke.mjs` über `scripts/browser-ddev-smoke.sh` (Parent).

| Feld | Eintrag |
|---|---|
| Referenzstand (Release/Tag/Commit) | |
| Plattformversion (Nextcloud) | |
| Referenzstand freigegeben? | [ ] ja [ ] nein – dann eindeutig als Entwicklungsreferenzstand kennzeichnen, nicht als freigegeben ausgeben |
| Betroffene Rollen | |
| Betroffene Kernabläufe | |


Kernabläufe anhand stabiler semantischer Merkmale prüfen: notwendige Aktionen
auffindbar, Bezeichnungen und Reihenfolge nachvollziehbar, Navigation und
Kernabläufe erhalten, Berechtigungsgrenzen korrekt; bei relevanter Änderung
zusätzlich Tastatur/Fokus, responsive Ansicht, Fehlersituationen und fachliche
Standardwerte. Visuelle Vergleiche nur mit synthetischen Testdaten und nach
bewusster Prüfung. Ergebnis je Kernablauf dokumentieren (bestanden /
fehlgeschlagen / nicht geprüft / nicht betroffen mit Begründung); die
projektspezifischen Statusbegriffe dieses Formulars haben Vorrang.

| ID | Kernablauf | Geprüfte semantische Merkmale | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|
| R1 | A1: Start und Assets | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R2 | A2: Durchlauf und Curriculum-Snapshot | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R3 | A3: Kalenderquellen und Vorschlag | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R4 | A4: Interne und externe Dozentinnen | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R5 | A5: Veröffentlichung | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R6 | A6: Bedienbarkeit | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |

## DDEV-Abnahmelauf 2026-12-19 (maschinell prüfbarer Anteil)

Maschinell geprüft in diesem Lauf (DDEV `nextcloud-dev`, Nextcloud 35.0.3.2, `occ status`: maintenance false, needsDbUpgrade false):

- App ist enabled (`occ config:app:get flzbqplanung enabled` = yes).
- PHP-Suite `php tests/run.php`: OK. JS-Suite `node tests/run-js.mjs`: OK.
- Browser (headless Chrome, synthetischer Account `brwcheck`): `GET /index.php/apps/flzbqplanung/` → HTTP 200, App-Root vorhanden; keine JS-Konsolenfehler außer den umgebungsbedingten Theming-Favicon-500ern (appdata-Theming in DDEV nicht schreibbar) und fachlich erwarteten 403s (fehlende Berechtigung des synthetischen Accounts).

- Keine app-spezifischen DDEV-Smoke-Skripte vorhanden; Abdeckung über PHP-/JS-Suiten und Browser-Pass.


Manuelle Browser-Feinschritte (Tastatur/Fokus im Detail, reale Smartphone-Ansicht) bleiben außerhalb dieses Laufs und sind — soweit nicht oben als bestanden belegt — als „nicht geprüft“ zu werten.

---

## Automatisierte Abnahme (DDEV)

Die oben aufgeführten Fälle werden – soweit automatisierbar – per DDEV abgenommen:

```bash
# im Parent-Workspace (br-nextcloud-apps), alle Apps:
bash scripts/check-manual-acceptance-ddev.sh
# nur diese App:
bash scripts/check-manual-acceptance-ddev.sh flzbqplanung
```

App-spezifische Prüfschritte liegen in `tests/acceptance-ddev.cases.sh` dieser App
(`handle_case <ID> ...`, Rückgabe 0 = automatisiert bestanden, 2 = manuell).
Rein fachliche UI-/API-Flows (Anlegen/Bearbeiten/Löschen von Fachobjekten,
Berechtigungsworkflows mit mehreren Akteuren) bleiben manuelle Abnahmefälle;
der Lauf weist sie als „manuell ausstehend" aus und schlägt nur bei echten
Fehlern (FAIL) fehl. Synthetische Akzeptanz-Konten (`flz-accept-*`) werden
vor dem Lauf angelegt und danach entfernt.
