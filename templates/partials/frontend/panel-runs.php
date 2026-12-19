    <?php if ($hasRunAccess): ?>
    <section id="bq-panel-runs" class="bq-tab-panel" role="tabpanel" aria-labelledby="bq-tab-runs"<?php if ($activeTab !== 'runs'): ?> hidden<?php endif; ?> data-runs-months="<?php p($runsMonthsJson); ?>">
        <?php if ($capabilities['planning']): ?>
        <input type="hidden" id="bq-runs-months" value="<?php p($runsMonthsJson); ?>">
        <?php endif; ?>

        <?php /* Z39: Zentrale Ansicht „Jahresübersicht" — Durchlauf-Liste und Jahrestabelle in EINER Sektion */ ?>
    <section class="bq-year-overview" id="bq-year-overview" aria-labelledby="bq-year-overview-title">
        <h2 id="bq-year-overview-title"><?php p($l->t('Jahresübersicht')); ?></h2>
        <?php if ($runs === []): ?>
            <p class="bq-empty"><?php p($l->t('Noch keine Durchläufe angelegt.')); ?></p>
        <?php endif; ?>
        <?php /* Z40: Run-Karten entfernt — die Jahrestabelle ist die einzige Darstellung der Durchläufe.
               Edit/Löschen nur ueber die Run-Zeile in der Tabelle (data-run-edit, JS-gerendert);
               die Run-Overlays (Z37) hängen zentral pro Run an diesem Container. */ ?>
        <?php /* Z42: Container selbst NICHT hidden — sonst bleibt das Overlay trotz hidden=false unsichtbar. Jedes Overlay traegt sein eigenes hidden. */ ?>
        <div class="bq-run-overlays">
        <?php foreach ($runs as $run): ?>
                <?php if (($run['status'] ?? '') === 'draft' && $capabilities['planning']): ?>
                <div class="bq-overlay" data-run-overlay="<?php p((string)$run['id']); ?>" role="dialog" aria-modal="true" aria-label="<?php p($l->t('Durchlauf bearbeiten')); ?>" hidden data-run-end="<?php p((string)$run['endsOn']); ?>">
                    <div class="bq-overlay-dialog">
                    <div class="bq-run-overlay-head">
                    <button type="button" class="bq-overlay-close" data-close-overlay aria-label="<?php p($l->t('Overlay schließen')); ?>" title="<?php p($l->t('Overlay schließen')); ?>">×</button>
                    <?php /* Z50: Lösch-Button für den Durchlauf (Nachfrage mit Konsequenztext je nach Zeitraum) */ ?>
                    <button type="button" class="flz-icon-btn bq-icon-btn bq-icon-btn-danger flz-icon-btn--danger bq-run-delete" data-run-delete="<?php p((string)$run['id']); ?>" data-run-label="<?php p((string)$run['label']); ?>" aria-label="<?php p($l->t('Durchlauf löschen')); ?>" title="<?php p($l->t('Durchlauf löschen')); ?>"><span class="icon icon-delete" aria-hidden="true"></span></button>
                    <?php /* Z47: Haupt-PFK als kompakte Zeile in der Kopfzeile des Run-Editors (Z45.4 bleibt erhalten) */ ?>
                    <?php if (($run['status'] ?? '') === 'draft' && $capabilities['teaching'] && $internalLecturers !== []): ?>
                    <form class="bq-inline-form bq-run-lead-head" data-endpoint="/api/runs/<?php p((string)$run['id']); ?>/lead-lecturer" data-method="POST" data-run-lead-form="<?php p((string)$run['id']); ?>">
                        <input name="version" type="hidden" value="<?php p((string)$run['version']); ?>">
                        <label><?php p($l->t('Verantwortliche PFK')); ?>
                            <select name="lecturerId" required data-run-lead-select="<?php p((string)$run['id']); ?>">
                                <?php foreach ($internalLecturers as $lecturer): ?>
                                    <option value="<?php p((string)$lecturer['id']); ?>"<?php if ((int)($run['leadLecturerId'] ?? 0) === (int)$lecturer['id']): ?> selected<?php endif; ?>><?php p($lecturerLabel($lecturer)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <button type="submit"><?php p($l->t('Verantwortliche PFK festlegen')); ?></button>
                        <span class="bq-run-lead-current" data-run-lead-current="<?php p((string)$run['id']); ?>"><?php p($l->t('Aktuell:')); ?> <?php $curLead = $lecturersById[(int)($run['leadLecturerId'] ?? 0)] ?? null; p($curLead === null ? $l->t('noch nicht festgelegt') : $lecturerLabel($curLead)); ?></span>
                    </form>
                    <?php else: ?>
                    <p class="bq-run-lead-static"><?php p($l->t('Verantwortliche PFK')); ?>: <?php
                        $lead = $lecturersById[(int)($run['leadLecturerId'] ?? 0)] ?? null;
                        p($lead === null ? $l->t('noch nicht festgelegt') : $lecturerLabel($lead));
                    ?></p>
                    <?php endif; ?>
                    </div>
                    <p><?php p($flzDatumDe((string)$run['startsOn'])); ?> bis <?php p($flzDatumDe((string)$run['endsOn'])); ?> · <?php p((string)$run['capacity']); ?><?php p($l->t('/10 reguläre Plätze')); ?></p>
                    <?php /* Z43: Run ohne zugewiesene Curriculum-Vorlage -> zuerst Template-Picker anzeigen */ ?>
                    <?php if (($run['needsTemplate'] ?? false) && ($capabilities['planning'] ?? false)): ?>
                    <div class="bq-run-template-picker" data-run-template-picker="<?php p((string)$run['id']); ?>" role="dialog" aria-modal="true" aria-label="<?php p($l->t('Curriculum-Vorlage wählen')); ?>">
                        <h3><?php p($l->t('Curriculum-Vorlage wählen')); ?></h3>
                        <p><?php p($l->t('Diesem BQ-Durchlauf ist noch keine Curriculum-Vorlage zugeordnet. Bitte wählen Sie eine bestehende Vorlage (deren Module als Snapshot übernommen werden) oder „Leere Vorlage“.')); ?></p>
                        <label><?php p($l->t('Vorlage')); ?>
                            <select data-run-template-select="<?php p((string)$run['id']); ?>" data-version="<?php p((string)$run['version']); ?>">
                                <?php foreach (($templateChoices ?? []) as $choice): ?>
                                <option value="<?php p((string)$choice['key']); ?>"><?php p((string)$choice['title']); ?> (<?php p($l->t('Version %s', [(string)$choice['version']])); ?>, <?php p($l->t('%s Module', [(string)$choice['moduleCount']])); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <p class="bq-inline-actions flz-buttonset">
                            <button type="button" class="primary" data-run-template-choose="<?php p((string)$run['id']); ?>"><?php p($l->t('Vorlage übernehmen')); ?></button>
                            <button type="button" data-run-template-empty="<?php p((string)$run['id']); ?>"><?php p($l->t('Leere Vorlage')); ?></button>
                        </p>
                        <p role="status" aria-live="polite" data-run-template-status="<?php p((string)$run['id']); ?>"></p>
                    </div>
                    <?php endif; ?>
                    <div data-run-editor="<?php p((string)$run['id']); ?>"<?php if (($run['needsTemplate'] ?? false) && ($capabilities['planning'] ?? false)): ?> hidden<?php endif; ?>>
                        <form class="bq-module-form" data-endpoint="/api/runs/<?php p((string)$run['id']); ?>" data-method="PUT">
                            <input name="version" type="hidden" value="<?php p((string)$run['version']); ?>">
                            <label>Bezeichnung <input name="label" maxlength="128" required value="<?php p((string)$run['label']); ?>"></label>
                            <label>Beginn <input name="startsOn" type="date" required placeholder="tt.mm.jjjj" value="<?php p((string)$run['startsOn']); ?>"></label>
                            <label>Ende <input name="endsOn" type="date" required placeholder="tt.mm.jjjj" value="<?php p((string)$run['endsOn']); ?>"></label>
                            <label><?php p($l->t('Reguläre Plätze')); ?><input name="capacity" type="number" min="1" max="10" required value="<?php p((string)$run['capacity']); ?>"></label>
                            <button type="submit"><?php p($l->t('Durchlauf speichern')); ?></button>
                        </form>
                        <?php
                        // Z36.2/Z51: Run-Curriculum-Editor — Kurstag-Folge ab Run-Beginn,
                        // day_index 1..N; SONNTAGE als dünne Marker dazwischen (dayIndex null,
                        // 44px, disabled) — identisch zum Vorlagen-Planer (Z11/Z14).
                        $runColumns = [];
                        try {
                            $runCursor = new DateTimeImmutable((string)$run['startsOn']);
                            $runEndDate = new DateTimeImmutable((string)$run['endsOn']);
                            $runIdx = 0;
                            while ($runCursor <= $runEndDate && $runIdx < $planerWorkdayCount && count($runColumns) < 40) {
                                if ((int)$runCursor->format('N') === 7) {
                                    // Z51: Sonntag zaehlt nicht als Kurstag — reiner Marker
                                    $runColumns[] = ['weekday' => 7, 'dayIndex' => null, 'date' => $runCursor->format('Y-m-d')];
                                } else {
                                    $runIdx++;
                                    $runColumns[] = [
                                        'dayIndex' => $runIdx,
                                        'date' => $runCursor->format('Y-m-d'),
                                        'weekday' => (int)$runCursor->format('N'),
                                    ];
                                }
                                $runCursor = $runCursor->modify('+1 day');
                            }
                        } catch (Throwable) {
                            $runColumns = [];
                        }
                        $runDayStart = (string)($planerDayTimes['start'] ?? '08:00');
                        $runDayEnd = (string)($planerDayTimes['end'] ?? '16:00');
                        ?>
                        <?php
                        // Z43: Run-Editor nutzt DENSELBEN Planer wie der Vorlagen-Tab — gleiche
                        // Klassen (bq-planer-*) und gleiche JS-Hooks (data-planer-*); der Run-
                        // Scope traegt zusaetzlich data-run-planer="<id>"/data-run-version.
                        $runPoolModules = array_values(array_filter($run['modules'] ?? [], static fn ($m) => ($m['dayIndex'] ?? null) === null));
                        // Z51: Grid wie im Vorlagen-Planer — Sonntag-Marker schmal (44px)
                        $runGridColumns = '52px ' . implode(' ', array_map(static fn (array $c): string => $c['dayIndex'] === null ? '44px' : '140px', $runColumns));
                        $runWorkdayCount = max(1, count(array_filter($runColumns, static fn (array $c): bool => $c['dayIndex'] !== null)));
                        ?>
                        <div class="bq-planer bq-run-planer" data-planer data-run-planer="<?php p((string)$run['id']); ?>" data-run-version="<?php p((string)$run['version']); ?>" data-run-start="<?php p((string)($run['startsOn'] ?? '')); ?>">
                            <div class="bq-planer-side">
                                <button type="button" data-planer-new class="button bq-planer-new-btn"><?php p($l->t('Neues Modul')); ?></button>
                                <details class="bq-planer-pool flz-details" data-planer-pool data-planer-zone data-day-index="" open aria-expanded="true">
                                    <summary><span class="bq-planer-pool-title"><?php p($l->t('Modul-Pool (ungeplant)')); ?></span> <span class="bq-planer-pool-count" data-planer-pool-count><?php p((string)count($runPoolModules)); ?></span></summary>
                                    <?php foreach ($runPoolModules as $poolModule): ?>
                                    <div class="bq-planer-module" draggable="true" tabindex="0" data-planer-module data-module-id="<?php p((string)$poolModule['id']); ?>" data-day-index="" data-starts-at="" data-module-version="<?php p((string)($poolModule['version'] ?? 0)); ?>" data-date="<?php p((string)($poolModule['date'] ?? '')); ?>" data-additional-capacity="<?php p((string)($poolModule['additionalCapacity'] ?? 0)); ?>" data-color="<?php p((string)($poolModule['color'] ?? '')); ?>" data-title="<?php p((string)$poolModule['title']); ?>" data-minutes="<?php p((string)$poolModule['minutes']); ?>" data-lecturer-mode="<?php p((string)($poolModule['lecturerMode'] ?? '')); ?>" data-lecturer-id="<?php p((string)($poolModule['lecturerId'] ?? '')); ?>" data-lecturer-external="<?php p((string)($poolModule['lecturerExternal'] ?? '')); ?>" title="<?php p($l->t('Pfeiltasten ←/→: Tag wechseln, ↑/↓: Startzeit um 15 Minuten')); ?>">
                                        <span class="bq-planer-chip" data-planer-chip<?php if (($poolModule['color'] ?? '') !== ''): ?> style="background-color: <?php p((string)$poolModule['color']); ?>;"<?php endif; ?> aria-hidden="true"></span>
                                        <span class="bq-planer-module-title"><?php p((string)$poolModule['title']); ?> (<?php p((string)$poolModule['minutes']); ?> <?php p($l->t('Min.')); ?>)</span><?php if (($lbl = $moduleLecturerLabel($poolModule)) !== ''): ?><span class="bq-planer-module-lecturer" data-planer-lecturer><?php p($lbl); ?></span><?php endif; ?>
                                        <button type="button" class="flz-icon-btn bq-icon-btn" data-planer-edit aria-label="<?php p($l->t('Modul bearbeiten')); ?>" title="<?php p($l->t('Modul bearbeiten')); ?>"><span class="icon icon-rename" aria-hidden="true"></span></button>
                                    </div>
                                    <?php endforeach; ?>
                                </details>
                            </div>
                            <div class="bq-planer-scroll" tabindex="0" role="region" aria-label="<?php p($l->t('Kurstage des Durchlaufs horizontal scrollen')); ?>" data-workday-count="<?php p((string)$runWorkdayCount); ?>">
                                <div class="bq-planer-week" data-planer-week data-range-start="<?php p((string)$planerRangeStart); ?>" data-range-end="<?php p((string)$planerRangeEnd); ?>" data-px-per-min="<?php p((string)$planerPxPerMin); ?>" style="grid-template-columns: <?php p($runGridColumns); ?>; width: max-content; min-width: 100%;">
                                    <div class="bq-planer-week-head">
                                        <div class="bq-planer-head-axis" aria-hidden="true"></div>
                                        <?php foreach ($runColumns as $runCol): ?>
                                        <?php
                                        $runWd = $runCol['weekday'];
                                        $runDayIndex = $runCol['dayIndex']; // null = Sonntag-Marker
                                        $runInSpan = $runDayIndex !== null;
                                        $runIsSunday = $runWd === 7;
                                        $runIsSaturday = $runWd === 6;
                                        ?>
                                        <div class="bq-planer-day-head<?php if ($runInSpan): ?> bq-planer-day-span<?php endif; ?><?php if ($runIsSunday): ?> bq-planer-day-sunday<?php endif; ?><?php if ($runIsSaturday): ?> bq-planer-day-saturday<?php endif; ?>"<?php if ($runIsSaturday): ?> data-day="sat"<?php endif; ?>>
                                            <h3><?php p($l->t($planerWeekdays[$runWd] ?? ($weekdayNames[$runWd] ?? ''))); ?>, <?php p($flzDatumDe($runCol['date'])); ?></h3><?php if ($runInSpan): ?><span class="bq-planer-day-index"><?php p($l->t('Tag %s', [(string)$runDayIndex])); ?></span><?php endif; ?>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="bq-planer-time-axis" aria-hidden="true">
                                        <?php foreach ($planerHourTicks as $hour): ?>
                                        <?php $hourTopPct = $planerHourTickCount > 1 ? round((($hour - $planerRangeStart) / 60) / ($planerHourTickCount - 1) * 1000) / 10 : 0; ?>
                                        <span class="bq-planer-hour-label" style="top: <?php p((string)$hourTopPct); ?>%"><?php p($planerClockOf($hour)); ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php foreach ($runColumns as $runCol): ?>
                                    <?php
                                    $runWd = $runCol['weekday'];
                                    $runDayIndex = $runCol['dayIndex']; // null = Sonntag-Marker (kein Kurstag, nicht belegbar)
                                    $runInSpan = $runDayIndex !== null;
                                    $runIsSunday = $runWd === 7;
                                    $runIsSaturday = $runWd === 6;
                                    $runDisabled = !$runInSpan;
                                    ?>
                                    <div class="bq-planer-day<?php if ($runInSpan): ?> bq-planer-day-span<?php endif; ?><?php if ($runIsSunday): ?> bq-planer-day-sunday<?php endif; ?><?php if ($runIsSaturday): ?> bq-planer-day-saturday<?php endif; ?>"<?php if ($runIsSaturday): ?> data-day="sat"<?php endif; ?>>
                                        <div class="bq-planer-day-canvas" data-planer-zone data-day-index="<?php p((string)($runInSpan ? $runDayIndex : '')); ?>" data-weekday="<?php p((string)$runWd); ?>"<?php if ($runIsSaturday): ?> data-day="sat"<?php endif; ?> data-day-start="<?php p((string)$planerDayStartMin); ?>" data-day-end="<?php p((string)$planerDayEndMin); ?>"<?php if ($runInSpan): ?> data-in-span="1"<?php endif; ?><?php if ($runDisabled): ?> data-planer-disabled="1" aria-disabled="true"<?php endif; ?>>
                                        <?php
                                        $runColModules = array_values(array_filter($run['modules'] ?? [], static fn ($m) => $runInSpan && (int)($m['dayIndex'] ?? 0) === (int)$runDayIndex));
                                        usort($runColModules, static function ($a, $b) use ($planerMinutesOf) {
                                            return ($planerMinutesOf($a['startsAt'] ?? null) ?? PHP_INT_MAX) <=> ($planerMinutesOf($b['startsAt'] ?? null) ?? PHP_INT_MAX);
                                        });
                                        foreach ($runColModules as $planModule): ?><?php
                                            $blockStart = $planerMinutesOf($planModule['startsAt'] ?? null) ?? $planerDayStartMin;
                                            $blockMinutes = max(1, (int)($planModule['minutes'] ?? 0));
                                        ?>
                                            <div class="bq-planer-module bq-planer-block" draggable="true" tabindex="0" data-planer-module data-module-id="<?php p((string)$planModule['id']); ?>" data-day-index="<?php p((string)$runDayIndex); ?>" data-starts-at="<?php p((string)($planModule['startsAt'] ?? '')); ?>" data-module-version="<?php p((string)($planModule['version'] ?? 0)); ?>" data-date="<?php p((string)($planModule['date'] ?? '')); ?>" data-additional-capacity="<?php p((string)($planModule['additionalCapacity'] ?? 0)); ?>" data-color="<?php p((string)($planModule['color'] ?? '')); ?>" data-title="<?php p((string)$planModule['title']); ?>" data-minutes="<?php p((string)$blockMinutes); ?>" data-lecturer-mode="<?php p((string)($planModule['lecturerMode'] ?? '')); ?>" data-lecturer-id="<?php p((string)($planModule['lecturerId'] ?? '')); ?>" data-lecturer-external="<?php p((string)($planModule['lecturerExternal'] ?? '')); ?>" title="<?php p($l->t('Pfeiltasten ←/→: Tag wechseln, ↑/↓: Startzeit um 15 Minuten')); ?>">
                                                <button type="button" class="bq-planer-time-btn bq-planer-time-btn-up" data-planer-earlier draggable="false" aria-label="<?php p($l->t('Startzeit 15 Minuten früher')); ?>" title="<?php p($l->t('Startzeit 15 Minuten früher')); ?>"><span class="bq-planer-chevron bq-planer-chevron-up" aria-hidden="true"></span></button>
                                                <span class="bq-planer-chip" data-planer-chip<?php if (($planModule['color'] ?? '') !== ''): ?> style="background-color: <?php p((string)$planModule['color']); ?>;"<?php endif; ?> aria-hidden="true"></span>
                                                <span class="bq-planer-module-line"><span class="bq-planer-module-titlerow"><span class="bq-planer-module-title"><?php p((string)$planModule['title']); ?></span><?php if (($lbl = $moduleLecturerLabel($planModule)) !== ''): ?><span class="bq-planer-module-lecturer" data-planer-lecturer><?php p($lbl); ?></span><?php endif; ?></span><span class="bq-planer-module-time"><?php p($planerClockOf($blockStart) . '–' . $planerClockOf($blockStart + $blockMinutes) . ' · ' . $blockMinutes . ' ' . $l->t('Min.')); ?></span></span>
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
                        <div class="bq-run-planer-dialog" data-planer-dialog role="dialog" aria-modal="true" aria-labelledby="bq-run-planer-dialog-title-<?php p((string)$run['id']); ?>" hidden>
                            <form class="bq-card flz-box bq-form" data-planer-form data-endpoint="/api/runs/<?php p((string)$run['id']); ?>/modules" data-method="POST">
                                <input name="runVersion" type="hidden" value="<?php p((string)$run['version']); ?>">
                                <h3 id="bq-run-planer-dialog-title-<?php p((string)$run['id']); ?>"><?php p($l->t('Neues Modul')); ?></h3>
                                <p><label><?php p($l->t('Modultitel')); ?></label>
                                <input type="text" name="title" required maxlength="128"></p>
                                <p><label><?php p($l->t('Dauer in Minuten')); ?></label>
                                <input type="number" name="minutes" min="1" max="600" required value="45"></p>
                                <p><label><?php p($l->t('Farbe')); ?></label>
                                <input type="color" name="color" value="#4a90d9"></p>
                                <?php /* Z46: eine Dozentinnen-Auswahl — 'lead' = Haupt-PFK des Runs, sonst aktive externe Dozentinnen; kein Freitext mehr */ ?>
                                <p><label for="bq-run-planer-lecturer-<?php p((string)$run['id']); ?>"><?php p($l->t('Dozentin')); ?></label>
                                <select id="bq-run-planer-lecturer-<?php p((string)$run['id']); ?>" name="lecturerId" data-planer-lecturer-select>
                                    <option value=""><?php p($l->t('Keine Dozentin')); ?></option>
                                    <option value="lead"><?php p($l->t('Verantwortliche PFK')); ?><?php $runLeadLecturer = $lecturersById[(int)($run['leadLecturerId'] ?? 0)] ?? null; if ($runLeadLecturer !== null): ?> (<?php p($lecturerLabel($runLeadLecturer)); ?>)<?php endif; ?></option>
                                    <?php foreach ($externalLecturers as $lecturer): ?><option value="<?php p((string)$lecturer['id']); ?>"><?php p($lecturerLabel($lecturer)); ?></option><?php endforeach; ?>
                                </select></p>
                                <p class="bq-inline-actions flz-buttonset">
                                    <button type="submit" class="primary"><?php p($l->t('Modul anlegen')); ?></button>
                                    <button type="button" data-planer-dialog-close><?php p($l->t('Abbrechen')); ?></button>
                                    <button type="button" class="flz-icon-btn bq-icon-btn" data-planer-module-delete hidden aria-label="<?php p($l->t('Modul löschen')); ?>" title="<?php p($l->t('Modul löschen')); ?>"><span class="icon icon-delete" aria-hidden="true"></span></button>
                                </p>
                                <p role="status" aria-live="polite" data-planer-dialog-status></p>
                            </form>
                        </div>

                <?php endif; ?>

                <?php /* Z47: Legacy-Modul-Tabelle, "Modul bearbeiten"-Karten, Modul-hinzufügen- und teaching-requests-Formulare entfernt — Modul-Bearbeitung ausschliesslich ueber den Planer (Z43) */ ?>
                <?php if (($run['status'] ?? '') === 'draft' && $capabilities['publishing']): ?>
                    <form data-endpoint="/api/runs/<?php p((string)$run['id']); ?>/publish" data-method="POST">
                        <input name="version" type="hidden" value="<?php p((string)$run['version']); ?>">
                        <button type="submit" class="primary"><?php p($l->t('Terminplanung veröffentlichen')); ?></button>
                    </form>
                <?php endif; ?>
                    </div><!-- /data-run-editor -->
                </div>
                </div><!-- Z44: schliesst das Run-Overlay (data-run-overlay) — sonst landet die Jahrestabelle im hidden Overlay -->
        <?php endforeach; ?>
        </div>

        <?php if ($capabilities['planning']): ?>

        <p class="bq-planning-actions">
                <button type="button" class="button" data-open-overlay="bq-create-overlay"><?php p($l->t('Neuen Durchlauf anlegen')); ?></button>
                <button type="button" class="button" data-open-overlay="bq-info-overlay"><?php p($l->t('Weitere Informationen')); ?></button>
            </p>
        <div class="bq-overlay" data-overlay="bq-create-overlay" role="dialog" aria-modal="true" aria-label="<?php p($l->t('Neuen Durchlauf anlegen')); ?>" hidden>
            <div class="bq-overlay-dialog">
            <button type="button" class="bq-overlay-close" data-close-overlay aria-label="<?php p($l->t('Overlay schließen')); ?>" title="<?php p($l->t('Overlay schließen')); ?>">×</button>
        <form class="bq-card flz-box bq-form" data-endpoint="/api/runs" data-method="POST" id="bq-run-create-form">
            <h2><?php p($l->t('Durchlauf anlegen')); ?></h2>
            <p class="bq-hint"><?php p($l->t('Bezeichnung wird automatisch vergeben (Schema: BQ JJJJ-MM).')); ?></p>
            <?php /* Z36.1: Terminvorschlag direkt im Anlageformular — Monat + Button zusammen */ ?>
            <label><?php p($l->t('Planungsmonat')); ?>
                <input name="proposalMonth" type="month">
            </label>
            <?php /* Z48: Vorlagen-Wahl direkt im Anlageformular (Z43-Muster, leer = value="") */ ?>
            <label><?php p($l->t('Vorlage')); ?>
                <select name="templateKey" data-create-template-select>
                    <?php foreach (($templateChoices ?? []) as $choice): ?>
                    <option value="<?php p((string)$choice['key']); ?>"><?php p((string)$choice['title']); ?> (<?php p($l->t('Version %s', [(string)$choice['version']])); ?>, <?php p($l->t('%s Module', [(string)$choice['moduleCount']])); ?>)</option>
                    <?php endforeach; ?>
                    <option value=""><?php p($l->t('Leere Vorlage')); ?></option>
                </select>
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
            </div>
        </div>

        <?php /* Z48: Vorlagen-Auswahl vor dem Uebernehmen eines Vorschlags (Jahrestabelle) — Z43-Muster */ ?>
        <?php if ($capabilities['planning']): ?>
        <div class="bq-overlay" data-accept-template-overlay role="dialog" aria-modal="true" aria-label="<?php p($l->t('Vorlage für neuen Durchlauf wählen')); ?>" hidden>
            <div class="bq-overlay-dialog">
            <button type="button" class="bq-overlay-close" data-close-overlay aria-label="<?php p($l->t('Overlay schließen')); ?>" title="<?php p($l->t('Overlay schließen')); ?>">×</button>
            <h2><?php p($l->t('Vorlage für neuen Durchlauf wählen')); ?></h2>
            <p class="bq-hint" data-accept-template-month></p>
            <label><?php p($l->t('Vorlage')); ?>
                <select name="templateKey" data-accept-template-select>
                    <?php foreach (($templateChoices ?? []) as $choice): ?>
                    <option value="<?php p((string)$choice['key']); ?>"><?php p((string)$choice['title']); ?> (<?php p($l->t('Version %s', [(string)$choice['version']])); ?>, <?php p($l->t('%s Module', [(string)$choice['moduleCount']])); ?>)</option>
                    <?php endforeach; ?>
                    <option value=""><?php p($l->t('Leere Vorlage')); ?></option>
                </select>
            </label>
            <p class="bq-inline-actions flz-buttonset">
                <?php /* Z49: Annehmen (primary) sendet accept mit templateKey; Abbrechen/ESC/x schliessen ohne Request */ ?>
                <button type="button" class="primary" data-accept-confirm><?php p($l->t('Annehmen')); ?></button>
                <button type="button" data-accept-cancel><?php p($l->t('Abbrechen')); ?></button>
            </p>
            <p role="status" aria-live="polite" data-accept-template-status></p>
            </div>
        </div>
        <?php endif; ?>

        <h3 class="bq-year-table-title"><?php p($l->t('Jahrestabelle')); ?></h3>
            <form class="bq-inline-form" id="bq-year-proposal-form" data-year-proposal-form>
                <button type="button" data-year-prev aria-label="<?php p($l->t('Vorheriges Jahr')); ?>" title="<?php p($l->t('Vorheriges Jahr')); ?>">‹</button>
                <label><?php p($l->t('Planungsjahr')); ?>
                    <input name="proposalYear" type="number" min="2000" max="2200" required value="<?php p((string)($_['currentYear'] ?? date('Y'))); ?>">
                </label>
                <button type="button" data-year-next aria-label="<?php p($l->t('Nächstes Jahr')); ?>" title="<?php p($l->t('Nächstes Jahr')); ?>">›</button>
                <button type="submit"><?php p($l->t('Jahr vollständig prüfen')); ?></button>
            </form>
            <p id="bq-year-proposal-status" role="status" aria-live="polite"><?php p($l->t('Noch keine Jahresvorschau erstellt.')); ?></p>
            <div class="bq-table-wrap flz-table-wrap">
                <table class="flz-table">
                    <thead><tr><th><?php p($l->t('Monat')); ?></th><th>Vorschlag</th><th><?php p($l->t('Teilnehmer')); ?></th><th><?php p($l->t('Konflikte/Status')); ?></th></tr></thead>
                    <tbody id="bq-year-proposal-rows"></tbody>
                </table>
            </div>
    </section>
        <?php endif; ?>

    <div class="bq-overlay" data-overlay="bq-info-overlay" role="dialog" aria-modal="true" aria-label="<?php p($l->t('Weitere Informationen')); ?>" hidden>
        <div class="bq-overlay-dialog">
        <button type="button" class="bq-overlay-close" data-close-overlay aria-label="<?php p($l->t('Overlay schließen')); ?>" title="<?php p($l->t('Overlay schließen')); ?>">×</button>
    <section class="bq-notice" aria-labelledby="bq-recruitment-title">
        <h2 id="bq-recruitment-title">Teilnehmerinnen aus Recruitment</h2>
        <p><?php p($l->t('Maximal zehn reguläre Plätze, keine Warteliste. Das Personalreferat ordnet Bewerberinnen in Filzmann Recruitment zu und kann sie zwischen früheren und späteren BQs umbuchen.')); ?></p>
        <p><?php p($l->t('Nachholplätze werden ausschließlich für einzelne Curriculum-Module geplant und verändern die reguläre BQ-Kapazität nicht.')); ?></p>
    </section>

    <section class="bq-notice" aria-labelledby="bq-calendar-title">
        <h2 id="bq-calendar-title">Kalenderstatus</h2>
        <p><?php p($l->t('Automatische Vorschläge werden erst als konfliktfrei bezeichnet, wenn eine vollständige Ferien-, Feiertags- und Sperrtagsquelle vorliegt.')); ?></p>
    </section>
        </div>
    </div>
    </section>
    <?php endif; ?>

