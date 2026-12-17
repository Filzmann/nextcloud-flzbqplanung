# Roadmap – Filzmann BQ-Planer

Diese Datei enthält ausschließlich offene Arbeit, zurückgestellte Vorhaben
und Freigabegates. Der aktuelle Funktionsumfang steht in `README.md`,
erledigte Änderungen in `CHANGELOG.md` und geltende Architektur in
`docs/architecture.md`.

## Nächste freigabepflichtige Pakete

1. Optionalen, fehlertoleranten Versandkanal für externe Anfragen erst nach
   ausdrücklicher anbieterbezogener Datenschutzfreigabe ergänzen; der aktuelle
   Workflow erfasst ausschließlich den Kommunikationsstatus.
2. Anwesenheitsrolle erst zusammen mit den fachlichen Anwesenheitsfunktionen
   aktivieren.
3. Optionaler Recruitment-Consumervertrag für terminlich vollständige BQs;
   kein direkter Zugriff und keine automatische Eignungsentscheidung.
4. Datenschutzumfang vervollständigen:
   - Interne PFKs und Bearbeitende bleiben typisierte Nextcloud-UIDs.
   - Externe Dozentinnen verwenden eine app-eigene stabile ID, Name und nur
     die für Anfragen notwendigen Kontaktdaten.
   - Bewerberinnen dürfen später nur über eine stabile
     Recruitment-Referenz, niemals über Akteninhalte übernommen werden.
   - Externe Profile und Anfragen nach der beschlossenen Zwölfmonatsregel
     app-lokal löschen und Personenreferenzen aus erforderlichen historischen
     Curriculumstrukturen entfernen; interne PFK- und Bearbeitungsbezüge
     benötigen noch eine eigene Aufbewahrungsentscheidung.
   - Provider-, Rechte-, Negativ-, Sperr-, Restore- und Grenztests ergänzen.
     Bis zu diesem Ausführungsnachweis gibt es keine automatische Löschung.
5. Bundle-Freigabe erst nach grünen Release-, Datenschutz-, Rechte-,
   Integrations- und Staging-Nachweisen erteilen.
6. Den öffentlichen Organisations-V1-Consumer in Nextcloud mit installiertem,
   deaktiviertem, entferntem und erneut installiertem `flz_organization`
   prüfen. Nur ein aktiver, kompatibler und gültiger Snapshot darf
   Organigrammrollen auf Nextcloud-Gruppen projizieren; alle anderen Zustände
   müssen ohne Rechtegewinn sichtbar fail-closed bleiben.

## Marktanalyse 2026-12-06 (Quelle: Parent docs/market-analysis/, siehe roadmap-empfehlungen.md, produkte/flzbqplanung.md, review-2026-12-06.md)

### MKT-BQ-01 – Zurückstellung bis PRIVACY-Gates gelöst

- Aufgabe: Zurückgestellt bis die PRIVACY-Gates gelöst sind (PRIVACY.md: 12-Monats-Löschung ohne automatische Ausführung, externer Subject-Vertrag offen); keine Aufnahme in Full-Suite-/Einzelprodukt-Bundles vorher.
- Begründung: `docs/market-analysis/roadmap-empfehlungen.md` §1 stuft flzbqplanung als „zurückstellen bis Privacy-Gates (PRIVACY.md) gelöst und Bundles aktiviert" ein; `docs/market-analysis/produkte/flzbqplanung.md` verweist auf PRIVACY.md:33-44 („nicht releasefähig") und die deaktivierten Bundle-Flags.
- Status: zurückgestellt
- Gate: Freigabe Simon

### MKT-BQ-02 – ZM-07-Vertrag dokumentieren

- Aufgabe: Den ZM-07-Vertrag dokumentieren: `ApplicationHiredEvent` von flzrecruitment landet in `bq_hiring_event_inbox`, read-only, kein Rückkanal.
- Begründung: `docs/market-analysis/produkte/flzbqplanung.md` empfiehlt, die ZM-07-Inbox als einseitigen Minimalvertrag (nur Vorgangskennungen, kein Rückkanal) beizubehalten und zu dokumentieren.
- Status: dokumentiert 2026-12-06 in `docs/architecture.md` (Abschnitt „Verträge“, ZM-07-Minimal-Vertrag).
