<?php

declare(strict_types=1);

use OCA\FlzBqPlanning\AppInfo\Application;

script(Application::APP_ID, 'shared/overlay');
script(Application::APP_ID, 'admin-access');
if ($_['hasBqAccess'] ?? false) {
    script(Application::APP_ID, 'shared/tabs');
    script(Application::APP_ID, 'shared/ui');
    script(Application::APP_ID, 'color-swatches');
    script(Application::APP_ID, 'main');
    script(Application::APP_ID, 'ibf');
}
style(Application::APP_ID, 'style');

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
$teachingRequests = is_array($_['teachingRequests'] ?? null) ? $_['teachingRequests'] : [];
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
$ibfFortbildungen = is_array($_['ibfFortbildungen'] ?? null) ? $_['ibfFortbildungen'] : [];
$ibfStatusLabels = [
    'angemeldet' => $l->t('angemeldet'),
    'bestaetigt' => $l->t('bestätigt'),
    'warteliste' => $l->t('Warteliste'),
    'abgemeldet' => $l->t('abgemeldet'),
    'krank' => $l->t('krank'),
];
$internalLecturers = array_values(array_filter($lecturers, static fn (array $lecturer): bool => ($lecturer['kind'] ?? '') === 'internal' && ($lecturer['active'] ?? false)));
$externalLecturers = array_values(array_filter($lecturers, static fn (array $lecturer): bool => ($lecturer['kind'] ?? '') === 'external' && ($lecturer['active'] ?? false)));
$lecturersById = [];
foreach ($lecturers as $lecturer) $lecturersById[(int)$lecturer['id']] = $lecturer;
$moduleLabels = [];
foreach ($runs as $run) {
    foreach (($run['modules'] ?? []) as $module) $moduleLabels[(int)$module['id']] = (string)$run['label'] . ' · ' . (string)$module['title'];
}
$lecturerLabel = static fn (array $lecturer): string => ($lecturer['kind'] ?? '') === 'internal'
    ? (string)($lecturer['nextcloudUid'] ?? '')
    : (string)($lecturer['displayName'] ?? '');
