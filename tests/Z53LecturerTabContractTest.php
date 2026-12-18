<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use OCA\FlzBqPlanning\Service\LecturerOverviewService;

// Z53: Tab „Dozentinnen“ — keine Zuordnungstabelle mehr; Übersicht aller
// Dozentinnen (externe inkl. hausinterne + interne PFKs) mit BQ-Status pro Eintrag
// (geplant / angefragt / bestätigt, jeweils mit BQ-Labels).

TestRunner::test('Z53.1: Template — Zuordnungstabelle (bq-lecturer-assignments) ist entfernt', static function (): void {
    $template = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
    assertTrue(!str_contains($template, 'bq-lecturer-assignments'), 'Z53: Zuordnungstabelle noch im Template');
    assertTrue(!str_contains($template, 'Dozentinnen-Zuordnungen'), 'Z53: Überschrift „Dozentinnen-Zuordnungen“ noch im Template');
});

TestRunner::test('Z53.2: Template — Dozentinnenpool listet alle Dozentinnen mit Statusspalten Geplant/Angefragt/Bestätigt', static function (): void {
    $template = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
    assertTrue(str_contains($template, "lecturerOverview"), 'Z53: Template erwartet lecturerOverview-Daten');
    assertTrue((bool)preg_match("/\\\$l->t\('Geplant'\)/", $template), 'Z53: Spalte „Geplant“ fehlt');
    assertTrue((bool)preg_match("/\\\$l->t\('Angefragt'\)/", $template), 'Z53: Spalte „Angefragt“ fehlt');
    assertTrue((bool)preg_match("/\\\$l->t\('Bestätigt'\)/", $template), 'Z53: Spalte „Bestätigt“ fehlt');
    assertTrue((bool)preg_match('/data-lecturer-overview/', $template), 'Z53: Übersicht trägt data-lecturer-overview');
    // Typ-Kennzeichen: hausintern für externe Dozentinnen mit Nextcloud-Konto
    assertTrue(str_contains($template, 'hausintern'), 'Z53: Kennzeichen „hausintern“ fehlt');
});

TestRunner::test('Z53.3: LecturerOverviewService — Aggregation angefragt/bestätigt pro Dozentin korrekt (Z55: ohne geplant)', static function (): void {
    $service = new LecturerOverviewService();
    $lecturers = [
        ['id' => 1, 'kind' => 'internal', 'nextcloudUid' => 'flz-demo-pfk-a', 'displayName' => null, 'email' => null, 'active' => true, 'version' => 1],
        ['id' => 2, 'kind' => 'external', 'nextcloudUid' => null, 'displayName' => 'Hans Matschuka', 'email' => 'hans@example.org', 'active' => true, 'version' => 1],
        ['id' => 3, 'kind' => 'external', 'nextcloudUid' => 'datenschutz', 'displayName' => 'Datenschutzbeauftragte', 'email' => 'ds@example.org', 'active' => true, 'version' => 1],
    ];
    $runs = [
        ['id' => 16, 'label' => 'BQ 2026-11', 'leadLecturerId' => 1, 'modules' => [
            ['id' => 101, 'lecturerId' => 1, 'lecturerMode' => 'lead', 'title' => 'Modul A'],
            ['id' => 102, 'lecturerId' => 2, 'lecturerMode' => 'external', 'title' => 'Modul B'],
        ]],
        ['id' => 17, 'label' => 'BQ 2027-03', 'leadLecturerId' => null, 'modules' => [
            ['id' => 103, 'lecturerId' => null, 'lecturerMode' => 'lead', 'title' => 'Modul C'],
            ['id' => 104, 'lecturerId' => 2, 'lecturerMode' => 'external', 'title' => 'Modul D'],
        ]],
    ];
    $requests = [
        ['id' => 1, 'moduleId' => 102, 'lecturerId' => 2, 'status' => 'requested', 'version' => 1],
        ['id' => 2, 'moduleId' => 104, 'lecturerId' => 2, 'status' => 'confirmed', 'version' => 1],
        ['id' => 3, 'moduleId' => 101, 'lecturerId' => 3, 'status' => 'requested', 'version' => 1],
    ];
    $overview = $service->build($lecturers, $runs, $requests);
    assertSame(3, count($overview), 'Z53: Übersicht hat einen Eintrag pro Dozentin');
    $byId = [];
    foreach ($overview as $row) { $byId[(int)$row['lecturer']['id']] = $row; }
    // Z55: kein planned-Feld mehr — Modul-/lead-Zuordnungen sind über die Zuordnungs-Spalte (Z54) sichtbar
    assertTrue(!array_key_exists('planned', $byId[1]), 'Z55: PFK 1 hat kein planned-Feld mehr');
    assertSame([], $byId[1]['requested'], 'Z53: PFK 1 keine Anfragen');
    assertSame(['BQ 2026-11'], $byId[2]['requested'], 'Z53: Extern 2 angefragt in BQ 2026-11');
    assertSame(['BQ 2027-03'], $byId[2]['confirmed'], 'Z53: Extern 2 bestätigt in BQ 2027-03');
    assertSame(['BQ 2026-11'], $byId[3]['requested'], 'Z53: Hausinterne 3 angefragt in BQ 2026-11');
    assertTrue($byId[3]['hausintern'], 'Z53: externe Dozentin mit Nextcloud-UID = hausintern');
    assertTrue(!$byId[2]['hausintern'], 'Z53: externe Dozentin ohne Nextcloud-UID nicht hausintern');
});

TestRunner::test('Z53.4: PageController liefert lecturerOverview an das Template', static function (): void {
    $src = (string)file_get_contents(dirname(__DIR__) . '/lib/Controller/PageController.php');
    assertTrue(str_contains($src, "'lecturerOverview'"), 'Z53: PageController übergibt lecturerOverview fehlt');
    assertTrue((bool)preg_match('/LecturerOverviewService/', $src), 'Z53: PageController nutzt LecturerOverviewService');
});

TestRunner::test('Z53.5: l10n — Keys Geplant/Hausintern/Extern (hausintern) in de+en vorhanden', static function (): void {
    foreach (['de', 'en'] as $locale) {
        $catalog = json_decode((string)file_get_contents(dirname(__DIR__) . "/l10n/{$locale}.json"), true, 512, JSON_THROW_ON_ERROR)['translations'];
        foreach (['Geplant', 'Hausintern', 'Extern (hausintern)', 'Interne PFK', 'Extern'] as $key) {
            assertTrue(array_key_exists($key, $catalog), "Z53: l10n/{$locale}.json fehlt Key „{$key}“");
        }
    }
});
