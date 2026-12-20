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
                <button type="button" class="flz-icon-btn bq-icon-btn" data-template-delete aria-label="<?php p($l->t('Vorlage löschen')); ?>" title="<?php p($l->t('Vorlage löschen')); ?>"<?php if ((string)$selectedTemplateKey === 'central'): ?> disabled<?php endif; ?>><span class="icon icon-delete" aria-hidden="true"></span></button>
                <form id="bq-template-title-form" class="bq-form bq-template-title-form" data-curriculum-template-form data-endpoint="/api/curriculum-template" data-method="PUT" aria-label="<?php p($l->t('Bezeichnung der Vorlage')); ?>">
                    <label for="bq-template-title-input"><?php p($l->t('Bezeichnung der Vorlage')); ?></label>
                    <input id="bq-template-title-input" name="title" maxlength="128" required value="<?php p((string)($curriculumTemplate['title'] ?? 'Basisqualifizierung')); ?>">
                    <input name="expectedVersion" type="hidden" value="<?php p((string)($curriculumTemplate['version'] ?? 0)); ?>">
                    <button type="submit" class="primary"><?php p($l->t('Vorlagenname speichern')); ?></button>
                </form>
            </div>
            <?php endif; ?>
        </section>
        <section class="bq-card flz-box bq-planer-card" data-planer aria-labelledby="bq-templates-title">
            <div class="bq-planer-day-times">
                <label><?php p($l->t('Tagesbeginn (alle Tage)')); ?> <input type="time" data-planer-day-time="start" value="<?php p($planerDayTimes['start']); ?>" aria-label="<?php p($l->t('Tagesbeginn (alle Tage)')); ?>"></label>
                <span aria-hidden="true">–</span>
                <label><?php p($l->t('Tagesende (alle Tage)')); ?> <input type="time" data-planer-day-time="end" value="<?php p($planerDayTimes['end']); ?>" aria-label="<?php p($l->t('Tagesende (alle Tage)')); ?>"></label>
            </div>
            <div class="bq-planer">
                <div class="bq-planer-side">
                <button type="button" data-planer-new class="button bq-planer-new-btn"><?php p($l->t('Neues Modul')); ?></button>
                <details class="bq-planer-pool flz-details" data-planer-zone data-day-index="" data-planer-pool open aria-expanded="true">
                    <summary><span class="bq-planer-pool-title"><?php p($l->t('Modul-Pool (ungeplant)')); ?></span> <span class="bq-planer-pool-count" data-planer-pool-count><?php p((string)count($poolModules ?? [])); ?></span></summary>
                    <?php foreach (($poolModules ?? []) as $module): ?><?php if (($module['id'] ?? 0) > 0): ?>
                    <div class="bq-planer-module" draggable="true" tabindex="0" data-planer-module data-module-id="<?php p((string)($module['moduleId'] ?? $module['id'] ?? 0)); ?>" data-global-module-id="<?php p((string)($module['moduleId'] ?? $module['id'] ?? 0)); ?>" data-day-index="" data-starts-at="" data-color="<?php p((string)($module['color'] ?? '')); ?>" data-title="<?php p((string)($module['title'] ?? '')); ?>" data-minutes="<?php p((string)($module['minutes'] ?? 0)); ?>" data-lecturer-mode="<?php p((string)($module['lecturerMode'] ?? '')); ?>" data-lecturer-id="<?php p((string)($module['lecturerId'] ?? '')); ?>" data-lecturer-external="<?php p((string)($module['lecturerExternal'] ?? '')); ?>" title="<?php p($l->t('Pfeiltasten ←/→: Tag wechseln, ↑/↓: Startzeit um 15 Minuten')); ?>">
                        <span class="bq-planer-chip" data-planer-chip<?php if (($module['color'] ?? '') !== ''): ?> style="background-color: <?php p((string)$module['color']); ?>;"<?php endif; ?> aria-hidden="true"></span>
                        <span class="bq-planer-module-title"><?php p((string)($module['title'] ?? '')); ?> (<?php p((string)($module['minutes'] ?? 0)); ?> <?php p($l->t('Min.')); ?>)</span><?php if (($lbl = $moduleLecturerLabel($module)) !== ''): ?><span class="bq-planer-module-lecturer" data-planer-lecturer><?php p($lbl); ?></span><?php endif; ?>
                        <button type="button" class="flz-icon-btn bq-icon-btn" data-planer-edit aria-label="<?php p($l->t('Modul bearbeiten')); ?>" title="<?php p($l->t('Modul bearbeiten')); ?>"><span class="icon icon-rename" aria-hidden="true"></span></button>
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
                    $isSaturday = $wdNum === 6; // Z51: Samstag farblich abgesetzt
                    ?>
                        <div class="bq-planer-day-head<?php if ($inSpan): ?> bq-planer-day-span<?php endif; ?><?php if ($isSunday): ?> bq-planer-day-sunday<?php endif; ?><?php if ($isSaturday): ?> bq-planer-day-saturday<?php endif; ?>"<?php if ($isSaturday): ?> data-day="sat"<?php endif; ?>>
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
                    $isSaturday = $wdNum === 6; // Z51: Samstag farblich abgesetzt
                    $disabled = !$inSpan || $isSunday;
                    ?>
                    <div class="bq-planer-day<?php if ($inSpan): ?> bq-planer-day-span<?php endif; ?><?php if ($isSunday): ?> bq-planer-day-sunday<?php endif; ?><?php if ($isSaturday): ?> bq-planer-day-saturday<?php endif; ?>"<?php if ($isSaturday): ?> data-day="sat"<?php endif; ?>>
                        <div class="bq-planer-day-canvas" data-planer-zone data-day-index="<?php p((string)($inSpan ? $dayIndex : '')); ?>" data-weekday="<?php p((string)$wdNum); ?>"<?php if ($isSaturday): ?> data-day="sat"<?php endif; ?> data-day-start="<?php p((string)$dayStart); ?>" data-day-end="<?php p((string)$dayEnd); ?>"<?php if ($inSpan): ?> data-in-span="1"<?php endif; ?><?php if ($disabled): ?> data-planer-disabled="1" aria-disabled="true"<?php endif; ?>>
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
                        <div class="bq-planer-module bq-planer-block" draggable="true" tabindex="0" data-planer-module data-module-id="<?php p((string)($module['id'] ?? 0)); ?>" data-global-module-id="<?php p((string)($module['moduleId'] ?? $module['id'] ?? 0)); ?>" data-day-index="<?php p((string)$dayIndex); ?>" data-starts-at="<?php p((string)($module['startsAt'] ?? '')); ?>" data-color="<?php p((string)($module['color'] ?? '')); ?>" data-title="<?php p((string)($module['title'] ?? '')); ?>" data-minutes="<?php p((string)$blockMinutes); ?>" data-lecturer-mode="<?php p((string)($module['lecturerMode'] ?? '')); ?>" data-lecturer-id="<?php p((string)($module['lecturerId'] ?? '')); ?>" data-lecturer-external="<?php p((string)($module['lecturerExternal'] ?? '')); ?>" title="<?php p($l->t('Pfeiltasten ←/→: Tag wechseln, ↑/↓: Startzeit um 15 Minuten')); ?>">
                            <button type="button" class="bq-planer-time-btn bq-planer-time-btn-up" data-planer-earlier draggable="false" aria-label="<?php p($l->t('Startzeit 15 Minuten früher')); ?>" title="<?php p($l->t('Startzeit 15 Minuten früher')); ?>"><span class="bq-planer-chevron bq-planer-chevron-up" aria-hidden="true"></span></button>
                            <span class="bq-planer-chip" data-planer-chip<?php if (($module['color'] ?? '') !== ''): ?> style="background-color: <?php p((string)$module['color']); ?>;"<?php endif; ?> aria-hidden="true"></span>
                            <span class="bq-planer-module-line"><span class="bq-planer-module-titlerow"><span class="bq-planer-module-title"><?php p((string)($module['title'] ?? '')); ?></span><?php if (($lbl = $moduleLecturerLabel($module)) !== ''): ?><span class="bq-planer-module-lecturer" data-planer-lecturer><?php p($lbl); ?></span><?php endif; ?></span><span class="bq-planer-module-time"><?php p($planerClockOf($blockStart) . '–' . $planerClockOf($blockStart + $blockMinutes) . ' · ' . $blockMinutes . ' ' . $l->t('Min.')); ?></span></span>
                            <button type="button" class="flz-icon-btn bq-icon-btn" data-planer-edit draggable="false" aria-label="<?php p($l->t('Modul bearbeiten')); ?>" title="<?php p($l->t('Modul bearbeiten')); ?>"><span class="icon icon-rename" aria-hidden="true"></span></button>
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
            <form class="bq-card flz-box bq-form" data-planer-form data-endpoint="/api/curriculum-template/modules" data-method="POST">
                <h3 id="bq-planer-dialog-title"><?php p($l->t('Neues Modul')); ?></h3>
                <p><label for="bq-planer-new-title"><?php p($l->t('Modultitel')); ?></label>
                <input type="text" id="bq-planer-new-title" name="title" required maxlength="128"></p>
                <p><label for="bq-planer-new-minutes"><?php p($l->t('Dauer in Minuten')); ?></label>
                <input type="number" id="bq-planer-new-minutes" name="minutes" min="1" max="600" required value="45"></p>
                <p><label for="bq-planer-new-color"><?php p($l->t('Farbe')); ?></label>
                <input type="color" id="bq-planer-new-color" name="color" value="#4a90d9"></p>
                <?php /* Z46: eine Dozentinnen-Auswahl — 'lead' = zentrale verantwortliche PFK, sonst aktive externe Dozentinnen; kein Freitext mehr */ ?>
                <p><label for="bq-planer-new-lecturer"><?php p($l->t('Dozentin')); ?></label>
                <select id="bq-planer-new-lecturer" name="lecturerId" data-planer-lecturer-select>
                    <option value=""><?php p($l->t('Keine Dozentin')); ?></option>
                    <option value="lead"><?php p($l->t('Verantwortliche PFK')); ?></option>
                    <?php foreach ($externalLecturers as $lecturer): ?><option value="<?php p((string)$lecturer['id']); ?>"><?php p($lecturerLabel($lecturer)); ?></option><?php endforeach; ?>
                </select></p>
                <p><label for="bq-planer-new-day-index"><?php p($l->t('Kurstag (optional)')); ?></label>
                <select id="bq-planer-new-day-index" name="dayIndex">
                    <option value="" selected><?php p($l->t('Keiner (Pool)')); ?></option>
                    <?php for ($dayIdx = 1; $dayIdx <= $planerWorkdayCount; $dayIdx++): ?><option value="<?php p((string)$dayIdx); ?>"><?php p($l->t('Tag %s', [(string)$dayIdx])); ?></option><?php endfor; ?>
                </select></p>
                <p class="bq-inline-actions flz-buttonset">
                    <button type="submit" class="primary"><?php p($l->t('Modul anlegen')); ?></button>
                    <button type="button" data-planer-dialog-close><?php p($l->t('Abbrechen')); ?></button>
                    <button type="button" class="flz-icon-btn bq-icon-btn" data-planer-module-delete hidden aria-label="<?php p($l->t('Modul löschen')); ?>" title="<?php p($l->t('Modul löschen')); ?>"><span class="icon icon-delete" aria-hidden="true"></span></button>
                </p>
                <p role="status" aria-live="polite" data-planer-dialog-status></p>
            </form>
        </div>
    </section>
    <?php endif; ?>

