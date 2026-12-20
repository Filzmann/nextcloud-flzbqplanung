# IBF-WP-Sync-Vertrag Version 1 — Verweis

Der kanonische Vertrag `ibf-wp-sync-v1` liegt seit v1.4 (IBF-Umzug nach `flzibf`) in:

**`flzibf/docs/ibf-wp-sync-v1.md`** (kanonische Ablage im Parent-Workspace
`br-nextcloud-apps`).

- Vertragsname: `ibf-wp-sync-v1` (Version 1, aktuell v1.4)
- v1.4 ändert die NC-Endpunkte auf `/apps/flzibf/api/ibf-sync/webhook|health`, die
  Tabellen auf `flzibf_*` und die AppConfig auf App `flzibf`; die Alt-Tabellen
  `flz_bq_ibf_*` werden hier per Drop-Migration (E1) entfernt.
- Diese Datei bleibt als stabiler Verweis erhalten; das WP-Repo
  (`projects/tagore`, `flz_ibf_anmeldung/docs/ibf-wp-sync-v1.md`) verweist per Name
  und Pfad auf die kanonische Ablage.
- Teilnehmerzahlen (Participant Counts) bezieht diese App ab v1.4 fail-closed über
  den Capability-Vertrag `ibf-participant-counts-v1` (Provider: flzibf).
