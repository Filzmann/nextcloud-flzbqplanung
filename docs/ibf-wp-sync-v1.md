# IBF-WP-Sync-Vertrag Version 1

Kanonischer Vertrag für den bidirektionalen Sync zwischen dem WordPress-Plugin
`flz_ibf_anmeldung` (IBF-Fortbildungen, Quelle der öffentlichen Anmeldung) und der
Nextcloud-App `flzbqplanung` (BQ-Planer, kanonisch für IBF-Planungsdaten inkl.
personenbezogener Anmeldedaten).

- Vertragsname: `ibf-wp-sync-v1` (Version 1)
- Kanonische Ablage: dieses Dokument in `flzbqplanung/docs/ibf-wp-sync-v1.md`
- Referenz im WP-Repo: `flz_ibf_anmeldung/docs/ibf-wp-sync-v1.md` verweist per Name
  und Pfad auf dieses Dokument (keine zweite inhaltliche Kopie).
- Status: freigegeben durch Simon (fachliche Planung + Umsetzung autorisiert).

## 1. Rollen und Datenhoheit

| Seite | Rolle |
|---|---|
| WordPress (`flz_ibf_anmeldung`) | Stammdatenquelle für Fortbildungen, öffentliches Anmeldeformular. Sobald die Kopplung aktiv ist: nur noch pseudonyme Referenzen (WP-IDs) für personenbezogene Anmeldedaten. |
| Nextcloud (`flzbqplanung`) | Kanonische Ablage für Fortbildungs-Stammdaten und Anmeldungen inkl. personenbezogener Daten nach quittierter Übernahme (ACK). |

Bidirektional, voll: Stammdaten + Anmeldungen + Status. Konflikte pro Feld per
Zeitstempel: Last-Write-Wins (LWW) anhand `updated_at` des jeweiligen Events.

## 2. Transport und Ereignisse

Ereignisgesteuerte, signierte Webhooks (WP→NC) plus Rückkanal (NC→WP), und ein
maliger initialer Vollabgleich (`sync.initial`) beim Go-Live.

- Retries: best effort. Duplikate werden idempotent über Fremdschlüssel verworfen.
- Fehlversuche werden nur geloggt (kein Dead-Letter-Queue).
- Transport: HTTPS, JSON (`Content-Type: application/json`).

### 2.1 Event-Typen

| Event | Richtung | Auslöser |
|---|---|---|
| `fortbildung.created` | WP→NC, NC→WP | Fortbildung neu angelegt |
| `fortbildung.updated` | WP→NC, NC→WP | Stammdaten/Termine geändert |
| `fortbildung.deleted` | WP→NC, NC→WP | Fortbildung gelöscht |
| `anmeldung.created` | WP→NC, NC→WP | Anmeldung neu |
| `anmeldung.updated` | WP→NC, NC→WP | Status/Notiz/Zusatzfelder geändert |
| `anmeldung.deleted` | WP→NC, NC→WP | Anmeldung gelöscht |
| `sync.initial` | WP→NC (Push) oder NC→WP (Pull des Vollabzugs) | Go-Live; idempotent |
| `sync.ack` | NC→WP | Quittierung der Übernahme personenbezogener Daten (löst Pseudonymisierung in WP aus) |

### 2.2 Gemeinsamer Envelope

Jedes Event wird als JSON-Objekt gesendet:

```json
{
  "contract": "ibf-wp-sync-v1",
  "event": "anmeldung.updated",
  "event_id": "uuid-v4",
  "occurred_at": "2026-12-17T10:15:30+00:00",
  "source": "wp" | "nc",
  "payload": { ... eventspezifisch ... }
}
```

- `contract`: immer `ibf-wp-sync-v1`.
- `event_id`: UUIDv4, dient der Idempotenz-Erkennung (Duplikate werden verworfen).
- `occurred_at`: ISO-8601 mit Zeitzone; wird für LWW pro Feld herangezogen.
- `source`: `wp` oder `nc` — verhindert Echo-Schleifen (eine Seite verarbeitet nur Events der Gegenseite).

## 3. Signatur (HMAC) — verbindlich für beide Richtungen

- Algorithmus: HMAC-SHA256 über die kanonische Zeichenkette
  `"{timestamp}.{body}"` (Timestamp + Punkt + exakter Request-Body).
- Header:
  - `X-FLZ-Sync-Timestamp`: Unix-Sekunden (UTC), Zeichenkette.
  - `X-FLZ-Sync-Signature`: `sha256=` + hex(HMAC-SHA256(secret, `"{timestamp}.{body}"`)).
