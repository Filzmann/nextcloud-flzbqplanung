<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use OCA\FlzBqPlanning\Service\LecturerOverviewService;

/**
 * Z55: Die Spalte „Geplant“ entfällt in der Dozentinnen-Übersicht —
 * der Status (geplant/angefragt/eingebucht) wird über die Zuordnungs-Spalte (Z54) abgebildet.
 * Keine toten Daten: der Service liefert kein planned-Feld mehr.
 */

TestRunner::test('Z55 Template: keine Geplant-Spalte (data-planned / Spaltenkopf) mehr im Dozentinnen-Panel', static function (): void {
    $template = (string)file_get_contents(__DIR__ . '/../templates/index.php');
    $panelStart = strpos($template, 'id="bq-panel-lecturers"');
    assertTrue($panelStart !== false, 'Z55: Dozentinnen-Panel fehlt');
    $panel = substr($template, $panelStart);
    assertTrue(!str_contains($panel, 'data-planned'), 'Z55: Spalte data-planned muss entfernt sein');
    // Spaltenkopf „Geplant“ darf nicht mehr als <th> auftauchen (das Zuordnungs-Select behält die Option "Geplant")
    assertTrue((bool)preg_match('/<th><\?php p\(\$l->t\(\'Geplant\'\)\); \?><\/th>/', $panel) === false, 'Z55: Geplant-Spaltenkopf (<th>) muss entfernt sein');
    // Angeforderte Nachbarn bleiben: Zuordnung (+ Status-Select). Z58: data-requested/data-confirmed
    // sind als eigene Spalten entfernt, leben aber im Info-Overlay weiter (keine toten Keys).
    foreach (['data-assignments', 'data-assignment-status'] as $marker) {
        assertTrue(str_contains($panel, $marker), "Z55: {$marker} muss erhalten bleiben");
    }
    assertTrue(str_contains($panel, '$ov[\'requested\']') && str_contains($panel, '$ov[\'confirmed\']'), 'Z55/Z58: requested/confirmed bleiben im Info-Overlay konsumiert');
});

TestRunner::test('Z55 LecturerOverviewService liefert kein planned-Feld mehr (keine toten Daten)', static function (): void {
    $service = new LecturerOverviewService();
    $lecturers = [
        ['id' => 2, 'kind' => 'external', 'nextcloudUid' => null, 'displayName' => 'Hans Matschuka', 'email' => 'hama@hama.de', 'active' => true],
    ];
    $runs = [
        ['id' => 29, 'label' => 'BQ 2027-01', 'leadLecturerId' => 1, 'modules' => [['id' => 501, 'lecturerId' => 2, 'lecturerMode' => 'none']]],
    ];
    $requests = [
        ['id' => 7, 'moduleId' => null, 'runId' => 29, 'lecturerId' => 2, 'status' => 'confirmed', 'comment' => null, 'version' => 1],
    ];
    $overview = $service->build($lecturers, $runs, $requests);
    assertSame(1, count($overview));
    assertTrue(!array_key_exists('planned', $overview[0]), 'Z55: overview row darf kein planned-Feld enthalten');
    assertSame([], $overview[0]['requested']);
    assertSame(['BQ 2027-01'], $overview[0]['confirmed'], 'Z55: confirmed bleibt abgebildet');
    assertSame(1, count($overview[0]['assignments']), 'Z55: assignments bleiben abgebildet');
});
