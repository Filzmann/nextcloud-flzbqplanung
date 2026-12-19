<?php

declare(strict_types=1);

use OCA\FlzBqPlanning\AppInfo\Application;

script(Application::APP_ID, 'shared/app-shell');
script(Application::APP_ID, 'shared/components');
script(Application::APP_ID, 'shared/overlay');
script(Application::APP_ID, 'admin-access');
// Z66: main.js/style.css mit Cache-Buster (?v=filemtime) laden — script()/style() liefern
// custom_apps-Assets ohne Version, ein gecachtes altes main.js lief sonst gegen das neue
// Template (z. B. Compose-RTE blieb leer, weil data-mail-compose-text nicht mehr existiert).
$flzAppPath = \OCP\Server::get(\OCP\App\IAppManager::class)->getAppPath(Application::APP_ID);
$flzMainJsV = @filemtime($flzAppPath . '/js/main.js') ?: '1';
$flzStyleV = @filemtime($flzAppPath . '/css/style.css') ?: '1';
$flzCspNonce = \OCP\Server::get(\OC\Security\CSP\ContentSecurityPolicyNonceManager::class)->getNonce();
if ($_['hasBqAccess'] ?? false) {
    script(Application::APP_ID, 'shared/tabs');
    script(Application::APP_ID, 'shared/ui');
    script(Application::APP_ID, 'color-swatches');
    ?><script nonce="<?php p($flzCspNonce); ?>" defer src="<?php p(link_to(Application::APP_ID, 'js/main.js') . '?v=' . $flzMainJsV); ?>"></script><?php
}
?><link rel="stylesheet" href="<?php p(link_to(Application::APP_ID, 'css/style.css') . '?v=' . $flzStyleV); ?>"><?php