- Replay-Schutz: Das empfangende System akzeptiert nur Requests, deren
  `|now - timestamp| <= 300` Sekunden (Replay-Fenster 5 Minuten). Ältere oder
  zukünftige Requests werden mit Fehlercode `signature_expired` abgelehnt.
- Vergleich der Signatur in konstanter Zeit (`hash_equals`).
- Shared Secret je Umgebung: in WP als Konstante in `wp-config.php`
  (`FLZ_IBF_SYNC_SECRET`) oder Option `flz_ibf_sync_secret`; in NC in der
  AppConfig (`ibf_sync_secret`). Niemals im Repository, niemals in Logs.
- Maschinen-Schnittstellen sind ausschließlich über diese Signatur geschützt
  (kein Session-/Cookie-Auth; in WP als Nonce-Alternative dokumentiert).

## 4. Payload-Schemas

### 4.1 Fortbildung (Stammdaten + Terminblöcke)

```json
{
  "wp_post_id": 123,
  "title": "Umgang mit Demenz",
  "zielgruppe": "Pflegefachkräfte",
  "ort": "Raum 4",
  "kapazitaet": 12,
  "anmeldeschluss": "2026-12-20",
  "sichtbar": true,
  "felder": [{"key": "rollstuhl", "label": "Rollstuhl?", "type": "checkbox"}],
  "termine": [
    {"datum": "2026-12-21", "beginn": "09:00", "ende": "16:30"},
    {"datum": "2026-12-22", "beginn": "09:00", "ende": "12:30"}
  ],
  "updated_at": "2026-12-17T10:15:30+00:00"
}
```

- `wp_post_id`: Fremdschlüssel (eindeutig in NC).
- Mehrtägige Fortbildungen sind diskrete Terminblöcke (`datum` JJJJ-MM-TT,
  `beginn`/`ende` HH:MM, pro Block eigene Länge). Bestehende Einzeltermine
  (`_flz_ibf_datum` + `_flz_ibf_uhrzeit`) werden additiv/idempotent in einen
  Terminblock migriert.
- Anmeldung, Kapazität und Anmeldeschluss gelten pro Fortbildung (Status quo).
- `felder`: Definition der Zusatzfelder (`key`, `label`, `type` ∈ `text|checkbox|select` mit `options`).

### 4.2 Anmeldung (inkl. personenbezogener Daten)

```json
{
  "wp_anmeldung_id": 456,
  "wp_post_id": 123,
  "name": "Erika Mustermann",
  "email": "erika@example.invalid",
  "status": "angemeldet",
  "felder": {"rollstuhl": true},
  "notiz": "interner Vermerk",
  "created_at": "2026-12-17T10:15:30+00:00",
  "updated_at": "2026-12-17T10:15:30+00:00"
}
```

- `wp_anmeldung_id`, `wp_post_id`: Fremdschlüssel (eindeutig in NC).
- Personenbezogene Daten (Name, E-Mail, Zusatzfelder, Notiz) liegen in NC.

### 4.3 `sync.initial`

Payload: `{ "fortbildungen": [ ...4.1... ], "anmeldungen": [ ...4.2... ] }`.
Idempotent: Fremdschlüssel + `event_id` verwerfen Duplikate.

### 4.4 `sync.ack`

Payload: `{ "wp_anmeldung_id": 456, "received_at": "..." }` — NC quittiert die
 Übernahme; WP pseudonymisiert daraufhin die personenbezogenen Felder der
 Anmeldung (siehe §7).

## 5. Statusmodell-Mapping

WP-Status ↔ NC-Status (identische Werte, 1:1):

| WP (`_flz_ibf_status`) | NC (`flz_bq_ibf_anmeldungen.status`) | Bedeutung |
|---|---|---|
| `angemeldet` | `angemeldet` | neu eingegangen |
| `bestaetigt` | `bestaetigt` | Teilnahme bestätigt |
| `warteliste` | `warteliste` | Warteliste |
| `abgemeldet` | `abgemeldet` | abgemeldet |
| `krank` | `krank` | krankheitsbedingt abwesend |

Unbekannte Status werden mit Fehlercode `invalid_status` abgelehnt.

## 6. HTTP-Endpunkte

### 6.1 WP→NC Webhook (NC-seitig)

- `POST /index.php/apps/flzbqplanung/api/ibf-sync/webhook`
  Nimmt alle Events außer `sync.ack` entgegen. `NoCSRFRequired` **nur** mit dieser
  dokumentierten Begründung: Maschinen-Endpunkt ohne Session; Authentifizierung
  ausschließlich über HMAC-Signatur (§3) + serverseitige Rechteprüfung
  (deny by default). Alle anderen Schreibrouten der App bleiben CSRF-geschützt.
