<?php

declare(strict_types=1);

use OCA\FlzBqPlanning\AppInfo\Application;

script(Application::APP_ID, 'shared/overlay');
script(Application::APP_ID, 'admin-access');
if ($_['hasBqAccess'] ?? false) {
    script(Application::APP_ID, 'shared/tabs');
    script(Application::APP_ID, 'main');
    script(Application::APP_ID, 'ibf');
}
style(Application::APP_ID, 'style');

$runs = is_array($_['runs'] ?? null) ? $_['runs'] : [];
$settings = is_array($_['settings'] ?? null) ? $_['settings'] : [];
$lecturers = is_array($_['lecturers'] ?? null) ? $_['lecturers'] : [];
$teachingRequests = is_array($_['teachingRequests'] ?? null) ? $_['teachingRequests'] : [];
$capabilities = is_array($_['capabilities'] ?? null) ? $_['capabilities'] : ['admin' => false, 'planning' => false, 'teaching' => false, 'publishing' => false, 'pfkPool' => false];
$curriculumTemplate = is_array($_['curriculumTemplate'] ?? null) ? $_['curriculumTemplate'] : null;
$curriculumTemplateModules = is_array($curriculumTemplate['modules'] ?? null) ? $curriculumTemplate['modules'] : [];
if ($curriculumTemplateModules === []) {
    $curriculumTemplateModules = [['moduleKey' => '', 'title' => '', 'minutes' => '']];
}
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
$weekdayNames = [1 => 'Montag', 2 => 'Dienstag', 3 => 'Mittwoch', 4 => 'Donnerstag', 5 => 'Freitag'];
$statusNames = [
    'draft' => 'Entwurf',
    'published' => 'Veröffentlicht',
    'confirmed' => 'Bestätigt',
    'running' => 'Laufend',
    'completed' => 'Abgeschlossen',
    'cancelled' => 'Abgesagt',
];
$requestStatusNames = ['requested' => 'Angefragt', 'confirmed' => 'Zugesagt', 'declined' => 'Abgelehnt', 'cancelled' => 'Abgesagt'];
?>
<main id="flzbqplanung-app" class="bq-app" aria-labelledby="bq-page-title">
    <div class="orgsuite-host" data-orgsuite data-suite="flz" data-current-app="flzbqplanung"></div>
    <header class="bq-hero">
        <p class="bq-eyebrow">Basisqualifizierung</p>
        <div class="bq-title-row"><h1 id="bq-page-title">BQ-Planer</h1><?php if ($_['showMissingAdminGrant'] ?? false): ?><button type="button" id="bq-admin-grant-warning" class="flz-shared-warn-trigger" aria-haspopup="dialog" aria-expanded="false" aria-controls="flz-bq-admin-access-overlay" aria-label="Fehlender fachlicher Admin-Vollzugriff: Freigabesteuerung im Overlay öffnen"><span aria-hidden="true">⚠</span></button><?php endif; ?></div>
        <p>Termine, Curriculum, Dozentinnen und Praxisreflexionen verlässlich vorbereiten.</p>
    </header>

    <p id="bq-feedback" class="bq-feedback" role="status" aria-live="polite"></p>

    <?php if ($_['showMissingAdminGrant'] ?? false): ?>
        <aside hidden class="bq-access-notice" role="status">
            <strong>Für dieses Administrationskonto ist kein zeitlich begrenzter fachlicher Vollzugriff aktiv.</strong>
            <?php if ($_['showAdminAccessLink'] ?? false): ?><button type="button" data-open-admin-access>Freigabesteuerung öffnen</button><?php endif; ?>
        </aside>
    <?php endif; ?>

    <?php if ($hasBqAccess): ?>
    <nav class="bq-tabs" role="tablist" aria-label="BQ-Planungsbereiche">
        <?php if ($hasRunAccess): ?>
        <button type="button" id="bq-tab-runs" class="bq-tab" role="tab" aria-controls="bq-panel-runs" aria-selected="true" tabindex="0" data-tab-target="bq-panel-runs">Durchläufe</button>
        <?php endif; ?>
        <?php if ($capabilities['teaching'] || $capabilities['pfkPool']): ?><button type="button" id="bq-tab-lecturers" class="bq-tab" role="tab" aria-controls="bq-panel-lecturers" aria-selected="<?php p($hasRunAccess ? 'false' : 'true'); ?>" tabindex="<?php p($hasRunAccess ? '-1' : '0'); ?>" data-tab-target="bq-panel-lecturers">Dozentinnen</button><?php endif; ?>
        <?php if ($capabilities['planning']): ?><button type="button" id="bq-tab-ibf" class="bq-tab" role="tab" aria-controls="bq-panel-ibf" aria-selected="false" tabindex="-1" data-tab-target="bq-panel-ibf"><?php p($l->t('IBF-Fortbildungen')); ?></button><?php endif; ?>
        <?php if ($capabilities['admin']): ?><button type="button" id="bq-tab-settings" class="bq-tab" role="tab" aria-controls="bq-panel-settings" aria-selected="false" tabindex="-1" data-tab-target="bq-panel-settings">Einstellungen</button><?php endif; ?>
    </nav>

    <?php if ($capabilities['planning']): ?>
    <section id="bq-panel-ibf" class="bq-tab-panel" role="tabpanel" aria-labelledby="bq-tab-ibf" hidden>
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
                    <thead><tr><th scope="col"><?php p($l->t('Titel')); ?></th><th scope="col"><?php p($l->t('Termine')); ?></th><th scope="col"><?php p($l->t('Ort')); ?></th><th scope="col"><?php p($l->t('Kapazität')); ?></th><th scope="col"><?php p($l->t('Anmeldeschluss')); ?></th><th scope="col"><?php p($l->t('Anzahl Anmeldungen')); ?></th><th scope="col"><?php p($l->t('Sichtbar')); ?></th><th scope="col"><?php p($l->t('Aktionen')); ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($ibfFortbildungen as $ibfFb): ?>
                    <tr data-ibf-fortbildung data-wp-post-id="<?php p((string)($ibfFb['wpPostId'] ?? 0)); ?>" data-title="<?php p((string)($ibfFb['title'] ?? '')); ?>" data-kurzbeschreibung="<?php p((string)($ibfFb['kurzbeschreibung'] ?? '')); ?>" data-ort="<?php p((string)($ibfFb['ort'] ?? '')); ?>" data-zielgruppe="<?php p((string)($ibfFb['zielgruppe'] ?? '')); ?>" data-kapazitaet="<?php p((string)($ibfFb['kapazitaet'] ?? 0)); ?>" data-anmeldeschluss="<?php p((string)($ibfFb['anmeldeschluss'] ?? '')); ?>" data-sichtbar="<?php p(!empty($ibfFb['sichtbar']) ? '1' : '0'); ?>" data-termine="<?php p((string)json_encode($ibfFb['termine'] ?? [], JSON_UNESCAPED_UNICODE)); ?>" data-anmeldungen="<?php p((string)json_encode($ibfFb['anmeldungen'] ?? [], JSON_UNESCAPED_UNICODE)); ?>">
                        <td><?php p((string)($ibfFb['title'] ?? '')); ?></td>
                        <td><?php foreach (($ibfFb['termine'] ?? []) as $termin): ?><?php p((string)($termin['datum'] ?? '')); ?> <?php p((string)($termin['beginn'] ?? '')); ?>–<?php p((string)($termin['ende'] ?? '')); ?><br><?php endforeach; ?></td>
                        <td><?php p((string)($ibfFb['ort'] ?? '')); ?></td>
                        <td><?php p((string)($ibfFb['kapazitaet'] ?? 0)); ?></td>
                        <td><?php p((string)($ibfFb['anmeldeschluss'] ?? '')); ?></td>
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
                            <p><label for="bq-ibf-fb-kapazitaet"><?php p($l->t('Kapazität')); ?></label>
                            <input type="number" id="bq-ibf-fb-kapazitaet" name="kapazitaet" min="0" max="9999" value="0"></p>
                            <p><label for="bq-ibf-fb-anmeldeschluss"><?php p($l->t('Anmeldeschluss')); ?></label>
                            <input type="date" id="bq-ibf-fb-anmeldeschluss" name="anmeldeschluss"></p>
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
                        <td><?php p((string)($ibfAn['sourceUpdatedAt'] ?? '')); ?></td>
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
    <section id="bq-panel-settings" class="bq-tab-panel" role="tabpanel" aria-labelledby="bq-tab-settings" hidden>
        <section class="bq-grid" aria-label="BQ-Konfiguration">
        <form class="bq-card bq-form" data-endpoint="/api/settings" data-method="PUT">
            <h2>Planungsregeln</h2>
            <label>Arbeitstage
                <input name="workdayCount" type="number" min="1" max="30" required value="<?php p((string)($settings['workdayCount'] ?? 7)); ?>">
            </label>
            <label>Startwochentag
                <select name="startWeekday">
                    <?php foreach ($weekdayNames as $weekday => $name): ?>
                        <option value="<?php p((string)$weekday); ?>" <?php if ($weekday === (int)($settings['startWeekday'] ?? 5)): ?>selected<?php endif; ?>><?php p($name); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Standardkapazität
                <input name="defaultCapacity" type="number" min="1" max="10" required value="<?php p((string)($settings['defaultCapacity'] ?? 10)); ?>">
            </label>
            <label>Praxisreflexionen nach Monaten
                <input name="reflectionMonthOffsets" inputmode="numeric" required value="<?php p(implode(',', $settings['reflectionMonthOffsets'] ?? [1, 3, 4])); ?>">
            </label>
            <label>Brückentage
                <input name="bridgeDays" inputmode="numeric" value="<?php p(implode(',', $settings['bridgeDays'] ?? [])); ?>" placeholder="2026-05-15,2026-12-24">
                <small>Kommagetrennte Daten im Format JJJJ-MM-TT.</small>
            </label>
            <button type="submit" class="primary">Regeln speichern</button>
        </form>
        </section>
    </section>
    <?php endif; ?>

    <?php if ($hasRunAccess): ?>
    <section id="bq-panel-runs" class="bq-tab-panel" role="tabpanel" aria-labelledby="bq-tab-runs">
        <?php if ($capabilities['planning']): ?>
        <form class="bq-card bq-form" data-curriculum-template-form data-endpoint="/api/curriculum-template" data-method="PUT">
            <h2>Zentrale Curriculum-Vorlage</h2>
            <p>Die Vorlage enthält nur Reihenfolge, Titel und Dauer der Module. Änderungen an der Vorlage gelten nur für neue Durchläufe; vorhandene Durchlauf-Snapshots bleiben unverändert. Neue Snapshots sind zunächst noch nicht terminiert.</p>
            <p><strong><?php p($curriculumTemplate === null ? 'Noch keine Vorlage gespeichert.' : 'Aktuelle Version ' . (string)$curriculumTemplate['version']); ?></strong></p>
            <input name="expectedVersion" type="hidden" value="<?php p((string)($curriculumTemplate['version'] ?? 0)); ?>">
            <label>Bezeichnung der Vorlage
                <input name="title" maxlength="128" required value="<?php p((string)($curriculumTemplate['title'] ?? 'Basisqualifizierung')); ?>">
            </label>
            <div class="bq-table-wrap" tabindex="0" role="region" aria-label="Module der zentralen Curriculum-Vorlage">
                <table class="bq-curriculum-template-table">
                    <thead><tr><th>Modulschlüssel</th><th>Titel</th><th>Minuten</th><th>Reihenfolge und Entfernung</th></tr></thead>
                    <tbody id="bq-curriculum-template-modules">
                    <?php foreach ($curriculumTemplateModules as $module): ?>
                        <tr data-curriculum-module-row>
                            <td><label><span class="bq-visually-hidden">Stabiler Modulschlüssel</span><input name="moduleKey[]" pattern="[a-z0-9][a-z0-9-]{0,63}" maxlength="64" required value="<?php p((string)($module['moduleKey'] ?? '')); ?>"></label></td>
                            <td><label><span class="bq-visually-hidden">Modultitel</span><input name="moduleTitle[]" maxlength="128" required value="<?php p((string)($module['title'] ?? '')); ?>"></label></td>
                            <td><label><span class="bq-visually-hidden">Moduldauer in Minuten</span><input name="moduleMinutes[]" type="number" min="1" max="600" required value="<?php p((string)($module['minutes'] ?? '')); ?>"></label></td>
                            <td><div class="bq-inline-actions">
                                <button type="button" data-curriculum-move="up">Nach oben</button>
                                <button type="button" data-curriculum-move="down">Nach unten</button>
                                <button type="button" data-curriculum-remove>Entfernen</button>
                            </div></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="bq-inline-actions">
                <button type="button" data-add-curriculum-module>Modul hinzufügen</button>
                <button type="submit" class="primary">Vorlage speichern</button>
            </div>
        </form>
        <template id="bq-curriculum-module-template">
            <tr data-curriculum-module-row>
                <td><label><span class="bq-visually-hidden">Stabiler Modulschlüssel</span><input name="moduleKey[]" pattern="[a-z0-9][a-z0-9-]{0,63}" maxlength="64" required></label></td>
                <td><label><span class="bq-visually-hidden">Modultitel</span><input name="moduleTitle[]" maxlength="128" required></label></td>
                <td><label><span class="bq-visually-hidden">Moduldauer in Minuten</span><input name="moduleMinutes[]" type="number" min="1" max="600" required></label></td>
                <td><div class="bq-inline-actions">
                    <button type="button" data-curriculum-move="up">Nach oben</button>
                    <button type="button" data-curriculum-move="down">Nach unten</button>
                    <button type="button" data-curriculum-remove>Entfernen</button>
                </div></td>
            </tr>
        </template>

        <section class="bq-grid" aria-label="Neuen BQ-Durchlauf vorbereiten">
        <form class="bq-card bq-form" data-proposal-form>
            <h2>Monat vorschlagen</h2>
            <label>Planungsmonat
                <input name="proposalMonth" type="month" required>
            </label>
            <button type="submit">Terminvorschlag prüfen</button>
            <p id="bq-proposal-result" role="status" aria-live="polite"></p>
            <button type="button" id="bq-proposal-accept" data-proposal-accept hidden><?php p($l->t('Vorschlag übernehmen')); ?></button>
            <ul id="bq-calendar-sources" class="bq-source-status" aria-label="Vollständigkeit der geprüften Kalenderquellen"></ul>
        </form>

        <form class="bq-card bq-form" data-endpoint="/api/runs" data-method="POST">
            <h2>Durchlauf anlegen</h2>
            <p class="bq-hint"><?php p($l->t('Bezeichnung wird automatisch vergeben (Schema: BQ JJJJ-MM).')); ?></p>
            <label>Beginn
                <input name="startsOn" type="date" required>
            </label>
            <label>Ende
                <input name="endsOn" type="date" required>
            </label>
            <label>Reguläre Plätze
                <input name="capacity" type="number" min="1" max="10" required value="<?php p((string)($settings['defaultCapacity'] ?? 10)); ?>">
            </label>
            <button type="submit" class="primary">Entwurf anlegen</button>
        </form>
        </section>
        <?php endif; ?>

        <section class="bq-runs" aria-labelledby="bq-year-proposal-title">
            <h2 id="bq-year-proposal-title">Jahresvorschau</h2>
            <form class="bq-inline-form" data-year-proposal-form>
                <label>Planungsjahr
                    <input name="proposalYear" type="number" min="2000" max="2200" required value="<?php p(date('Y')); ?>">
                </label>
                <button type="submit">Jahr vollständig prüfen</button>
            </form>
            <p id="bq-year-proposal-status" role="status" aria-live="polite">Noch keine Jahresvorschau erstellt.</p>
            <div class="bq-table-wrap">
                <table>
                    <thead><tr><th>Monat</th><th>Vorschlag</th><th>Konflikte/Status</th></tr></thead>
                    <tbody id="bq-year-proposal-rows"></tbody>
                </table>
            </div>
        </section>

    <section class="bq-notice" aria-labelledby="bq-recruitment-title">
        <h2 id="bq-recruitment-title">Teilnehmerinnen aus Recruitment</h2>
        <p>Maximal zehn reguläre Plätze, keine Warteliste. Das Personalreferat ordnet Bewerberinnen in Filzmann Recruitment zu und kann sie zwischen früheren und späteren BQs umbuchen.</p>
        <p>Nachholplätze werden ausschließlich für einzelne Curriculum-Module geplant und verändern die reguläre BQ-Kapazität nicht.</p>
    </section>

    <section class="bq-runs" aria-labelledby="bq-runs-title">
        <h2 id="bq-runs-title">BQ-Durchläufe</h2>
        <?php if ($runs === []): ?>
            <p class="bq-empty">Noch keine Durchläufe angelegt.</p>
        <?php endif; ?>
        <?php foreach ($runs as $run): ?>
            <?php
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
                        <p><?php p((string)$run['startsOn']); ?> bis <?php p((string)$run['endsOn']); ?> · <?php p((string)$run['capacity']); ?>/10 reguläre Plätze</p>
                        <p>Haupt-PFK: <?php
                            $lead = $lecturersById[(int)($run['leadLecturerId'] ?? 0)] ?? null;
                            p($lead === null ? 'noch nicht festgelegt' : $lecturerLabel($lead));
                        ?></p>
                    </div>
                    <span class="bq-badge"><?php p($statusNames[(string)$run['status']] ?? (string)$run['status']); ?></span>
                </header>

                <?php if (($run['status'] ?? '') === 'draft' && $capabilities['planning']): ?>
                    <details class="bq-module-editor">
                        <summary>Durchlauf bearbeiten</summary>
                        <form class="bq-module-form" data-endpoint="/api/runs/<?php p((string)$run['id']); ?>" data-method="PUT">
                            <input name="version" type="hidden" value="<?php p((string)$run['version']); ?>">
                            <label>Bezeichnung <input name="label" maxlength="128" required value="<?php p((string)$run['label']); ?>"></label>
                            <label>Beginn <input name="startsOn" type="date" required value="<?php p((string)$run['startsOn']); ?>"></label>
                            <label>Ende <input name="endsOn" type="date" required value="<?php p((string)$run['endsOn']); ?>"></label>
                            <label>Reguläre Plätze <input name="capacity" type="number" min="1" max="10" required value="<?php p((string)$run['capacity']); ?>"></label>
                            <button type="submit">Durchlauf speichern</button>
                        </form>
                    </details>
                <?php endif; ?>

                <div class="bq-table-wrap">
                    <table>
                        <thead><tr><th>Modul</th><th>Termin</th><th>Dauer</th><th>Dozentin</th><th>Nachholplätze</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach (($run['modules'] ?? []) as $moduleIndex => $module): ?>
                            <tr>
                                <td><?php p((string)$module['title']); ?></td>
                                <td><?php if (($module['scheduleStatus'] ?? '') === 'unscheduled'): ?><span class="bq-state">Noch nicht terminiert</span><?php else: ?><?php p((string)$module['date']); ?>, <?php p((string)$module['startsAt']); ?>–<?php p((string)$module['endsAt']); ?><?php endif; ?></td>
                                <td><?php p((string)$module['minutes']); ?> Minuten</td>
                                <td><?php
                                    $moduleLecturer = $lecturersById[(int)($module['lecturerId'] ?? 0)] ?? $lead;
                                    p($moduleLecturer === null ? 'Haupt-PFK offen' : $lecturerLabel($moduleLecturer));
                                ?></td>
                                <td><?php p((string)$module['additionalCapacity']); ?></td>
                                <td>
                                    <?php if (($module['scheduleStatus'] ?? '') === 'unscheduled'): ?>Termin offen<?php elseif (isset($conflictingModuleIds[(int)$module['id']])): ?><span class="bq-conflict">Terminüberschneidung</span><?php else: ?>Keine Überschneidung<?php endif; ?>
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
                            <summary>Modul bearbeiten: <?php p((string)$module['title']); ?></summary>
                            <form class="bq-module-form" data-endpoint="/api/runs/<?php p((string)$run['id']); ?>/modules/<?php p((string)$module['id']); ?>" data-method="PUT">
                                <input name="runVersion" type="hidden" value="<?php p((string)$run['version']); ?>">
                                <input name="moduleVersion" type="hidden" value="<?php p((string)$module['version']); ?>">
                                <label>Titel <input name="title" maxlength="128" required value="<?php p((string)$module['title']); ?>"></label>
                                <label>Datum <input name="date" type="date" required value="<?php p((string)$module['date']); ?>"></label>
                                <label>Beginn <input name="startsAt" type="time" required value="<?php p((string)$module['startsAt']); ?>"></label>
                                <label>Ende <input name="endsAt" type="time" required value="<?php p((string)$module['endsAt']); ?>"></label>
                                <label>Minuten <input name="minutes" type="number" min="1" max="600" required value="<?php p((string)$module['minutes']); ?>"></label>
                                <label>Nachholplätze <input name="additionalCapacity" type="number" min="0" max="10" required value="<?php p((string)$module['additionalCapacity']); ?>"></label>
                                <button type="submit">Änderungen speichern</button>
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
                        <label>Modulschlüssel <input name="moduleKey" pattern="[a-z0-9][a-z0-9-]{0,63}" required placeholder="pflege-1"></label>
                        <label>Titel <input name="title" maxlength="128" required placeholder="Pflege 1"></label>
                        <label>Datum <input name="date" type="date" required></label>
                        <label>Beginn <input name="startsAt" type="time" required></label>
                        <label>Ende <input name="endsAt" type="time" required></label>
                        <label>Minuten <input name="minutes" type="number" min="1" max="600" required></label>
                        <label>Nachholplätze <input name="additionalCapacity" type="number" min="0" max="10" value="0" required></label>
                        <button type="submit">Modul hinzufügen</button>
                    </form>
                    <?php endif; ?>
                    <?php if ($capabilities['teaching'] && $externalLecturers !== []): ?>
                        <?php foreach (($run['modules'] ?? []) as $module): ?>
                            <form class="bq-inline-form" data-endpoint="/api/modules/<?php p((string)$module['id']); ?>/teaching-requests" data-method="POST">
                                <input name="runVersion" type="hidden" value="<?php p((string)$run['version']); ?>">
                                <input name="moduleVersion" type="hidden" value="<?php p((string)$module['version']); ?>">
                                <label>Externe Dozentin für <?php p((string)$module['title']); ?>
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
                        <button type="submit" class="primary">Terminplanung veröffentlichen</button>
                    </form>
                    <?php endif; ?>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>

    <section class="bq-notice" aria-labelledby="bq-calendar-title">
        <h2 id="bq-calendar-title">Kalenderstatus</h2>
        <p>Automatische Vorschläge werden erst als konfliktfrei bezeichnet, wenn eine vollständige Ferien-, Feiertags- und Sperrtagsquelle vorliegt.</p>
    </section>
    </section>
    <?php endif; ?>

    <?php if ($capabilities['teaching'] || $capabilities['pfkPool']): ?>
    <section id="bq-panel-lecturers" class="bq-tab-panel" role="tabpanel" aria-labelledby="bq-tab-lecturers" <?php if ($hasRunAccess): ?>hidden<?php endif; ?>>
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
                    <p id="bq-pfk-search-status" role="status" aria-live="polite">Die Auswahl ist auf vorhandene Mitglieder der Organigrammrolle Pflegefachkräfte begrenzt.</p>
                    <button type="submit">PFK aufnehmen</button>
                </form>
                <?php endif; ?>
                <?php if ($capabilities['teaching']): ?>
                <form class="bq-card bq-form" data-endpoint="/api/lecturers" data-method="POST">
                    <h3>Externe Dozentin aufnehmen</h3>
                    <input name="kind" type="hidden" value="external">
                    <input name="nextcloudUid" type="hidden" value="">
                    <label>Name <input name="displayName" maxlength="128" required></label>
                    <label>E-Mail <input name="email" type="email" maxlength="254" required></label>
                    <button type="submit">Dozentin aufnehmen</button>
                </form>
                <?php endif; ?>
            </div>
            <?php if ($lecturers === []): ?><p class="bq-empty">Noch keine Dozentinnen im Pool.</p><?php endif; ?>
            <?php if ($lecturers !== []): ?>
                <div class="bq-table-wrap"><table>
                    <caption>Dozentinnenstatus. Aktiv bedeutet für neue Zuordnungen auswählbar; inaktiv bewahrt bestehende Planungsbezüge, verhindert aber neue Zuordnungen.</caption>
                    <thead><tr><th>Typ</th><th>Referenz</th><th>Kontakt</th><th>Status</th></tr></thead>
                    <tbody><?php foreach ($lecturers as $lecturer): ?><tr>
                        <td><?php p(($lecturer['kind'] ?? '') === 'internal' ? 'Interne PFK' : 'Extern'); ?></td>
                        <td><?php p($lecturerLabel($lecturer)); ?></td>
                        <td><?php p((string)($lecturer['email'] ?? '–')); ?></td>
                        <td>
                            <?php $canChangeLecturer = ($lecturer['kind'] ?? '') === 'internal' ? $capabilities['pfkPool'] : $capabilities['teaching']; ?>
                            <?php if ($canChangeLecturer): ?>
                            <form class="bq-inline-form" data-endpoint="/api/lecturers/<?php p((string)$lecturer['id']); ?>/status" data-method="POST">
                                <input name="version" type="hidden" value="<?php p((string)$lecturer['version']); ?>">
                                <label><span class="bq-visually-hidden">Dozentinnenstatus für <?php p($lecturerLabel($lecturer)); ?></span>
                                    <select name="targetStatus">
                                        <option value="active" <?php if ($lecturer['active'] ?? false): ?>selected<?php endif; ?>>Aktiv</option>
                                        <option value="inactive" <?php if (!($lecturer['active'] ?? false)): ?>selected<?php endif; ?>>Inaktiv</option>
                                    </select>
                                </label>
                                <button type="submit">Status speichern</button>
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
            <?php if ($teachingRequests === []): ?><p class="bq-empty">Noch keine externen Dozentinnen angefragt.</p><?php endif; ?>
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
                <h2 id="flz-bq-admin-access-overlay-title">Zeitlich begrenzter Admin-Vollzugriff</h2>
                <button type="button" id="flz-bq-admin-access-overlay-close" aria-label="Schließen" title="Schließen">×</button>
            </div>
            <div class="flz-shared-overlay__content">
                <?php if ($_['showMissingAdminGrant'] ?? false): ?>
                    <div class="flz-shared-overlay__warning">
                        <p><strong>Kein fachlicher Admin-Vollzugriff.</strong></p>
                        <p>Native Nextcloud-Administration erteilt keinen fachlichen Vollzugriff. Es fehlt eine aktive app-lokale Freigabe.</p>
                        <p>Freigaben können ausschließlich Mitglieder von Datenschutzbeauftragte erteilen oder widerrufen, höchstens für 24 Stunden.</p>
                    </div>
                <?php endif; ?>
                <?php if ($_['canManageAdminAccess'] ?? false): ?>
                    <section id="flz-bq-full-access" class="bq-card bq-access-card" aria-labelledby="flz-bq-full-access-heading">
                        <h2 id="flz-bq-full-access-heading">Freigabesteuerung</h2>
                        <div class="bq-access-card__content">
                        <p>Ausschließlich Mitglieder der Gruppe Datenschutzbeauftragte dürfen aktuellen Nextcloud-Administrationskonten fachlichen Vollzugriff erteilen. Maximal 24 Stunden sind zulässig.</p>
                        <form id="flz-bq-full-access-form" class="bq-form">
                            <label>Admin-Benutzerkennung <input name="targetUid" required maxlength="64" autocomplete="off"></label>
                            <label>Dauer <select name="durationMinutes" required><option value="60">1 Stunde</option><option value="240">4 Stunden</option><option value="480">8 Stunden</option><option value="1440">24 Stunden</option></select></label>
                            <label><input id="flz-bq-full-access-enabled" name="enabled" type="checkbox" required> Vollzugriff für diesen Zeitraum aktivieren</label>
                            <button type="submit" class="primary">Freigabe aktivieren</button>
                        </form>
                        <p id="flz-bq-full-access-status" role="status" aria-live="polite"></p>
                        <div class="bq-table-wrap" tabindex="0" role="region" aria-label="Protokollierte Admin-Vollzugriffszeiträume"><table><caption>Protokollierte Admin-Vollzugriffszeiträume</caption><thead><tr><th>Ziel-Admin</th><th>Freigegeben von</th><th>Von</th><th>Geplant bis</th><th>Tatsächlich bis / Status</th><th>Aktion</th></tr></thead><tbody id="flz-bq-full-access-history"><tr><td colspan="6">Freigaben werden geladen.</td></tr></tbody></table></div>
                        </div>
                    </section>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</main>