$runs = is_array($_['runs'] ?? null) ? $_['runs'] : [];
$settings = is_array($_['settings'] ?? null) ? $_['settings'] : [];
// Vorlagen-Planer: Kurstag-Folge ab dem konfigurierten Start-Wochentag —
// workdayCount BUCHBARE Tage (Default 10), Sonntage (7) werden uebersprungen
// und als duenne Marker-Spalten OHNE day_index zwischen den Kurstagen gerendert.
// Kanonisch bleiben die Wochentag-Nummern Mo=1..So=7 (data-weekday der Drop-Zonen).
$planerStartWeekday = max(1, min(6, (int)($settings['startWeekday'] ?? 5)));
$planerWorkdayCount = max(1, min(30, (int)($settings['workdayCount'] ?? 10)));
// Z23: Deutsches Anzeigeformat tt.mm.jjjj (z. B. 17.12.2026) für alle sichtbaren
// Datums-Ausgaben. Reine Ziffern-Umstellung (locale-unabhängig, identisch zu
// de-DE); ISO (JJJJ-MM-TT) bleibt intern/technisch und in data-Attributen.
$flzDatumDe = static function (string $iso): string {
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2}))?/', trim($iso), $m)) {
        return $iso;
    }
    $out = $m[3] . '.' . $m[2] . '.' . $m[1];
    if (!empty($m[4])) {
        $out .= ' ' . $m[4] . ':' . $m[5];
    }
    return $out;
};
$planerWeekdays = [1 => 'Montag', 2 => 'Dienstag', 3 => 'Mittwoch', 4 => 'Donnerstag', 5 => 'Freitag', 6 => 'Samstag', 7 => 'Sonntag'];
$planerColumns = []; // list of ['weekday' => int, 'dayIndex' => ?int] — dayIndex null = Sonntag-Marker
$planerWd = $planerStartWeekday;
$planerIdx = 0;
while ($planerIdx < $planerWorkdayCount) {
    if ($planerWd === 7) {
        $planerColumns[] = ['weekday' => 7, 'dayIndex' => null]; // Sonntag zaehlt nicht als Kurstag
    } else {
        $planerIdx++;
        $planerColumns[] = ['weekday' => $planerWd, 'dayIndex' => $planerIdx];
    }
    $planerWd = $planerWd % 7 + 1;
}
// Grid-Spalten: Zeitachse (52px) + eine Spalte pro Kurstag (140px, Platz fuer sichtbaren Modultitel), Sonntag-Marker schmal (44px).
$planerGridColumns = '52px ' . implode(' ', array_map(
    static fn(array $col): string => $col['dayIndex'] === null ? '44px' : '140px',
    $planerColumns
));
$lecturers = is_array($_['lecturers'] ?? null) ? $_['lecturers'] : [];
// Z61: $_['teachingRequests'] wird im Template nicht mehr gerendert (Sektion „Externe Anfragen“ entfernt) — die Übersicht nutzt lecturerOverview
$capabilities = is_array($_['capabilities'] ?? null) ? $_['capabilities'] : ['admin' => false, 'planning' => false, 'teaching' => false, 'publishing' => false, 'pfkPool' => false];
$curriculumTemplate = is_array($_['curriculumTemplate'] ?? null) ? $_['curriculumTemplate'] : null;
$curriculumTemplates = is_array($_['curriculumTemplates'] ?? null) ? $_['curriculumTemplates'] : [];
// Z17: Vorlagen-Dropdown — gewaehlte Vorlage (GET ?template=key, serverseitig validiert)
$selectedTemplateKey = (string)($_['selectedTemplateKey'] ?? 'central');
$selectedTemplateMeta = ['version' => 0, 'moduleCount' => 0];
foreach ($curriculumTemplates as $templateEntry) {
    if ((string)($templateEntry['key'] ?? '') === $selectedTemplateKey) {
        $selectedTemplateMeta = ['version' => (int)($templateEntry['version'] ?? 0), 'moduleCount' => (int)($templateEntry['moduleCount'] ?? 0)];
        break;
    }
}
$curriculumTemplateModules = is_array($curriculumTemplate['modules'] ?? null) ? $curriculumTemplate['modules'] : [];
if ($curriculumTemplateModules === []) {
    $curriculumTemplateModules = [['moduleKey' => '', 'title' => '', 'minutes' => '']];
}
// Zentrale Tages-Uhrzeiten der Vorlage (ein Paar gilt fuer alle BQ-Tage Mo-Sa,
// Default 08:00-16:00) fuer Planer-Kopf und Zeitachse.
$planerDayTimes = [
    'start' => (string)($curriculumTemplate['dayTimes']['start'] ?? \OCA\FlzBqPlanning\Service\CurriculumTemplateService::DEFAULT_DAY_START),
    'end' => (string)($curriculumTemplate['dayTimes']['end'] ?? \OCA\FlzBqPlanning\Service\CurriculumTemplateService::DEFAULT_DAY_END),
];
// Zeitachse des Wochenplaners: sichtbarer Bereich aus den zentralen
// Tageszeiten ableiten (auf volle Stunden gerundet, clamp 06:00-22:00,
// Default 08:00-18:00).
$planerRangeStart = 8 * 60;
$planerRangeEnd = 18 * 60;
$planerDayStartMin = ((int)substr($planerDayTimes['start'], 0, 2)) * 60 + (int)substr($planerDayTimes['start'], 3, 2);
$planerDayEndMin = ((int)substr($planerDayTimes['end'], 0, 2)) * 60 + (int)substr($planerDayTimes['end'], 3, 2);
if ($planerDayEndMin > $planerDayStartMin) {
    $planerRangeStart = max(6 * 60, intdiv($planerDayStartMin, 60) * 60);
    $planerRangeEnd = min(22 * 60, (intdiv($planerDayEndMin, 60) + 1) * 60);
    if ($planerRangeEnd <= $planerRangeStart) {
        $planerRangeEnd = min(22 * 60, $planerRangeStart + 60);
    }
}
$planerPxPerMin = 1; // nur noch fuer die Drag&Drop-Mausposition -> Startzeit (nicht mehr fuer das Layout)
$planerHourTicks = [];
for ($planerHour = $planerRangeStart; $planerHour <= $planerRangeEnd; $planerHour += 60) {
    $planerHourTicks[] = $planerHour;
}
$planerHourTickCount = max(1, count($planerHourTicks));
$planerMinutesOf = static function (mixed $time): ?int {
    if (!is_string($time) || preg_match('/^(\d{2}):(\d{2})$/', $time, $mm) !== 1) {
        return null;
    }
    return ((int)$mm[1]) * 60 + (int)$mm[2];
};
$planerClockOf = static function (int $minutes): string {
    return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
};
$hasBqAccess = (bool)($_['hasBqAccess'] ?? false);
$hasRunAccess = (bool)($_['hasRunAccess'] ?? false);
$internalLecturers = array_values(array_filter($lecturers, static fn (array $lecturer): bool => ($lecturer['kind'] ?? '') === 'internal' && ($lecturer['active'] ?? false)));
$externalLecturers = array_values(array_filter($lecturers, static fn (array $lecturer): bool => ($lecturer['kind'] ?? '') === 'external' && ($lecturer['active'] ?? false)));
$lecturersById = [];
foreach ($lecturers as $lecturer) $lecturersById[(int)$lecturer['id']] = $lecturer;
// Z53: Übersicht pro Dozentin/PFK (geplant/angefragt/bestätigt) nach id
$lecturerOverviewById = [];
foreach ((is_array($_['lecturerOverview'] ?? null) ? $_['lecturerOverview'] : []) as $ovRow) {
    $lecturerOverviewById[(int)($ovRow['lecturer']['id'] ?? 0)] = $ovRow;
}
$lecturerLabel = static fn (array $lecturer): string => ($lecturer['kind'] ?? '') === 'internal'
    ? (string)($lecturer['nextcloudUid'] ?? '')
    : (string)($lecturer['displayName'] ?? '');