- `POST /index.php/apps/flzbqplanung/api/ibf-sync/health`
  Signierter Healthcheck (WP prüft damit die NC-Erreichbarkeit; Schwelle 5 Minuten).
  **POST** — siehe §13 (v1.3, Doku-Korrektur; die Implementierung nutzt von Beginn
  an POST: Route `ibfWebhook#health` mit `verb => POST`, WP-Client `wp_remote_post`).

### 6.2 NC→WP Webhook (WP-seitig)

- `POST /wp-json/flz-ibf/v1/sync/event`
  Nimmt `fortbildung.*`, `anmeldung.*` und `sync.ack` von NC entgegen.
  `permission_callback` verifiziert die HMAC-Signatur (Nonce-Alternative für
  Maschinen-Clients, dokumentiert im WP-Repo).
- `GET /wp-json/flz-ibf/v1/sync/full`
  Signierter Vollabzug aller Fortbildungen + Anmeldungen für `sync.initial`
  (Pull durch NC).
- `GET /wp-json/flz-ibf/v1/sync/health`
  Signierter Healthcheck (NC prüft WP-Erreichbarkeit).

## 7. Datenminimierung und Aufbewahrung (DSGVO)

- Sobald die Kopplung aktiv ist, wandern personenbezogene Anmeldedaten nach
  quittierter Übernahme (`sync.ack`) zu NC; WP hält nur noch eine pseudonyme
  Referenz (WP-IDs, Status, Zeitstempel — Name/E-Mail/Zusatzfelder/Notiz werden
  in WP geleert/gelöscht und der Vorgang protokolliert).
- Bei NC-Ausfall schließt sich das öffentliche Anmeldeformular in WP automatisch
  (Healthcheck nicht bestanden seit > 5 Minuten) und öffnet automatisch wieder,
  sobald der Healthcheck bestanden ist.
- Maximale Pufferfrist für personenbezogene Daten in WP bei Ausfall: 30 Tage ab
  Übernahmeversuch; danach Löschung mit Logeintrag. Unbegrenzte Aufbewahrung ist
  unzulässig.
- Art. 15 (Auskunft) für Anmeldedaten über den NC-Privacy-Provider der App
  `flzbqplanung` (Subject-Typ `ibf-anmeldung`, Kennung = E-Mail-Adresse).
  WP-Privacy-Exporter/Eraser liefern im Koppelungsmodus nur noch die Referenz.

## 8. Fehlercodes

| Code | HTTP | Bedeutung |
|---|---|---|
| `invalid_signature` | 401 | Signatur ungültig/manipuliert/falsches Secret |
| `signature_expired` | 401 | Timestamp außerhalb des Replay-Fensters |
| `invalid_contract` | 400 | `contract` ≠ `ibf-wp-sync-v1` |
| `unknown_event` | 400 | Event-Typ unbekannt |
| `invalid_payload` | 422 | Schema-/Pflichtfeldfehler |
| `invalid_status` | 422 | Status nicht im Mapping (§5) |
| `unknown_reference` | 404 | Fremdschlüssel unbekannt (bei update/delete) |
| `duplicate_event` | 200 | `event_id` bereits verarbeitet — idempotent verworfen, Erfolg |

Erfolg: `200` mit `{ "ok": true }`. Duplikate und ACKs sind idempotent.

## 9. Idempotenz-Regeln

- NC: `flz_bq_ibf_fortbildungen.wp_post_id` und
  `flz_bq_ibf_anmeldungen.wp_anmeldung_id` sind unique Fremdschlüssel; Upsert
  über diese Schlüssel (INSERT … ON DUPLICATE KEY / select-then-write).
- `flz_bq_ibf_sync_state` protokolliert jeden verarbeiteten `event_id`
  (unique); doppelte Events werden vor der Verarbeitung verworfen.
- LWW pro Feld: Ein Event überschreibt ein Feld nur, wenn sein `occurred_at`
  neuer ist als der gespeicherte `updated_at`-Wert des Datensatzes.

## 11. Additive Erweiterungen (v1.1 — Vertragsname bleibt `ibf-wp-sync-v1`)

Alle folgenden Erweiterungen sind additiv; bestehende Felder und Events bleiben
unverändert gültig.

- **Kurzbeschreibung:** Fortbildungs-Payload (§4.1) erhält das optionale Feld
  `kurzbeschreibung` (String). Mapping: WP `post_content` ↔ NC
  `flz_bq_ibf_fortbildungen.kurzbeschreibung` (NC-Spalte via Migration
  `Version000006`, TEXT, Default `''`). WP→NC bei jedem Fortbildungs-Event;
  NC→WP setzt `post_content`. Der Wert ist **HTML aus einem Rich-Text-Feld**
  (RTE, contenteditable-Fallback ohne Text-App): NC sanitizt serverseitig vor
  Persistenz und vor dem Rückkanal per Allowlist (`IbfHtmlSanitizer`: nur
  p/br/b/strong/i/em/u/s/ul/ol/li/a/h1-h3/blockquote/code/pre, nur `a[href]`
  mit http/https/mailto; script/style/on*/javascript: werden entfernt), WP
  filtert `post_content` zusätzlich mit `wp_kses_post`. Nie ungefiltertes HTML
  persistieren.