$weekdayNames = [1 => $l->t('Montag'), 2 => $l->t('Dienstag'), 3 => $l->t('Mittwoch'), 4 => $l->t('Donnerstag'), 5 => $l->t('Freitag'), 6 => $l->t('Samstag')];
$statusNames = [
    'draft' => $l->t('Entwurf'),
    'published' => $l->t('Veröffentlicht'),
    'confirmed' => $l->t('Bestätigt'),
    'running' => $l->t('Laufend'),
    'completed' => $l->t('Abgeschlossen'),
    'cancelled' => $l->t('Abgesagt'),
];
$requestStatusNames = ['requested' => $l->t('Angefragt'), 'confirmed' => $l->t('Zugesagt'), 'declined' => $l->t('Abgelehnt'), 'cancelled' => $l->t('Abgesagt')];
// Belegte Monate ("JJJJ-MM" aus dem Run-Startdatum) fuer die UI-Markierung der Vorschlaege.
$runsMonths = [];
foreach ($runs as $run) {
    $startsOn = (string)($run['startsOn'] ?? '');
    if (strlen($startsOn) >= 7) $runsMonths[substr($startsOn, 0, 7)] = true;
}
$runsMonthsJson = (string)json_encode(array_keys($runsMonths), JSON_UNESCAPED_UNICODE);
?>
<main id="flzbqplanung-app" class="bq-app" aria-labelledby="bq-page-title">
    <div class="orgsuite-host" data-orgsuite data-suite="flz" data-current-app="flzbqplanung"></div>
    <header class="bq-hero">
        <p class="bq-eyebrow">Basisqualifizierung</p>
        <div class="bq-title-row"><h1 id="bq-page-title">BQ-Planer</h1><?php if ($_['showMissingAdminGrant'] ?? false): ?><button type="button" id="bq-admin-grant-warning" class="flz-shared-warn-trigger" aria-haspopup="dialog" aria-expanded="false" aria-controls="flz-bq-admin-access-overlay" aria-label="<?php p($l->t('Fehlender fachlicher Admin-Vollzugriff: Freigabesteuerung im Overlay öffnen')); ?>"><span aria-hidden="true">⚠</span></button><?php endif; ?></div>
    </header>

    <p id="bq-feedback" class="bq-feedback" role="status" aria-live="polite"></p>

    <?php if ($_['showMissingAdminGrant'] ?? false): ?>
        <aside hidden class="bq-access-notice" role="status">
            <strong><?php p($l->t('Für dieses Administrationskonto ist kein zeitlich begrenzter fachlicher Vollzugriff aktiv.')); ?></strong>
            <?php if ($_['showAdminAccessLink'] ?? false): ?><button type="button" data-open-admin-access><?php p($l->t('Freigabesteuerung öffnen')); ?></button><?php endif; ?>
        </aside>
    <?php endif; ?>

    <?php if ($hasBqAccess): ?>
    <nav class="bq-tabs" role="tablist" aria-label="BQ-Planungsbereiche">
        <?php if ($hasRunAccess): ?>
        <button type="button" id="bq-tab-runs" class="bq-tab" role="tab" aria-controls="bq-panel-runs" aria-selected="<?php p($activeTab === 'runs' ? 'true' : 'false'); ?>" tabindex="<?php p($activeTab === 'runs' ? '0' : '-1'); ?>" data-tab-target="bq-panel-runs">Durchläufe</button>
        <?php endif; ?>
        <?php if ($capabilities['planning']): ?><button type="button" id="bq-tab-templates" class="bq-tab" role="tab" aria-controls="bq-panel-templates" aria-selected="<?php p($activeTab === 'vorlagen' ? 'true' : 'false'); ?>" tabindex="<?php p($activeTab === 'vorlagen' ? '0' : '-1'); ?>" data-tab-target="bq-panel-templates"><?php p($l->t('Vorlagen')); ?></button><?php endif; ?>
        <?php if ($capabilities['teaching'] || $capabilities['pfkPool']): ?><button type="button" id="bq-tab-lecturers" class="bq-tab" role="tab" aria-controls="bq-panel-lecturers" aria-selected="<?php p($activeTab === 'lecturers' ? 'true' : 'false'); ?>" tabindex="<?php p($activeTab === 'lecturers' ? '0' : '-1'); ?>" data-tab-target="bq-panel-lecturers">Dozentinnen</button><?php endif; ?>
        <?php if ($capabilities['planning']): ?><button type="button" id="bq-tab-ibf" class="bq-tab" role="tab" aria-controls="bq-panel-ibf" aria-selected="<?php p($activeTab === 'ibf' ? 'true' : 'false'); ?>" tabindex="<?php p($activeTab === 'ibf' ? '0' : '-1'); ?>" data-tab-target="bq-panel-ibf"><?php p($l->t('IBF-Fortbildungen')); ?></button><?php endif; ?>
        <?php if ($capabilities['admin']): ?><button type="button" id="bq-tab-settings" class="bq-tab" role="tab" aria-controls="bq-panel-settings" aria-selected="<?php p($activeTab === 'settings' ? 'true' : 'false'); ?>" tabindex="<?php p($activeTab === 'settings' ? '0' : '-1'); ?>" data-tab-target="bq-panel-settings">Einstellungen</button><?php endif; ?>
    </nav>

    <?php if ($capabilities['planning']): ?>
    <section id="bq-panel-ibf" class="bq-tab-panel" role="tabpanel" aria-labelledby="bq-tab-ibf"<?php if ($activeTab !== 'ibf'): ?> hidden<?php endif; ?>>
        <section class="bq-card" aria-label="<?php p($l->t('IBF-Fortbildungen aus WordPress')); ?>">
            <h2><?php p($l->t('IBF-Fortbildungen')); ?></h2>
            <p><?php p($l->t('Synchronisierte Fortbildungen aus dem WordPress-Plugin flz_ibf_anmeldung inklusive Anmeldungen. Statusänderungen werden signiert an WordPress zurückgemeldet.')); ?></p>
            <p class="bq-ibf-topnav" role="group" aria-label="<?php p($l->t('IBF-Ansichten')); ?>">
                <button type="button" data-ibf-view="overview" aria-pressed="true"><?php p($l->t('Übersicht')); ?></button>
                <button type="button" data-ibf-view="anmeldungen" aria-pressed="false"><?php p($l->t('Alle Anmeldungen')); ?></button>
                <button type="button" data-ibf-view="form" data-ibf-new><?php p($l->t('Neue Fortbildung')); ?></button>
                <button type="button" id="bq-ibf-pull" data-ibf-pull data-endpoint="/api/ibf/sync/pull"><?php p($l->t('Vollabgleich von WordPress abrufen')); ?></button>
                <span id="bq-ibf-pull-status" role="status" aria-live="polite"></span>
            </p>

            <?php /* Ansicht 1: Übersicht aller Fortbildungen (Default) */ ?>
            <section id="bq-ibf-view-overview" data-ibf-view-panel="overview" aria-label="<?php p($l->t('Übersicht aller Fortbildungen')); ?>">
                <p id="bq-ibf-overview-count" role="status"><?php p($l->t('%s Fortbildungen', [count($ibfFortbildungen)])); ?></p>
                <?php if ($ibfFortbildungen === []): ?>
                <p id="bq-ibf-overview-empty"><?php p($l->t('Noch keine Fortbildungen synchronisiert.')); ?></p>
                <?php else: ?>
                <p id="bq-ibf-overview-empty" hidden><?php p($l->t('Noch keine Fortbildungen synchronisiert.')); ?></p>
                <?php endif; ?>
                <div class="bq-table-wrap" tabindex="0" role="region" aria-label="<?php p($l->t('Übersicht aller Fortbildungen')); ?>">
                <table>
                    <thead><tr><th scope="col"><?php p($l->t('Titel')); ?></th><th scope="col"><?php p($l->t('Kategorie')); ?></th><th scope="col"><?php p($l->t('Termine')); ?></th><th scope="col"><?php p($l->t('Ort')); ?></th><th scope="col"><?php p($l->t('Kapazität')); ?></th><th scope="col"><?php p($l->t('Anmeldeschluss')); ?></th><th scope="col"><?php p($l->t('Anzahl Anmeldungen')); ?></th><th scope="col"><?php p($l->t('Sichtbar')); ?></th><th scope="col"><?php p($l->t('Aktionen')); ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($ibfFortbildungen as $ibfFb): ?>
                    <?php $ibfKat = (string)($ibfFb['kategorie'] ?? ''); $ibfFarbe = (string)($ibfFb['farbe'] ?? ''); ?>
                    <tr data-ibf-fortbildung data-wp-post-id="<?php p((string)($ibfFb['wpPostId'] ?? 0)); ?>" data-title="<?php p((string)($ibfFb['title'] ?? '')); ?>" data-kurzbeschreibung="<?php p((string)($ibfFb['kurzbeschreibung'] ?? '')); ?>" data-ort="<?php p((string)($ibfFb['ort'] ?? '')); ?>" data-zielgruppe="<?php p((string)($ibfFb['zielgruppe'] ?? '')); ?>" data-kapazitaet="<?php p((string)($ibfFb['kapazitaet'] ?? 0)); ?>" data-anmeldeschluss="<?php p((string)($ibfFb['anmeldeschluss'] ?? '')); ?>" data-sichtbar="<?php p(!empty($ibfFb['sichtbar']) ? '1' : '0'); ?>" data-kategorie="<?php p($ibfKat); ?>" data-farbe="<?php p($ibfFarbe); ?>" data-termine="<?php p((string)json_encode($ibfFb['termine'] ?? [], JSON_UNESCAPED_UNICODE)); ?>" data-anmeldungen="<?php p((string)json_encode($ibfFb['anmeldungen'] ?? [], JSON_UNESCAPED_UNICODE)); ?>">
                        <td><?php p((string)($ibfFb['title'] ?? '')); ?></td>
                        <td><?php if ($ibfKat !== '' || $ibfFarbe !== ''): ?><span class="bq-ibf-kat-chip" data-ibf-kat-chip<?php if ($ibfFarbe !== ''): ?> style="background-color: <?php p($ibfFarbe); ?>; border-color: <?php p($ibfFarbe); ?>;"<?php endif; ?>><?php p($ibfKat !== '' ? $ibfKat : $l->t('Ohne Kategorie')); ?></span><?php else: ?><span class="bq-ibf-kat-chip" data-ibf-kat-chip><?php p($l->t('Ohne Kategorie')); ?></span><?php endif; ?></td>
                        <td><?php foreach (($ibfFb['termine'] ?? []) as $termin): ?><?php p($flzDatumDe((string)($termin['datum'] ?? ''))); ?> <?php p((string)($termin['beginn'] ?? '')); ?>–<?php p((string)($termin['ende'] ?? '')); ?><br><?php endforeach; ?></td>
                        <td><?php p((string)($ibfFb['ort'] ?? '')); ?></td>
                        <td><?php p((string)($ibfFb['kapazitaet'] ?? 0)); ?></td>
                        <td><?php p($flzDatumDe((string)($ibfFb['anmeldeschluss'] ?? ''))); ?></td>
                        <td><?php p((string)count($ibfFb['anmeldungen'] ?? [])); ?></td>
                        <td><?php p(!empty($ibfFb['sichtbar']) ? $l->t('Ja') : $l->t('Nein')); ?></td>
                        <td class="bq-ibf-actions-cell">
                            <button type="button" class="bq-ibf-icon-btn" data-ibf-edit aria-label="<?php p($l->t('Editieren')); ?>" title="<?php p($l->t('Editieren')); ?>"><span class="icon icon-edit" aria-hidden="true"></span></button>
                            <button type="button" class="bq-ibf-icon-btn" data-ibf-teilnehmer="<?php p((string)($ibfFb['wpPostId'] ?? 0)); ?>" aria-label="<?php p($l->t('Teilnehmerverwaltung')); ?>" title="<?php p($l->t('Teilnehmerverwaltung')); ?>"><span class="icon icon-user" aria-hidden="true"></span></button>
                            <button type="button" class="bq-ibf-icon-btn bq-ibf-icon-btn-danger" data-ibf-delete aria-label="<?php p($l->t('Löschen')); ?>" title="<?php p($l->t('Löschen')); ?>"><span class="icon icon-delete" aria-hidden="true"></span></button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </section>

            <?php /* Ansicht 2: Formular anlegen/bearbeiten */ ?>
            <section id="bq-ibf-view-form" data-ibf-view-panel="form" aria-label="<?php p($l->t('Fortbildung anlegen/bearbeiten')); ?>" hidden>
                <p><button type="button" data-ibf-view="overview"><?php p($l->t('Zurück zur Übersicht')); ?></button></p>
            <section class="bq-card" aria-label="<?php p($l->t('Fortbildung anlegen/bearbeiten')); ?>">
                <h2><?php p($l->t('Fortbildung anlegen/bearbeiten')); ?></h2>
                <form id="bq-ibf-fortbildung-form" class="bq-form" data-ibf-fortbildung-form data-endpoint="/api/ibf/fortbildungen" data-method="POST" novalidate>
                    <fieldset class="bq-ibf-group">
                        <legend><?php p($l->t('Allgemein')); ?></legend>
                        <p class="bq-ibf-field-full"><label for="bq-ibf-fb-title"><?php p($l->t('Titel')); ?></label>
                        <input type="text" id="bq-ibf-fb-title" name="title" required maxlength="255"></p>
                        <div class="bq-ibf-field-full"><label for="bq-ibf-fb-kurzbeschreibung"><?php p($l->t('Kurzbeschreibung')); ?></label>
                        <span class="bq-ibf-rte-toolbar" role="toolbar" aria-label="<?php p($l->t('Textformatierung')); ?>">
                            <button type="button" data-ibf-rte-cmd="bold" aria-label="<?php p($l->t('Fett')); ?>" title="<?php p($l->t('Fett')); ?>"><b>B</b></button>
                            <button type="button" data-ibf-rte-cmd="italic" aria-label="<?php p($l->t('Kursiv')); ?>" title="<?php p($l->t('Kursiv')); ?>"><i>K</i></button>
                            <button type="button" data-ibf-rte-cmd="insertUnorderedList" aria-label="<?php p($l->t('Aufzählung')); ?>" title="<?php p($l->t('Aufzählung')); ?>">•&nbsp;<?php p($l->t('Aufzählung')); ?></button>
                            <button type="button" data-ibf-rte-link aria-label="<?php p($l->t('Link einfügen')); ?>" title="<?php p($l->t('Link einfügen')); ?>">&#128279;</button>
                        </span>
                        <div id="bq-ibf-fb-kurzbeschreibung" class="bq-ibf-rte" data-ibf-rte contenteditable="true" role="textbox" aria-multiline="true" aria-label="<?php p($l->t('Kurzbeschreibung')); ?>"></div>
                        <input type="hidden" name="kurzbeschreibung" value="">
                        </div>
                    </fieldset>
                    <fieldset class="bq-ibf-group">
                        <legend><?php p($l->t('Rahmendaten')); ?></legend>
                        <div class="bq-ibf-rahmendaten">
                            <p><label for="bq-ibf-fb-ort"><?php p($l->t('Ort')); ?></label>
                            <input type="text" id="bq-ibf-fb-ort" name="ort" maxlength="255"></p>
                            <p><label for="bq-ibf-fb-zielgruppe"><?php p($l->t('Zielgruppe')); ?></label>
                            <input type="text" id="bq-ibf-fb-zielgruppe" name="zielgruppe" maxlength="255"></p>
                            <p><label for="bq-ibf-fb-kategorie"><?php p($l->t('Kategorie')); ?></label>
                            <input type="text" id="bq-ibf-fb-kategorie" name="kategorie" maxlength="128" placeholder="<?php p($l->t('z. B. Pflege, Recht, …')); ?>"></p>
                            <p><label for="bq-ibf-fb-farbe"><?php p($l->t('Farbe')); ?></label>
                            <input type="color" id="bq-ibf-fb-farbe" name="farbe" value="#cccccc"></p>
                            <p><label for="bq-ibf-fb-kapazitaet"><?php p($l->t('Kapazität')); ?></label>
                            <input type="number" id="bq-ibf-fb-kapazitaet" name="kapazitaet" min="0" max="9999" value="0"></p>
                            <p><label for="bq-ibf-fb-anmeldeschluss"><?php p($l->t('Anmeldeschluss')); ?></label>
                            <input type="date" id="bq-ibf-fb-anmeldeschluss" name="anmeldeschluss" placeholder="tt.mm.jjjj"></p>
                            <p class="bq-ibf-sichtbar"><label for="bq-ibf-fb-sichtbar"><input type="checkbox" id="bq-ibf-fb-sichtbar" name="sichtbar" value="1" checked> <?php p($l->t('Sichtbar im Anmeldeformular')); ?></label></p>
                        </div>
                    </fieldset>
                    <fieldset class="bq-ibf-group">
                        <legend><?php p($l->t('Terminblöcke')); ?></legend>
                        <div data-ibf-termine></div>
                        <p><button type="button" data-ibf-termin-add><?php p($l->t('Terminblock hinzufügen')); ?></button></p>
                    </fieldset>
                    <p class="bq-ibf-field-full bq-ibf-actions">
                        <button type="submit" class="button primary"><?php p($l->t('Fortbildung speichern')); ?></button>
                        <button type="button" data-ibf-form-reset><?php p($l->t('Zurücksetzen')); ?></button>
                        <span id="bq-ibf-form-status" role="status" aria-live="polite"></span>
                    </p>
                </form>
            </section>
            </section>

            <?php /* Ansicht 3: Teilnehmerverwaltung je Fortbildung (clientseitig befüllt) */ ?>
            <section id="bq-ibf-view-teilnehmer" data-ibf-view-panel="teilnehmer" aria-label="<?php p($l->t('Teilnehmerverwaltung')); ?>" hidden>
                <p><button type="button" data-ibf-view="overview"><?php p($l->t('Zurück zur Übersicht')); ?></button></p>
                <h3 id="bq-ibf-teilnehmer-title"></h3>
                <div class="bq-table-wrap" tabindex="0" role="region" aria-label="<?php p($l->t('Anmeldungen dieser Fortbildung')); ?>">
                <table>
                    <thead><tr><th scope="col"><?php p($l->t('Name')); ?></th><th scope="col"><?php p($l->t('E-Mail')); ?></th><th scope="col"><?php p($l->t('Status')); ?></th></tr></thead>
                    <tbody data-ibf-teilnehmer-rows></tbody>
                </table>
                </div>
            </section>

            <?php /* Ansicht 4: Gesamtübersicht aller Anmeldungen mit Filter */ ?>
            <section id="bq-ibf-view-anmeldungen" data-ibf-view-panel="anmeldungen" aria-label="<?php p($l->t('Alle Anmeldungen')); ?>" data-status-labels="<?php p((string)json_encode($ibfStatusLabels, JSON_UNESCAPED_UNICODE)); ?>" hidden>
                <p><button type="button" data-ibf-view="overview"><?php p($l->t('Zurück zur Übersicht')); ?></button></p>
                <p>
                    <label for="bq-ibf-filter-fortbildung"><?php p($l->t('Filter nach Fortbildung')); ?></label>
                    <select id="bq-ibf-filter-fortbildung" data-ibf-filter="fortbildung">
                        <option value=""><?php p($l->t('Alle')); ?></option>
                        <?php foreach ($ibfFortbildungen as $ibfFb): ?>
                        <option value="<?php p((string)($ibfFb['wpPostId'] ?? 0)); ?>"><?php p((string)($ibfFb['title'] ?? '')); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label for="bq-ibf-filter-status"><?php p($l->t('Filter nach Status')); ?></label>
                    <select id="bq-ibf-filter-status" data-ibf-filter="status">
                        <option value=""><?php p($l->t('Alle')); ?></option>
                        <?php foreach ($ibfStatusLabels as $statusValue => $statusLabel): ?>
                        <option value="<?php p($statusValue); ?>"><?php p($statusLabel); ?></option>
                        <?php endforeach; ?>
                    </select>
                </p>
                <p id="bq-ibf-anmeldungen-count" role="status"><?php p($l->t('%s Anmeldungen', [count($ibfAnmeldungen)])); ?></p>
                <div class="bq-table-wrap" tabindex="0" role="region" aria-label="<?php p($l->t('Alle Anmeldungen')); ?>">
                <table>
                    <thead><tr><th scope="col"><?php p($l->t('Fortbildung')); ?></th><th scope="col"><?php p($l->t('Name')); ?></th><th scope="col"><?php p($l->t('E-Mail')); ?></th><th scope="col"><?php p($l->t('Status')); ?></th><th scope="col"><?php p($l->t('Datum')); ?></th><th scope="col"><?php p($l->t('Notiz')); ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($ibfAnmeldungen as $ibfAn): ?>
                    <tr data-ibf-anmeldung data-wp-anmeldung-id="<?php p((string)($ibfAn['wpAnmeldungId'] ?? 0)); ?>" data-fb="<?php p((string)($ibfAn['fortbildungWpPostId'] ?? 0)); ?>" data-status="<?php p((string)($ibfAn['status'] ?? '')); ?>"<?php if (!empty($ibfAn['fortbildungArchived'])): ?> data-archived="1" class="bq-ibf-anmeldung-archived"<?php endif; ?>>
                        <td><?php p((string)($ibfAn['fortbildungTitle'] ?? '')); ?><?php if (!empty($ibfAn['fortbildungArchived'])): ?> (<?php p($l->t('Archiv')); ?>)<?php endif; ?></td>
                        <td><?php p((string)($ibfAn['name'] ?? '')); ?></td>
                        <td><?php p((string)($ibfAn['email'] ?? '')); ?></td>
                        <td>
                            <label class="bq-visually-hidden" for="bq-ibf-status-<?php p((string)($ibfAn['wpAnmeldungId'] ?? 0)); ?>"><?php p($l->t('Status ändern')); ?></label>
                            <select id="bq-ibf-status-<?php p((string)($ibfAn['wpAnmeldungId'] ?? 0)); ?>" data-ibf-status data-endpoint="/api/ibf/anmeldungen/<?php p((string)($ibfAn['wpAnmeldungId'] ?? 0)); ?>/status">
                            <?php foreach ($ibfStatusLabels as $statusValue => $statusLabel): ?>
                            <option value="<?php p($statusValue); ?>" <?php if ($statusValue === ($ibfAn['status'] ?? '')): ?>selected<?php endif; ?>><?php p($statusLabel); ?></option>
                            <?php endforeach; ?>
                            </select>
                        </td>
                        <td><?php p($flzDatumDe((string)($ibfAn['sourceUpdatedAt'] ?? ''))); ?></td>
                        <td><?php p((string)($ibfAn['notiz'] ?? '')); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </section>
        </section>
    </section>
    <?php endif; ?>

    <?php if ($capabilities['admin']): ?>
    <section id="bq-panel-settings" class="bq-tab-panel" role="tabpanel" aria-labelledby="bq-tab-settings"<?php if ($activeTab !== 'settings'): ?> hidden<?php endif; ?>>
        <section class="bq-grid" aria-label="BQ-Konfiguration">
        <form class="bq-card bq-form" data-endpoint="/api/settings" data-method="PUT">
            <h2>Planungsregeln</h2>
            <label>Arbeitstage
                <input name="workdayCount" type="number" min="1" max="30" required value="<?php p((string)($settings['workdayCount'] ?? 10)); ?>">
            </label>
            <label>Startwochentag
                <select name="startWeekday">
                    <?php foreach ($weekdayNames as $weekday => $name): ?>
                        <option value="<?php p((string)$weekday); ?>" <?php if ($weekday === (int)($settings['startWeekday'] ?? 5)): ?>selected<?php endif; ?>><?php p($name); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label><?php p($l->t('Standardkapazität')); ?><input name="defaultCapacity" type="number" min="1" max="10" required value="<?php p((string)($settings['defaultCapacity'] ?? 10)); ?>">
            </label>
            <label>Praxisreflexionen nach Monaten
                <input name="reflectionMonthOffsets" inputmode="numeric" required value="<?php p(implode(',', $settings['reflectionMonthOffsets'] ?? [1, 3, 4])); ?>">
            </label>
            <label><?php p($l->t('Brückentage')); ?><input name="bridgeDays" inputmode="numeric" value="<?php p(implode(',', $settings['bridgeDays'] ?? [])); ?>" placeholder="2026-05-15,2026-12-24">
                <small>Kommagetrennte Daten im Format JJJJ-MM-TT.</small>
            </label>
            <button type="submit" class="primary"><?php p($l->t('Regeln speichern')); ?></button>
        </form>
        </section>
    </section>
    <?php endif; ?>

    <?php if ($hasRunAccess): ?>
    <section id="bq-panel-runs" class="bq-tab-panel" role="tabpanel" aria-labelledby="bq-tab-runs"<?php if ($activeTab !== 'runs'): ?> hidden<?php endif; ?> data-runs-months="<?php p($runsMonthsJson); ?>">
        <?php if ($capabilities['planning']): ?>
        <input type="hidden" id="bq-runs-months" value="<?php p($runsMonthsJson); ?>">
        <?php endif; ?>

        <?php /* Zentrale Ansicht: Uebersicht der aktuellen BQ-Durchlaeufe (Default) */ ?>
    <section class="bq-runs" aria-labelledby="bq-runs-title">
        <h2 id="bq-runs-title"><?php p($l->t('BQ-Durchläufe')); ?></h2>
        <?php if ($runs === []): ?>
            <p class="bq-empty"><?php p($l->t('Noch keine Durchläufe angelegt.')); ?></p>
        <?php endif; ?>
        <?php foreach ($runs as $run): ?>
            <?php
                $scheduledModules = 0;
                foreach (($run['modules'] ?? []) as $module) {
                    if (($module['scheduleStatus'] ?? '') !== 'unscheduled') $scheduledModules++;
                }
                $conflictingModuleIds = [];
                foreach (($run['moduleConflicts'] ?? []) as $conflict) {
                    $conflictingModuleIds[(int)$conflict['firstModuleId']] = true;
                    $conflictingModuleIds[(int)$conflict['secondModuleId']] = true;
                }
            ?>
            <article class="bq-run">
                <header>
                    <div>
                        <h3><?php p((string)$run['label']); ?></h3>
                        <p><?php p($flzDatumDe((string)$run['startsOn'])); ?> bis <?php p($flzDatumDe((string)$run['endsOn'])); ?> · <?php p((string)$run['capacity']); ?><?php p($l->t('/10 reguläre Plätze')); ?></p>
                        <p><?php p($l->t('Modul-Fortschritt: %s von %s terminiert', [$scheduledModules, count($run['modules'] ?? [])])); ?></p>
                        <p>Haupt-PFK: <?php
                            $lead = $lecturersById[(int)($run['leadLecturerId'] ?? 0)] ?? null;
                            p($lead === null ? 'noch nicht festgelegt' : $lecturerLabel($lead));
                        ?></p>
                    </div>
                    <span class="bq-badge"><?php p($statusNames[(string)$run['status']] ?? (string)$run['status']); ?></span>
                </header>

                <?php if (($run['status'] ?? '') === 'draft' && $capabilities['planning']): ?>
                    <details class="bq-module-editor">
                        <summary><?php p($l->t('Durchlauf bearbeiten')); ?></summary>
                        <form class="bq-module-form" data-endpoint="/api/runs/<?php p((string)$run['id']); ?>" data-method="PUT">
                            <input name="version" type="hidden" value="<?php p((string)$run['version']); ?>">
                            <label>Bezeichnung <input name="label" maxlength="128" required value="<?php p((string)$run['label']); ?>"></label>
                            <label>Beginn <input name="startsOn" type="date" required placeholder="tt.mm.jjjj" value="<?php p((string)$run['startsOn']); ?>"></label>
                            <label>Ende <input name="endsOn" type="date" required placeholder="tt.mm.jjjj" value="<?php p((string)$run['endsOn']); ?>"></label>
                            <label><?php p($l->t('Reguläre Plätze')); ?><input name="capacity" type="number" min="1" max="10" required value="<?php p((string)$run['capacity']); ?>"></label>
                            <button type="submit"><?php p($l->t('Durchlauf speichern')); ?></button>
                        </form>
                        <?php
                        // Z36.2: Run-Curriculum-Editor — Kurstag-Folge ab Run-Beginn
                        // (Sonntage zaehlen nicht als Kurstag), day_index 1..N.
                        $runCourseDays = [];
                        try {
                            $runCursor = new DateTimeImmutable((string)$run['startsOn']);
                            $runEndDate = new DateTimeImmutable((string)$run['endsOn']);
                            while ($runCursor <= $runEndDate && count($runCourseDays) < 30) {
                                if ((int)$runCursor->format('N') !== 7) {
                                    $runCourseDays[] = [
                                        'dayIndex' => count($runCourseDays) + 1,
                                        'date' => $runCursor->format('Y-m-d'),
                                        'weekday' => (int)$runCursor->format('N'),
                                    ];
                                }
                                $runCursor = $runCursor->modify('+1 day');
                            }
                        } catch (Throwable) {
                            $runCourseDays = [];
                        }
                        $runDayStart = (string)($planerDayTimes['start'] ?? '08:00');
                        $runDayEnd = (string)($planerDayTimes['end'] ?? '16:00');
                        ?>
                        <div class="bq-run-planer" data-run-planer="<?php p((string)$run['id']); ?>" data-run-version="<?php p((string)$run['version']); ?>" data-day-start="<?php p($runDayStart); ?>" data-day-end="<?php p($runDayEnd); ?>">
                            <div class="bq-planer-pool bq-run-pool" data-run-zone data-day-index="">
                                <span class="bq-planer-pool-title"><?php p($l->t('Modul-Pool (ungeplant)')); ?></span>
                                <?php foreach (($run['modules'] ?? []) as $poolModule): ?><?php if (($poolModule['dayIndex'] ?? null) === null): ?>
                                    <div class="bq-planer-module" draggable="true" tabindex="0" role="button" data-run-module data-module-id="<?php p((string)$poolModule['id']); ?>" data-day-index="" data-starts-at="<?php p((string)($poolModule['startsAt'] ?? '')); ?>" data-module-version="<?php p((string)$poolModule['version']); ?>" data-minutes="<?php p((string)$poolModule['minutes']); ?>" title="<?php p($l->t('Pfeiltasten ←/→: Tag wechseln, ↑/↓: Startzeit um 15 Minuten')); ?>">
                                        <span class="bq-planer-module-title"><?php p((string)$poolModule['title']); ?></span>
                                        <span class="bq-planer-module-time"><?php p((string)$poolModule['minutes']); ?> <?php p($l->t('Min.')); ?></span>
                                    </div>
                                <?php endif; ?><?php endforeach; ?>
                            </div>
                            <div class="bq-run-scroll" tabindex="0" role="region" aria-label="<?php p($l->t('Kurstage des Durchlaufs horizontal scrollen')); ?>">
                                <div class="bq-run-planer-grid" style="grid-template-columns: repeat(<?php p((string)max(1, count($runCourseDays))); ?>, minmax(140px, 1fr));">
                                    <?php foreach ($runCourseDays as $courseDay): ?>
                                        <div class="bq-planer-day-canvas bq-run-day" data-run-zone data-day-index="<?php p((string)$courseDay['dayIndex']); ?>" data-day-start="<?php p($runDayStart); ?>" data-day-end="<?php p($runDayEnd); ?>">
                                            <div class="bq-planer-day-head"><h3><?php p($l->t($weekdayNames[$courseDay['weekday']] ?? '')); ?>, <?php p($flzDatumDe($courseDay['date'])); ?></h3><span class="bq-planer-day-index"><?php p($l->t('Tag %s', [(string)$courseDay['dayIndex']])); ?></span></div>
                                            <?php foreach (($run['modules'] ?? []) as $planModule): ?><?php if ((int)($planModule['dayIndex'] ?? 0) === $courseDay['dayIndex']): ?>
                                                <div class="bq-planer-module bq-planer-block" draggable="true" tabindex="0" role="button" data-run-module data-module-id="<?php p((string)$planModule['id']); ?>" data-day-index="<?php p((string)$courseDay['dayIndex']); ?>" data-starts-at="<?php p((string)($planModule['startsAt'] ?? '')); ?>" data-module-version="<?php p((string)$planModule['version']); ?>" data-minutes="<?php p((string)$planModule['minutes']); ?>" title="<?php p($l->t('Pfeiltasten ←/→: Tag wechseln, ↑/↓: Startzeit um 15 Minuten')); ?>">
                                                    <span class="bq-planer-module-title"><?php p((string)$planModule['title']); ?></span>
                                                    <span class="bq-planer-module-time"><?php p((string)($planModule['startsAt'] ?? '')); ?>–<?php p((string)($planModule['endsAt'] ?? '')); ?> · <?php p((string)$planModule['minutes']); ?> <?php p($l->t('Min.')); ?></span>
                                                </div>
                                            <?php endif; ?><?php endforeach; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </details>
                <?php endif; ?>

                <div class="bq-table-wrap">
                    <table>
                        <thead><tr><th><?php p($l->t('Modul')); ?></th><th><?php p($l->t('Termin')); ?></th><th>Dauer</th><th><?php p($l->t('Dozentin')); ?></th><th><?php p($l->t('Nachholplätze')); ?></th><th><?php p($l->t('Status')); ?></th></tr></thead>
                        <tbody>
                        <?php foreach (($run['modules'] ?? []) as $moduleIndex => $module): ?>
                            <tr>
                                <td><?php p((string)$module['title']); ?></td>
                                <td><?php if (($module['scheduleStatus'] ?? '') === 'unscheduled'): ?><span class="bq-state"><?php p($l->t('Noch nicht terminiert')); ?></span><?php else: ?><?php p((string)$module['date']); ?>, <?php p((string)$module['startsAt']); ?>–<?php p((string)$module['endsAt']); ?><?php endif; ?></td>
                                <td><?php p((string)$module['minutes']); ?><?php p($l->t('Minuten')); ?></td>
                                <td><?php
                                    $moduleLecturer = $lecturersById[(int)($module['lecturerId'] ?? 0)] ?? $lead;
                                    p($moduleLecturer === null ? 'Haupt-PFK offen' : $lecturerLabel($moduleLecturer));
                                ?></td>
                                <td><?php p((string)$module['additionalCapacity']); ?></td>
                                <td>
                                    <?php if (($module['scheduleStatus'] ?? '') === 'unscheduled'): ?><?php p($l->t('Termin offen')); ?><?php elseif (isset($conflictingModuleIds[(int)$module['id']])): ?><span class="bq-conflict"><?php p($l->t('Terminüberschneidung')); ?></span><?php else: ?><?php p($l->t('Keine Überschneidung')); ?><?php endif; ?>
                                    <?php if (($run['status'] ?? '') === 'draft' && $capabilities['planning']): ?>
                                        <div class="bq-inline-actions" aria-label="Reihenfolge von <?php p((string)$module['title']); ?> ändern">
                                            <?php foreach (['up' => 'Nach oben', 'down' => 'Nach unten'] as $direction => $directionLabel): ?>
                                                <?php $atBoundary = ($direction === 'up' && $moduleIndex === 0) || ($direction === 'down' && $moduleIndex === count($run['modules']) - 1); ?>
                                                <?php if (!$atBoundary): ?>
                                                    <form data-endpoint="/api/runs/<?php p((string)$run['id']); ?>/modules/reorder" data-method="POST">
                                                        <input name="version" type="hidden" value="<?php p((string)$run['version']); ?>">
                                                        <input name="moduleId" type="hidden" value="<?php p((string)$module['id']); ?>">
                                                        <input name="direction" type="hidden" value="<?php p($direction); ?>">
                                                        <button type="submit"><?php p($directionLabel); ?></button>
                                                    </form>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (($run['status'] ?? '') === 'draft'): ?>
                    <?php if ($capabilities['planning']): ?>
                    <?php foreach (($run['modules'] ?? []) as $module): ?>
                        <details class="bq-module-editor">
                            <summary><?php p($l->t('Modul bearbeiten:')); ?><?php p((string)$module['title']); ?></summary>
                            <form class="bq-module-form" data-endpoint="/api/runs/<?php p((string)$run['id']); ?>/modules/<?php p((string)$module['id']); ?>" data-method="PUT">
                                <input name="runVersion" type="hidden" value="<?php p((string)$run['version']); ?>">
                                <input name="moduleVersion" type="hidden" value="<?php p((string)$module['version']); ?>">
                                <label><?php p($l->t('Titel')); ?><input name="title" maxlength="128" required value="<?php p((string)$module['title']); ?>"></label>
                                <label><?php p($l->t('Datum')); ?><input name="date" type="date" required placeholder="tt.mm.jjjj" value="<?php p((string)$module['date']); ?>"></label>
                                <label>Beginn <input name="startsAt" type="time" required value="<?php p((string)$module['startsAt']); ?>"></label>
                                <label>Ende <input name="endsAt" type="time" required value="<?php p((string)$module['endsAt']); ?>"></label>
                                <label><?php p($l->t('Minuten')); ?><input name="minutes" type="number" min="1" max="600" required value="<?php p((string)$module['minutes']); ?>"></label>
                                <label><?php p($l->t('Nachholplätze')); ?><input name="additionalCapacity" type="number" min="0" max="10" required value="<?php p((string)$module['additionalCapacity']); ?>"></label>
                                <button type="submit"><?php p($l->t('Änderungen speichern')); ?></button>
                            </form>
                        </details>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    <?php if ($capabilities['teaching'] && $internalLecturers !== []): ?>
                        <form class="bq-inline-form" data-endpoint="/api/runs/<?php p((string)$run['id']); ?>/lead-lecturer" data-method="POST">
                            <input name="version" type="hidden" value="<?php p((string)$run['version']); ?>">
                            <label>Haupt-PFK
                                <select name="lecturerId" required>
                                    <?php foreach ($internalLecturers as $lecturer): ?>
                                        <option value="<?php p((string)$lecturer['id']); ?>"><?php p($lecturerLabel($lecturer)); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <button type="submit">Haupt-PFK festlegen</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($capabilities['planning']): ?>
                    <form class="bq-module-form" data-endpoint="/api/runs/<?php p((string)$run['id']); ?>/modules" data-method="POST">
                        <input name="version" type="hidden" value="<?php p((string)$run['version']); ?>">
                        <label><?php p($l->t('Modulschlüssel')); ?><input name="moduleKey" pattern="[a-z0-9][a-z0-9-]{0,63}" required placeholder="pflege-1"></label>
                        <label><?php p($l->t('Titel')); ?><input name="title" maxlength="128" required placeholder="Pflege 1"></label>
                        <label><?php p($l->t('Datum')); ?><input name="date" type="date" required placeholder="tt.mm.jjjj"></label>
                        <label>Beginn <input name="startsAt" type="time" required></label>
                        <label>Ende <input name="endsAt" type="time" required></label>
                        <label><?php p($l->t('Minuten')); ?><input name="minutes" type="number" min="1" max="600" required></label>
                        <label><?php p($l->t('Nachholplätze')); ?><input name="additionalCapacity" type="number" min="0" max="10" value="0" required></label>
                        <button type="submit"><?php p($l->t('Modul hinzufügen')); ?></button>
                    </form>
                    <?php endif; ?>
                    <?php if ($capabilities['teaching'] && $externalLecturers !== []): ?>
                        <?php foreach (($run['modules'] ?? []) as $module): ?>
                            <form class="bq-inline-form" data-endpoint="/api/modules/<?php p((string)$module['id']); ?>/teaching-requests" data-method="POST">
                                <input name="runVersion" type="hidden" value="<?php p((string)$run['version']); ?>">
                                <input name="moduleVersion" type="hidden" value="<?php p((string)$module['version']); ?>">
                                <label><?php p($l->t('Externe Dozentin für')); ?><?php p((string)$module['title']); ?>
                                    <select name="lecturerId" required>
                                        <?php foreach ($externalLecturers as $lecturer): ?>
                                            <option value="<?php p((string)$lecturer['id']); ?>"><?php p($lecturerLabel($lecturer)); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <button type="submit">Externe Anfrage erfassen</button>
                            </form>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <?php if ($capabilities['publishing']): ?>
                    <form data-endpoint="/api/runs/<?php p((string)$run['id']); ?>/publish" data-method="POST">
                        <input name="version" type="hidden" value="<?php p((string)$run['version']); ?>">
                        <button type="submit" class="primary"><?php p($l->t('Terminplanung veröffentlichen')); ?></button>
                    </form>
                    <?php endif; ?>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>

        <?php if ($capabilities['planning']): ?>


        <section class="bq-planning" aria-labelledby="bq-planning-title">
            <h2 id="bq-planning-title"><?php p($l->t('Planung')); ?></h2>
            <p><?php p($l->t('Jahresprüfung ist nur für Jahre sinnvoll, in denen noch nicht alle BQ-Durchläufe angelegt sind.')); ?></p>
        <section class="bq-grid" aria-label="<?php p($l->t('Neuen BQ-Durchlauf vorbereiten')); ?>">
        <form class="bq-card bq-form" data-endpoint="/api/runs" data-method="POST" id="bq-run-create-form">
            <h2><?php p($l->t('Durchlauf anlegen')); ?></h2>
            <p class="bq-hint"><?php p($l->t('Bezeichnung wird automatisch vergeben (Schema: BQ JJJJ-MM).')); ?></p>
            <?php /* Z36.1: Terminvorschlag direkt im Anlageformular — Monat + Button zusammen */ ?>
            <label><?php p($l->t('Planungsmonat')); ?>
                <input name="proposalMonth" type="month">
            </label>
            <button type="button" data-proposal-create><?php p($l->t('Terminvorschlag prüfen und anlegen')); ?></button>
            <p id="bq-proposal-result" role="status" aria-live="polite"></p>
            <ul id="bq-calendar-sources" class="bq-source-status" aria-label="<?php p($l->t('Vollständigkeit der geprüften Kalenderquellen')); ?>"></ul>
            <label>Beginn
                <input name="startsOn" type="date" required placeholder="tt.mm.jjjj">
            </label>
            <label>Ende
                <input name="endsOn" type="date" required placeholder="tt.mm.jjjj">
            </label>
            <label><?php p($l->t('Reguläre Plätze')); ?><input name="capacity" type="number" min="1" max="10" required value="<?php p((string)($settings['defaultCapacity'] ?? 10)); ?>">
            </label>
            <button type="submit" class="primary"><?php p($l->t('Entwurf anlegen')); ?></button>
        </form>
        </section>

        <section class="bq-runs" aria-labelledby="bq-year-proposal-title">
            <h2 id="bq-year-proposal-title">Jahresvorschau</h2>
            <form class="bq-inline-form" data-year-proposal-form>
                <label>Planungsjahr
                    <input name="proposalYear" type="number" min="2000" max="2200" required value="<?php p(date('Y')); ?>">
                </label>
                <button type="submit"><?php p($l->t('Jahr vollständig prüfen')); ?></button>
            </form>
            <p id="bq-year-proposal-status" role="status" aria-live="polite"><?php p($l->t('Noch keine Jahresvorschau erstellt.')); ?></p>
            <div class="bq-table-wrap">
                <table>
                    <thead><tr><th><?php p($l->t('Monat')); ?></th><th>Vorschlag</th><th><?php p($l->t('Konflikte/Status')); ?></th></tr></thead>
                    <tbody id="bq-year-proposal-rows"></tbody>
                </table>
            </div>
        </section>
        </section>
        <?php endif; ?>

    <section class="bq-notice" aria-labelledby="bq-recruitment-title">
        <h2 id="bq-recruitment-title">Teilnehmerinnen aus Recruitment</h2>
        <p><?php p($l->t('Maximal zehn reguläre Plätze, keine Warteliste. Das Personalreferat ordnet Bewerberinnen in Filzmann Recruitment zu und kann sie zwischen früheren und späteren BQs umbuchen.')); ?></p>
        <p><?php p($l->t('Nachholplätze werden ausschließlich für einzelne Curriculum-Module geplant und verändern die reguläre BQ-Kapazität nicht.')); ?></p>
    </section>

    <section class="bq-notice" aria-labelledby="bq-calendar-title">
        <h2 id="bq-calendar-title">Kalenderstatus</h2>
        <p><?php p($l->t('Automatische Vorschläge werden erst als konfliktfrei bezeichnet, wenn eine vollständige Ferien-, Feiertags- und Sperrtagsquelle vorliegt.')); ?></p>
    </section>
    </section>
    <?php endif; ?>

    <?php if ($capabilities['planning']): ?>
    <section id="bq-panel-templates" class="bq-tab-panel" role="tabpanel" aria-labelledby="bq-tab-templates"<?php if ($activeTab !== 'vorlagen'): ?> hidden<?php endif; ?>>
        <section class="bq-templates-head" aria-labelledby="bq-templates-title">
            <h2 id="bq-templates-title"><?php p($l->t('Curriculum-Vorlagen')); ?></h2>
            <?php if ($curriculumTemplates === []): ?>
            <p class="bq-empty"><?php p($l->t('Noch keine Curriculum-Vorlage gespeichert.')); ?></p>
            <?php else: ?>
            <div class="bq-templates-bar" data-templates-bar data-selected-template-key="<?php p((string)$selectedTemplateKey); ?>" data-selected-template-title="<?php p((string)($curriculumTemplate['title'] ?? '')); ?>" data-template-version="<?php p((string)$selectedTemplateMeta['version']); ?>" data-template-module-count="<?php p((string)$selectedTemplateMeta['moduleCount']); ?>">
                <label for="bq-template-select"><?php p($l->t('Aktive Vorlage')); ?></label>
                <select id="bq-template-select" data-template-select aria-label="<?php p($l->t('Aktive Vorlage')); ?>">
                <?php foreach ($curriculumTemplates as $template): ?>
                    <option value="<?php p((string)($template['key'] ?? '')); ?>"<?php if ((string)($template['key'] ?? '') === $selectedTemplateKey): ?> selected<?php endif; ?>><?php p((string)($template['title'] ?? '')); ?></option>
                <?php endforeach; ?>
                    <option value="__new"><?php p($l->t('+ Neue Vorlage …')); ?></option>
                </select>
                <span class="bq-template-meta" data-template-meta><?php p($l->t('Version %s · %s Modul', [(string)$selectedTemplateMeta['version'], (string)$selectedTemplateMeta['moduleCount']])); ?></span>
                <button type="button" class="bq-ibf-icon-btn" data-template-delete aria-label="<?php p($l->t('Vorlage löschen')); ?>" title="<?php p($l->t('Vorlage löschen')); ?>"<?php if ((string)$selectedTemplateKey === 'central'): ?> disabled<?php endif; ?>><span class="icon icon-delete" aria-hidden="true"></span></button>
                <form id="bq-template-title-form" class="bq-form bq-template-title-form" data-curriculum-template-form data-endpoint="/api/curriculum-template" data-method="PUT" aria-label="<?php p($l->t('Bezeichnung der Vorlage')); ?>">
                    <label for="bq-template-title-input"><?php p($l->t('Bezeichnung der Vorlage')); ?></label>
                    <input id="bq-template-title-input" name="title" maxlength="128" required value="<?php p((string)($curriculumTemplate['title'] ?? 'Basisqualifizierung')); ?>">
                    <input name="expectedVersion" type="hidden" value="<?php p((string)($curriculumTemplate['version'] ?? 0)); ?>">
                    <button type="submit" class="primary"><?php p($l->t('Vorlagenname speichern')); ?></button>
                </form>
            </div>
            <?php endif; ?>
        </section>
        <section class="bq-card bq-planer-card" data-planer aria-labelledby="bq-templates-title">
            <div class="bq-planer-day-times">
                <label><?php p($l->t('Tagesbeginn (alle Tage)')); ?> <input type="time" data-planer-day-time="start" value="<?php p($planerDayTimes['start']); ?>" aria-label="<?php p($l->t('Tagesbeginn (alle Tage)')); ?>"></label>
                <span aria-hidden="true">–</span>
                <label><?php p($l->t('Tagesende (alle Tage)')); ?> <input type="time" data-planer-day-time="end" value="<?php p($planerDayTimes['end']); ?>" aria-label="<?php p($l->t('Tagesende (alle Tage)')); ?>"></label>
            </div>
            <div class="bq-planer">
                <div class="bq-planer-side">
                <button type="button" data-planer-new class="button bq-planer-new-btn"><?php p($l->t('Neues Modul')); ?></button>
                <details class="bq-planer-pool" data-planer-zone data-day-index="" data-planer-pool open aria-expanded="true">
                    <summary><span class="bq-planer-pool-title"><?php p($l->t('Modul-Pool (ungeplant)')); ?></span> <span class="bq-planer-pool-count" data-planer-pool-count><?php p((string)count($poolModules ?? [])); ?></span></summary>
                    <?php foreach (($poolModules ?? []) as $module): ?><?php if (($module['id'] ?? 0) > 0): ?>
                    <div class="bq-planer-module" draggable="true" tabindex="0" data-planer-module data-module-id="<?php p((string)($module['moduleId'] ?? $module['id'] ?? 0)); ?>" data-global-module-id="<?php p((string)($module['moduleId'] ?? $module['id'] ?? 0)); ?>" data-day-index="" data-starts-at="" data-color="<?php p((string)($module['color'] ?? '')); ?>" data-title="<?php p((string)($module['title'] ?? '')); ?>" data-minutes="<?php p((string)($module['minutes'] ?? 0)); ?>" title="<?php p($l->t('Pfeiltasten ←/→: Tag wechseln, ↑/↓: Startzeit um 15 Minuten')); ?>">
                        <span class="bq-planer-chip" data-planer-chip<?php if (($module['color'] ?? '') !== ''): ?> style="background-color: <?php p((string)$module['color']); ?>;"<?php endif; ?> aria-hidden="true"></span>
                        <span class="bq-planer-module-title"><?php p((string)($module['title'] ?? '')); ?> (<?php p((string)($module['minutes'] ?? 0)); ?> <?php p($l->t('Min.')); ?>)</span>
                        <button type="button" class="bq-ibf-icon-btn" data-planer-edit aria-label="<?php p($l->t('Modul bearbeiten')); ?>" title="<?php p($l->t('Modul bearbeiten')); ?>"><span class="icon icon-edit" aria-hidden="true"></span></button>
                    </div>
                    <?php endif; ?><?php endforeach; ?>
                </details>
                </div>
                <div class="bq-planer-scroll" tabindex="0" role="region" aria-label="<?php p($l->t('Wochentabelle horizontal scrollen')); ?>" data-workday-count="<?php p((string)$planerWorkdayCount); ?>">
                <?php /* Eine einzige Tabellenzeile: eine Spalte pro Kurstag (1..workdayCount), Sonntag-Marker dazwischen. */ ?>
                <div class="bq-planer-week" data-planer-week data-range-start="<?php p((string)$planerRangeStart); ?>" data-range-end="<?php p((string)$planerRangeEnd); ?>" data-px-per-min="<?php p((string)$planerPxPerMin); ?>" style="grid-template-columns: <?php p($planerGridColumns); ?>; width: max-content; min-width: 100%;">
                    <?php /* Header-Zeile spannt ueber die GESAMTE Breite (inkl. Bereich ueber der Zeitlegende): display:contents-Wrapper, Auto-Placement Zeile 1. */ ?>
                    <div class="bq-planer-week-head">
                        <div class="bq-planer-head-axis" aria-hidden="true"></div>
                <?php foreach ($planerColumns as $col): ?>
                    <?php
                    $wdNum = $col['weekday'];
                    $wdName = $planerWeekdays[$wdNum];
                    $dayIndex = $col['dayIndex']; // null = Sonntag-Marker (kein Kurstag)
                    $inSpan = $dayIndex !== null;
                    $isSunday = $wdNum === 7;
                    ?>
                        <div class="bq-planer-day-head<?php if ($inSpan): ?> bq-planer-day-span<?php endif; ?><?php if ($isSunday): ?> bq-planer-day-sunday<?php endif; ?>">
                            <h3><?php p($l->t($wdName)); ?></h3><?php if ($inSpan): ?><span class="bq-planer-day-index"><?php p($l->t('Tag %s', [(string)$dayIndex])); ?></span><?php endif; ?>
                        </div>
                <?php endforeach; ?>
                    </div>
                    <?php /* Zeitlegende startet UNTER der Header-Zeile (Zeile 2, Spalte 1) — keine L-Kante mehr. */ ?>
                    <div class="bq-planer-time-axis" aria-hidden="true">
                        <?php foreach ($planerHourTicks as $planerHourIdx => $hour): ?>
                        <?php $planerHourTopPct = $planerHourTickCount > 1 ? round((($hour - $planerRangeStart) / 60) / ($planerHourTickCount - 1) * 1000) / 10 : 0; ?>
                        <span class="bq-planer-hour-label" style="top: <?php p((string)$planerHourTopPct); ?>%"><?php p($planerClockOf($hour)); ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php foreach ($planerColumns as $col): ?>
                    <?php
                    $wdNum = $col['weekday'];
                    $dayStart = $planerDayStartMin;
                    $dayEnd = $planerDayEndMin;
                    // Konkreter Kurstag 1..workdayCount; Sonntag-Marker ohne day_index.
                    $dayIndex = $col['dayIndex'];
                    $inSpan = $dayIndex !== null;
                    $isSunday = $wdNum === 7;
                    $disabled = !$inSpan || $isSunday;
                    ?>
                    <div class="bq-planer-day<?php if ($inSpan): ?> bq-planer-day-span<?php endif; ?><?php if ($isSunday): ?> bq-planer-day-sunday<?php endif; ?>">
                        <div class="bq-planer-day-canvas" data-planer-zone data-day-index="<?php p((string)($inSpan ? $dayIndex : '')); ?>" data-weekday="<?php p((string)$wdNum); ?>" data-day-start="<?php p((string)$dayStart); ?>" data-day-end="<?php p((string)$dayEnd); ?>"<?php if ($inSpan): ?> data-in-span="1"<?php endif; ?><?php if ($disabled): ?> data-planer-disabled="1" aria-disabled="true"<?php endif; ?>>
                        <?php
                        // Z16: kompakte, nicht-lineare Anordnung — Bloecke eines Kurstags
                        // werden nach Startzeit sortiert kompakt gestapelt (flzcalendar-artig).
                        $colModules = array_values(array_filter($curriculumTemplateModules, static fn ($m) => $inSpan && ($m['id'] ?? 0) > 0 && (int)($m['dayIndex'] ?? 0) === $dayIndex));
                        usort($colModules, static function ($a, $b) use ($planerMinutesOf) {
                            $sa = $planerMinutesOf($a['startsAt'] ?? null) ?? PHP_INT_MAX;
                            $sb = $planerMinutesOf($b['startsAt'] ?? null) ?? PHP_INT_MAX;
                            return $sa <=> $sb;
                        });
                        foreach ($colModules as $module): ?><?php
                            $blockStart = $planerMinutesOf($module['startsAt'] ?? null) ?? $dayStart;
                            $blockMinutes = max(1, (int)($module['minutes'] ?? 0));
                        ?>
                        <div class="bq-planer-module bq-planer-block" draggable="true" tabindex="0" data-planer-module data-module-id="<?php p((string)($module['id'] ?? 0)); ?>" data-global-module-id="<?php p((string)($module['moduleId'] ?? $module['id'] ?? 0)); ?>" data-day-index="<?php p((string)$dayIndex); ?>" data-starts-at="<?php p((string)($module['startsAt'] ?? '')); ?>" data-color="<?php p((string)($module['color'] ?? '')); ?>" data-title="<?php p((string)($module['title'] ?? '')); ?>" data-minutes="<?php p((string)$blockMinutes); ?>" title="<?php p($l->t('Pfeiltasten ←/→: Tag wechseln, ↑/↓: Startzeit um 15 Minuten')); ?>">
                            <button type="button" class="bq-planer-time-btn bq-planer-time-btn-up" data-planer-earlier draggable="false" aria-label="<?php p($l->t('Startzeit 15 Minuten früher')); ?>" title="<?php p($l->t('Startzeit 15 Minuten früher')); ?>"><span class="bq-planer-chevron bq-planer-chevron-up" aria-hidden="true"></span></button>
                            <span class="bq-planer-chip" data-planer-chip<?php if (($module['color'] ?? '') !== ''): ?> style="background-color: <?php p((string)$module['color']); ?>;"<?php endif; ?> aria-hidden="true"></span>
                            <span class="bq-planer-module-line"><span class="bq-planer-module-title"><?php p((string)($module['title'] ?? '')); ?></span><span class="bq-planer-module-time"><?php p($planerClockOf($blockStart) . '–' . $planerClockOf($blockStart + $blockMinutes) . ' · ' . $blockMinutes . ' ' . $l->t('Min.')); ?></span></span>
                            <button type="button" class="bq-ibf-icon-btn" data-planer-edit draggable="false" aria-label="<?php p($l->t('Modul bearbeiten')); ?>" title="<?php p($l->t('Modul bearbeiten')); ?>"><span class="icon icon-edit" aria-hidden="true"></span></button>
                            <button type="button" class="bq-planer-time-btn bq-planer-time-btn-down" data-planer-later draggable="false" aria-label="<?php p($l->t('Startzeit 15 Minuten später')); ?>" title="<?php p($l->t('Startzeit 15 Minuten später')); ?>"><span class="bq-planer-chevron bq-planer-chevron-down" aria-hidden="true"></span></button>
                        </div>
                        <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
                </div>
            </div>
        </section>
        <div id="bq-planer-dialog" data-planer-dialog role="dialog" aria-modal="true" aria-labelledby="bq-planer-dialog-title" hidden>
            <form class="bq-card bq-form" data-planer-form data-endpoint="/api/curriculum-template/modules" data-method="POST">
                <h3 id="bq-planer-dialog-title"><?php p($l->t('Neues Modul')); ?></h3>
                <p><label for="bq-planer-new-title"><?php p($l->t('Modultitel')); ?></label>
                <input type="text" id="bq-planer-new-title" name="title" required maxlength="128"></p>
                <p><label for="bq-planer-new-minutes"><?php p($l->t('Dauer in Minuten')); ?></label>
                <input type="number" id="bq-planer-new-minutes" name="minutes" min="1" max="600" required value="45"></p>
                <p><label for="bq-planer-new-color"><?php p($l->t('Farbe')); ?></label>
                <input type="color" id="bq-planer-new-color" name="color" value="#4a90d9"></p>
                <p><label for="bq-planer-new-day-index"><?php p($l->t('Kurstag (optional)')); ?></label>
                <select id="bq-planer-new-day-index" name="dayIndex">
                    <option value="" selected><?php p($l->t('Keiner (Pool)')); ?></option>
                    <?php for ($dayIdx = 1; $dayIdx <= $planerWorkdayCount; $dayIdx++): ?><option value="<?php p((string)$dayIdx); ?>"><?php p($l->t('Tag %s', [(string)$dayIdx])); ?></option><?php endfor; ?>
                </select></p>
                <p class="bq-inline-actions">
                    <button type="submit" class="primary"><?php p($l->t('Modul anlegen')); ?></button>
                    <button type="button" data-planer-dialog-close><?php p($l->t('Abbrechen')); ?></button>
                    <button type="button" class="bq-ibf-icon-btn" data-planer-module-delete hidden aria-label="<?php p($l->t('Modul löschen')); ?>" title="<?php p($l->t('Modul löschen')); ?>"><span class="icon icon-delete" aria-hidden="true"></span></button>
                </p>
                <p role="status" aria-live="polite" data-planer-dialog-status></p>
            </form>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($capabilities['teaching'] || $capabilities['pfkPool']): ?>
    <section id="bq-panel-lecturers" class="bq-tab-panel" role="tabpanel" aria-labelledby="bq-tab-lecturers"<?php if ($activeTab !== 'lecturers'): ?> hidden<?php endif; ?>>
        <section class="bq-runs" aria-labelledby="bq-assignments-title">
            <h2 id="bq-assignments-title"><?php p($l->t('Dozentinnen-Zuordnungen')); ?></h2>
            <p><?php p($l->t('Welche Dozentin ist welchem Durchlauf und Modul zugeordnet; Haupt-PFK je Durchlauf.')); ?></p>
            <?php if ($runs === []): ?>
            <p class="bq-empty"><?php p($l->t('Noch keine Durchläufe vorhanden.')); ?></p>
            <?php else: ?>
            <div class="bq-table-wrap" tabindex="0" role="region" aria-label="<?php p($l->t('Dozentinnen-Zuordnungen')); ?>">
            <table id="bq-lecturer-assignments">
                <thead><tr><th scope="col"><?php p($l->t('Durchlauf')); ?></th><th scope="col"><?php p($l->t('Haupt-PFK')); ?></th><th scope="col"><?php p($l->t('Modul')); ?></th><th scope="col"><?php p($l->t('Dozentin')); ?></th></tr></thead>
                <tbody>
                <?php foreach ($runs as $assignRun): ?>
                    <?php $assignLead = $lecturersById[(int)($assignRun['leadLecturerId'] ?? 0)] ?? null; ?>
                    <?php foreach (($assignRun['modules'] ?? []) as $assignModule): ?>
                    <tr>
                        <td><?php p((string)$assignRun['label']); ?></td>
                        <td><?php p($assignLead === null ? $l->t('noch nicht festgelegt') : $lecturerLabel($assignLead)); ?></td>
                        <td><?php p((string)$assignModule['title']); ?></td>
                        <td><?php $assignModuleLecturer = $lecturersById[(int)($assignModule['lecturerId'] ?? 0)] ?? $assignLead; p($assignModuleLecturer === null ? $l->t('Haupt-PFK offen') : $lecturerLabel($assignModuleLecturer)); ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <?php endif; ?>
        </section>
        <section class="bq-runs" aria-labelledby="bq-lecturers-title">
            <h2 id="bq-lecturers-title">Dozentinnenpool</h2>
            <div class="bq-grid">
                <?php if ($capabilities['pfkPool']): ?>
                <form class="bq-card bq-form" data-endpoint="/api/lecturers" data-method="POST">
                    <h3>Interne PFK aufnehmen</h3>
                    <input name="kind" type="hidden" value="internal">
                    <input name="displayName" type="hidden" value="">
                    <input name="email" type="hidden" value="">
                    <label>PFK suchen <input name="nextcloudUid" maxlength="64" required autocomplete="off" list="bq-pfk-candidates" data-pfk-search data-pfk-options="bq-pfk-candidates" data-pfk-status="bq-pfk-search-status" placeholder="Name oder Nextcloud-UID"></label>
                    <datalist id="bq-pfk-candidates"></datalist>
                    <p id="bq-pfk-search-status" role="status" aria-live="polite"><?php p($l->t('Die Auswahl ist auf vorhandene Mitglieder der Organigrammrolle Pflegefachkräfte begrenzt.')); ?></p>
                    <button type="submit">PFK aufnehmen</button>
                </form>
                <?php endif; ?>
                <?php if ($capabilities['teaching']): ?>
                <form class="bq-card bq-form" data-endpoint="/api/lecturers" data-method="POST">
                    <h3><?php p($l->t('Externe Dozentin aufnehmen')); ?></h3>
                    <input name="kind" type="hidden" value="external">
                    <input name="nextcloudUid" type="hidden" value="">
                    <label>Name <input name="displayName" maxlength="128" required></label>
                    <label>E-Mail <input name="email" type="email" maxlength="254" required></label>
                    <button type="submit"><?php p($l->t('Dozentin aufnehmen')); ?></button>
                </form>
                <?php endif; ?>
            </div>
            <?php if ($lecturers === []): ?><p class="bq-empty"><?php p($l->t('Noch keine Dozentinnen im Pool.')); ?></p><?php endif; ?>
            <?php if ($lecturers !== []): ?>
                <div class="bq-table-wrap"><table>
                    <caption><?php p($l->t('Dozentinnenstatus. Aktiv bedeutet für neue Zuordnungen auswählbar; inaktiv bewahrt bestehende Planungsbezüge, verhindert aber neue Zuordnungen.')); ?></caption>
                    <thead><tr><th>Typ</th><th>Referenz</th><th>Kontakt</th><th><?php p($l->t('Status')); ?></th></tr></thead>
                    <tbody><?php foreach ($lecturers as $lecturer): ?><tr>
                        <td><?php p(($lecturer['kind'] ?? '') === 'internal' ? 'Interne PFK' : 'Extern'); ?></td>
                        <td><?php p($lecturerLabel($lecturer)); ?></td>
                        <td><?php p((string)($lecturer['email'] ?? '–')); ?></td>
                        <td>
                            <?php $canChangeLecturer = ($lecturer['kind'] ?? '') === 'internal' ? $capabilities['pfkPool'] : $capabilities['teaching']; ?>
                            <?php if ($canChangeLecturer): ?>
                            <form class="bq-inline-form" data-endpoint="/api/lecturers/<?php p((string)$lecturer['id']); ?>/status" data-method="POST">
                                <input name="version" type="hidden" value="<?php p((string)$lecturer['version']); ?>">
                                <label><span class="bq-visually-hidden"><?php p($l->t('Dozentinnenstatus für')); ?><?php p($lecturerLabel($lecturer)); ?></span>
                                    <select name="targetStatus">
                                        <option value="active" <?php if ($lecturer['active'] ?? false): ?>selected<?php endif; ?>>Aktiv</option>
                                        <option value="inactive" <?php if (!($lecturer['active'] ?? false)): ?>selected<?php endif; ?>>Inaktiv</option>
                                    </select>
                                </label>
                                <button type="submit"><?php p($l->t('Status speichern')); ?></button>
                            </form>
                            <?php else: ?><?php p(($lecturer['active'] ?? false) ? 'Aktiv' : 'Inaktiv'); ?><?php endif; ?>
                        </td>
                    </tr><?php endforeach; ?></tbody>
                </table></div>
            <?php endif; ?>
        </section>

        <?php if ($capabilities['teaching']): ?>
        <section class="bq-runs" aria-labelledby="bq-requests-title">
            <h2 id="bq-requests-title">Externe Anfragen</h2>
            <?php if ($teachingRequests === []): ?><p class="bq-empty"><?php p($l->t('Noch keine externen Dozentinnen angefragt.')); ?></p><?php endif; ?>
            <?php foreach ($teachingRequests as $request): ?>
                <?php $requestLecturer = $lecturersById[(int)$request['lecturerId']] ?? null; ?>
                <article class="bq-request">
                    <p><strong><?php p($moduleLabels[(int)$request['moduleId']] ?? 'Unbekanntes Modul'); ?></strong> · <?php p($requestLecturer === null ? 'Unbekannte Dozentin' : $lecturerLabel($requestLecturer)); ?> · <?php p($requestStatusNames[(string)$request['status']] ?? (string)$request['status']); ?></p>
                    <?php if (($request['status'] ?? '') === 'requested'): ?>
                        <div class="bq-inline-actions">
                            <?php foreach (['confirmed' => 'Zusage erfassen', 'declined' => 'Ablehnung erfassen', 'cancelled' => 'Anfrage absagen'] as $target => $label): ?>
                                <form data-endpoint="/api/teaching-requests/<?php p((string)$request['id']); ?>/transition" data-method="POST">
                                    <input name="targetStatus" type="hidden" value="<?php p($target); ?>">
                                    <input name="version" type="hidden" value="<?php p((string)$request['version']); ?>">
                                    <button type="submit"><?php p($label); ?></button>
                                </form>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif (($request['status'] ?? '') === 'confirmed'): ?>
                        <form data-endpoint="/api/teaching-requests/<?php p((string)$request['id']); ?>/transition" data-method="POST">
                            <input name="targetStatus" type="hidden" value="cancelled">
                            <input name="version" type="hidden" value="<?php p((string)$request['version']); ?>">
                            <button type="submit">Zusage absagen</button>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </section>
        <?php endif; ?>
    </section>
    <?php endif; ?>
    <?php endif; ?>

    <?php if (($_['showMissingAdminGrant'] ?? false) || ($_['canManageAdminAccess'] ?? false)): ?>
    <div id="flz-bq-admin-access-overlay" class="flz-shared-overlay" hidden>
        <div class="flz-shared-overlay__panel" role="dialog" aria-modal="true" aria-labelledby="flz-bq-admin-access-overlay-title">
            <div class="flz-shared-overlay__head">
                <h2 id="flz-bq-admin-access-overlay-title"><?php p($l->t('Zeitlich begrenzter Admin-Vollzugriff')); ?></h2>
                <button type="button" id="flz-bq-admin-access-overlay-close" aria-label="<?php p($l->t('Schließen')); ?>" title="<?php p($l->t('Schließen')); ?>">×</button>
            </div>
            <div class="flz-shared-overlay__content">
                <?php if ($_['showMissingAdminGrant'] ?? false): ?>
                    <div class="flz-shared-overlay__warning">
                        <p><strong><?php p($l->t('Kein fachlicher Admin-Vollzugriff.')); ?></strong></p>
                        <p><?php p($l->t('Native Nextcloud-Administration erteilt keinen fachlichen Vollzugriff. Es fehlt eine aktive app-lokale Freigabe.')); ?></p>
                        <p><?php p($l->t('Freigaben können ausschließlich Mitglieder von Datenschutzbeauftragte erteilen oder widerrufen, höchstens für 24 Stunden.')); ?></p>
                    </div>
                <?php endif; ?>
                <?php if ($_['canManageAdminAccess'] ?? false): ?>
                    <section id="flz-bq-full-access" class="bq-card bq-access-card" aria-labelledby="flz-bq-full-access-heading">
                        <h2 id="flz-bq-full-access-heading">Freigabesteuerung</h2>
                        <div class="bq-access-card__content">
                        <p><?php p($l->t('Ausschließlich Mitglieder der Gruppe Datenschutzbeauftragte dürfen aktuellen Nextcloud-Administrationskonten fachlichen Vollzugriff erteilen. Maximal 24 Stunden sind zulässig.')); ?></p>
                        <form id="flz-bq-full-access-form" class="bq-form">
                            <label><?php p($l->t('Admin-Benutzerkennung')); ?><input name="targetUid" required maxlength="64" autocomplete="off"></label>
                            <label>Dauer <select name="durationMinutes" required><option value="60">1 Stunde</option><option value="240">4 Stunden</option><option value="480">8 Stunden</option><option value="1440">24 Stunden</option></select></label>
                            <label><input id="flz-bq-full-access-enabled" name="enabled" type="checkbox" required><?php p($l->t('Vollzugriff für diesen Zeitraum aktivieren')); ?></label>
                            <button type="submit" class="primary"><?php p($l->t('Freigabe aktivieren')); ?></button>
                        </form>
                        <p id="flz-bq-full-access-status" role="status" aria-live="polite"></p>
                        <div class="bq-table-wrap" tabindex="0" role="region" aria-label="<?php p($l->t('Protokollierte Admin-Vollzugriffszeiträume')); ?>"><table><caption><?php p($l->t('Protokollierte Admin-Vollzugriffszeiträume')); ?></caption><thead><tr><th><?php p($l->t('Ziel-Admin')); ?></th><th><?php p($l->t('Freigegeben von')); ?></th><th>Von</th><th>Geplant bis</th><th><?php p($l->t('Tatsächlich bis / Status')); ?></th><th>Aktion</th></tr></thead><tbody id="flz-bq-full-access-history"><tr><td colspan="6"><?php p($l->t('Freigaben werden geladen.')); ?></td></tr></tbody></table></div>
                        </div>
                    </section>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</main>