// Z45.2/Z46: Anzeige-Label der Dozentin eines Moduls — Marker 'lead' (Verantwortliche PFK),
// sonst Dozentin ueber lecturerId ODER Legacy-Freitext lecturerExternal
$moduleLecturerLabel = static function (array $module) use ($lecturersById, $lecturerLabel, $l): string {
    if (($module['lecturerMode'] ?? '') === 'lead') {
        // Z46: Run-Ebene loest den lead-Marker auf die Haupt-PFK auf (lecturerId gesetzt) —
        // dann deren Namen anzeigen; Vorlagen-Ebene (lecturerId null) zeigt den Sammel-Marker.
        $leadId = (int)($module['lecturerId'] ?? 0);
        if ($leadId > 0 && isset($lecturersById[$leadId])) {
            return $lecturerLabel($lecturersById[$leadId]);
        }
        return $l->t('Verantwortliche PFK');
    }
    $id = (int)($module['lecturerId'] ?? 0);
    if ($id > 0 && isset($lecturersById[$id])) {
        return $lecturerLabel($lecturersById[$id]);
    }
    $ext = trim((string)($module['lecturerExternal'] ?? ''));
    return $ext;
};
// Z45.2: id=>Label-Map fuer JS (Chip-Labels ohne Reload)
$lecturerLabelMap = [];
foreach ($lecturersById as $lid => $lecturer) { $lecturerLabelMap[(string)$lid] = $lecturerLabel($lecturer); }
$weekdayNames = [1 => $l->t('Montag'), 2 => $l->t('Dienstag'), 3 => $l->t('Mittwoch'), 4 => $l->t('Donnerstag'), 5 => $l->t('Freitag'), 6 => $l->t('Samstag')];
$statusNames = [
    'draft' => $l->t('Entwurf'),
    'published' => $l->t('Veröffentlicht'),
    'confirmed' => $l->t('Bestätigt'),
    'running' => $l->t('Laufend'),
    'completed' => $l->t('Abgeschlossen'),
    'cancelled' => $l->t('Abgesagt'),
];
// Z61: Status-Namen-Map der entfernten Sektion „Externe Anfragen“ entfernt
// Belegte Monate ("JJJJ-MM" aus dem Run-Startdatum) fuer die UI-Markierung der Vorschlaege.
$runsMonths = [];
foreach ($runs as $run) {
    $startsOn = (string)($run['startsOn'] ?? '');
    if (strlen($startsOn) >= 7) $runsMonths[substr($startsOn, 0, 7)] = true;
}
$runsMonthsJson = (string)json_encode(array_keys($runsMonths), JSON_UNESCAPED_UNICODE);
?>
<main id="flzbqplanung-app" class="bq-app flz-app-shell" aria-labelledby="bq-page-title" data-lecturer-labels='<?php p((string)json_encode($lecturerLabelMap)); ?>'>
<?php require __DIR__ . '/partials/frontend/hero.php'; ?>
    <?php if ($hasBqAccess): ?>
<?php require __DIR__ . '/partials/frontend/tabs.php'; ?>
<?php require __DIR__ . '/partials/frontend/panel-settings.php'; ?>
<?php require __DIR__ . '/partials/frontend/panel-runs.php'; ?>
<?php require __DIR__ . '/partials/frontend/panel-templates.php'; ?>
<?php require __DIR__ . '/partials/frontend/panel-lecturers.php'; ?>
    <?php endif; ?>

<?php require __DIR__ . '/partials/frontend/admin-access-overlay.php'; ?>
</main>