- **NC-seitig erzeugte Fortbildungen:** Legt NC eine Fortbildung an (POST
  `/api/ibf/fortbildungen`), vergeben NC **reservierte negative `wp_post_id`**
  (-1, -2, …) als Platzhalter und senden `fortbildung.created` mit diesem
  Platzhalter an WP. WP legt den Post mit einer echten positiven ID an, merkt
  sich den Platzhalter als Post-Meta `_flz_ibf_nc_ref` und antwortet `200` mit
  `{ "ok": true, "wp_post_id": <echte ID> }`; NC migriert daraufhin seinen
  Datensatz auf die echte ID (UPDATE des Fremdschlüssels). Ist WP nicht
  erreichbar, bleibt der negative Platzhalter bestehen (best effort, Retry bei
  nächstem Event/Pull).
- **Echo-Unterdrückung:** Wendet eine Seite ein Event der Gegenseite lokal an,
  darf sie dabei kein Ereignis zurücksenden (WP: `Flz_Ibf_Sync::$suppress_dispatch`).
- **UI-Rückmeldung Vollabgleich:** NC antwortet auf `POST /api/ibf/sync/pull`
  mit `{ ok, code, fortbildungen, anmeldungen }` (Anzahlen), WP meldet das
  Erstsync-Ergebnis als Admin-Notice mit Anzahlen.

## 12. Additive Erweiterungen (v1.2 — Vertragsname bleibt `ibf-wp-sync-v1`)

Alle folgenden Erweiterungen sind additiv; bestehende Felder und Events bleiben
unverändert gültig.

- **Kategorie und Farbe der Fortbildung:** Fortbildungs-Payload (§4.1) erhält die
  optionalen Felder `kategorie` (String, max. 128 Zeichen, ohne HTML-Tags) und
  `farbe` (String, nur `#RRGGBB` in Großbuchstaben oder leer `""`).
  Mapping: WP Post-Meta `_flz_ibf_kategorie` / `_flz_ibf_farbe` ↔ NC
  `flz_bq_ibf_fortbildungen.kategorie` / `.farbe` (NC-Spalten via Migration
  `Version000008`, VARCHAR, Default `''`). Beide Felder sind in **beide
  Richtungen** Bestandteil von `fortbildung.created` / `fortbildung.updated`
  (und damit auch von `sync.initial`); LWW-Regel pro Feld wie üblich über den
  Gesamtdatensatz-Zeitstempel des Events. Sanitizing serverseitig auf beiden
  Seiten: NC `IbfSyncService::sanitizeKategorie` (strip_tags, mb_substr 128) /
  `sanitizeFarbe` (Regex `^#[0-9a-fA-F]{6}$` → Uppercase, sonst `''`);
  WP analog in `Flz_Ibf_Store::save_fortbildung`. Ungültige Farbe wird zu `''`
  (nie ungeprüft persistieren). Die Felder sind in WP im Admin-Metabox
  editierbar und in der NC-IBF-Übersicht als Kategorie-Chip mit Farbfeld
  sichtbar.

## 13. Dokumentationskorrektur (v1.3 — Vertragsname bleibt `ibf-wp-sync-v1`)

Reine Doku-Korrektur, keine Vertragsänderung: §6.1 nannte den NC-seitigen
Healthcheck fälschlich als `GET`. Die Implementierung nutzt von Beginn an
**POST** (`ibfWebhook#health`, `verb => 'POST'` in `appinfo/routes.php`;
WP-seitig `Flz_Ibf_Sync_Client::healthcheck()` via `wp_remote_post` mit
`method => 'POST'` und signiertem Body). §6.1 ist entsprechend korrigiert.
Alle übrigen Festlegungen (Signatur, Schwelle 5 Minuten, deny by default)
bleiben unverändert.

## 10. Umgebungen

Vorerst nur lokale DDEV-Instanzen (NC: `nextcloud-dev.ddev.site`, WP: DDEV unter
`projects/tagore` bzw. `tagore-local`). Später zusätzlich WP-Staging auf
`simonbeyer.de` — dafür nur generische, umgebungsneutrale Konfiguration
(Secret/URL als Konstante/Option bzw. AppConfig, nie hartkodiert).
