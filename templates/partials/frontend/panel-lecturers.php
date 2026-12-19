    <?php if ($capabilities['teaching'] || $capabilities['pfkPool']): ?>
    <section id="bq-panel-lecturers" class="bq-tab-panel" role="tabpanel" aria-labelledby="bq-tab-lecturers"<?php if ($activeTab !== 'lecturers'): ?> hidden<?php endif; ?>>
        <?php /* Z53: keine Zuordnungstabelle mehr — Zuordnung passiert ausschließlich in den Modulen (Z46) */ ?>
        <section class="bq-runs" aria-labelledby="bq-lecturers-title">
            <h2 id="bq-lecturers-title">Dozentinnenpool</h2>
            <?php if ($capabilities['pfkPool'] || $capabilities['teaching']): ?>
            <?php /* Z57: statt zweier Aufnahme-Karten EIN Button + Overlay mit Umschalter */ ?>
            <p><button type="button" class="primary" data-open-overlay="lecturer-new"><?php p($l->t('Neu PFK / Extern')); ?></button></p>
            <div class="bq-overlay" data-overlay="lecturer-new" role="dialog" aria-modal="true" aria-label="<?php p($l->t('Neu PFK / Extern')); ?>" hidden>
                <div class="bq-overlay-dialog">
                <button type="button" class="bq-overlay-close" data-close-overlay aria-label="<?php p($l->t('Overlay schließen')); ?>" title="<?php p($l->t('Overlay schließen')); ?>">×</button>
                <h2><?php p($l->t('Neu PFK / Extern')); ?></h2>
                <?php $bothLecturerKinds = (bool)($capabilities['pfkPool'] && $capabilities['teaching']); ?>
                <?php if ($bothLecturerKinds): ?>
                <fieldset class="bq-lecturer-kind-toggle">
                    <legend><?php p($l->t('Art der Dozentin')); ?></legend>
                    <label><input type="radio" name="lecturerNewKind" value="internal" data-lecturer-new-kind="internal" checked> <?php p($l->t('Interne PFK')); ?></label>
                    <label><input type="radio" name="lecturerNewKind" value="external" data-lecturer-new-kind="external"> <?php p($l->t('Externe Dozentin')); ?></label>
                </fieldset>
                <?php endif; ?>
                <?php if ($capabilities['pfkPool']): ?>
                <div data-lecturer-new-panel="internal">
                <form class="bq-card flz-box bq-form" data-endpoint="/api/lecturers" data-method="POST">
                    <h3><?php p($l->t('Interne PFK aufnehmen')); ?></h3>
                    <input name="kind" type="hidden" value="internal">
                    <input name="displayName" type="hidden" value="">
                    <input name="email" type="hidden" value="">
                    <label><?php p($l->t('PFK suchen')); ?> <input name="nextcloudUid" maxlength="64" required autocomplete="off" list="bq-pfk-candidates" data-pfk-search data-pfk-options="bq-pfk-candidates" data-pfk-status="bq-pfk-search-status" placeholder="<?php p($l->t('Name oder Nextcloud-UID')); ?>"></label>
                    <datalist id="bq-pfk-candidates"></datalist>
                    <p id="bq-pfk-search-status" role="status" aria-live="polite"><?php p($l->t('Die Auswahl ist auf vorhandene Mitglieder der Organigrammrolle Pflegefachkräfte begrenzt.')); ?></p>
                    <button type="submit"><?php p($l->t('PFK aufnehmen')); ?></button>
                </form>
                </div>
                <?php endif; ?>
                <?php if ($capabilities['teaching']): ?>
                <div data-lecturer-new-panel="external"<?php if ($bothLecturerKinds): ?> hidden<?php endif; ?>>
                <form class="bq-card flz-box bq-form" data-endpoint="/api/lecturers" data-method="POST">
                    <h3><?php p($l->t('Externe Dozentin aufnehmen')); ?></h3>
                    <input name="kind" type="hidden" value="external">
                    <input name="nextcloudUid" type="hidden" value="">
                    <label><?php p($l->t('Name')); ?> <input name="displayName" maxlength="128" required></label>
                    <label><?php p($l->t('E-Mail')); ?> <input name="email" type="email" maxlength="254" required></label>
                    <?php /* Z56: Telefonnummer (optional, externes Format großzügig) */ ?>
                    <label><?php p($l->t('Telefonnummer')); ?> <input name="phone" type="tel" maxlength="64" placeholder="+49 30 123456"></label>
                    <button type="submit"><?php p($l->t('Dozentin aufnehmen')); ?></button>
                </form>
                </div>
                <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            <?php if ($lecturers === []): ?><p class="bq-empty"><?php p($l->t('Noch keine Dozentinnen im Pool.')); ?></p><?php endif; ?>
            <?php if ($lecturers !== []): ?>
                <?php /* Z63: Mail-Template liegt im Tab „Mailvorlagen“ (RTE); Z59: de-DE-Datumsformat (d.m.Y) für sichtbare Modul-Termine */ ?>
                <?php $fmtDateDe = static fn (string $iso): string => (($dt = \DateTimeImmutable::createFromFormat('Y-m-d', substr($iso, 0, 10))) !== false ? $dt->format('d.m.Y') : $iso); ?>
                <div class="bq-table-wrap flz-table-wrap"><table class="bq-lecturers-table flz-table">
                    <caption><?php p($l->t('Dozentinnenstatus. Aktiv bedeutet für neue Zuordnungen auswählbar; inaktiv bewahrt bestehende Planungsbezüge, verhindert aber neue Zuordnungen.')); ?></caption>
                    <?php /* Z58/Z60: nur Name(+Info)/Typ/Referenz/Zuordnung — Kontakt/Angefragt/Bestätigt/Bearbeiten sind über die Overlays (Z57/Z60) erreichbar */ ?>
                    <thead><tr><th><?php p($l->t('Name')); ?></th><th><?php p($l->t('Typ')); ?></th><th><?php p($l->t('Referenz')); ?></th><?php /* Z55: keine Geplant-Spalte mehr — Status läuft über die Zuordnungs-Spalte (Z54) */ ?><th><?php p($l->t('Zuordnung')); ?></th></tr></thead>
                    <tbody><?php foreach ($lecturers as $lecturer): ?><?php $ov = $lecturerOverviewById[(int)$lecturer['id']] ?? null; ?><tr data-lecturer-overview="<?php p((string)$lecturer['id']); ?>" data-lecturer-name="<?php p($lecturerLabel($lecturer)); ?>" data-lecturer-email="<?php p((string)($lecturer['email'] ?? '')); ?>" data-lecturer-phone="<?php p((string)($lecturer['phone'] ?? '')); ?>">
                        <?php /* Z57/Z58: Namensspalte nur Name + Info-Button; Details (Typ/Referenz/Kontakt/Telefon/Zuordnungen) als echtes Overlay nach der Tabelle */ ?>
                        <td class="bq-lecturer-cell"><?php p($lecturerLabel($lecturer)); ?><button type="button" class="bq-lecturer-info" data-lecturer-info="<?php p((string)$lecturer['id']); ?>" data-open-overlay="lecturer-info-<?php p((string)$lecturer['id']); ?>" aria-haspopup="dialog" aria-label="<?php p($l->t('Info')); ?>: <?php p($lecturerLabel($lecturer)); ?>" title="<?php p($l->t('Info')); ?>">ⓘ</button></td>
                        <td><?php if (($lecturer['kind'] ?? '') === 'internal'): ?><?php p($l->t('Interne PFK')); ?><?php elseif (($ov['hausintern'] ?? false)): ?><?php p($l->t('Extern (hausintern)')); ?><?php else: ?><?php p($l->t('Extern')); ?><?php endif; ?></td>
                        <td><?php p((string)($lecturer['nextcloudUid'] ?? '') !== '' ? (string)$lecturer['nextcloudUid'] : '–'); ?></td>
                        <?php /* Z59: Zuordnung pro konkretem Modul inkl. Termin (geplant/angefragt/eingebucht + Kommentar + Anfrage-Mail); Z67: Run-Level-Zeilen (runLevel, „gesamter Durchlauf“) nur für interne PFKs — externe Dozentinnen sehen nur Modul-Zeilen */ ?>
                        <td data-assignments><?php if ($capabilities['teaching']): ?><?php foreach ($runs as $run): ?><?php $runAssignments = (array)($ov['assignments'] ?? []); ?><?php $leadId = (int)($run['leadLecturerId'] ?? 0); ?><?php $rowsToRender = []; ?><?php foreach (($run['modules'] ?? []) as $module): ?><?php if (($module['date'] ?? '') === '') { continue; } ?><?php $asg = null; foreach ($runAssignments as $a) { if (($a['moduleId'] ?? null) !== null && (int)$a['moduleId'] === (int)$module['id']) { $asg = $a; break; } } ?><?php /* Z62: pro Modul nur 1 Dozentin — Zeile nur rendern, wenn DIESE Dozentin zugeordnet ist (lecturerId, lead+Run-PFK oder bestehende Zuordnung); sonst continue */ ?><?php $assignedToThis = $asg !== null || (int)($module['lecturerId'] ?? 0) === (int)$lecturer['id'] || ((string)($module['lecturerMode'] ?? '') === 'lead' && (int)($run['leadLecturerId'] ?? 0) === (int)$lecturer['id']); ?><?php if (!$assignedToThis) { continue; } ?><?php $rowsToRender[] = ['module' => $module, 'asg' => $asg, 'runLevel' => false]; ?><?php endforeach; ?><?php $asgRun = null; foreach ($runAssignments as $a) { if ((int)($a['runId'] ?? 0) === (int)$run['id'] && ($a['moduleId'] ?? null) === null && ($a['runLevel'] ?? false)) { $asgRun = $a; break; } } ?><?php /* Z67: Run-Level-Zeile nur für interne PFKs rendern (externe Dozentinnen: nur Modul-Level, Z59) */ ?><?php if ($asgRun !== null && ($lecturer['kind'] ?? '') === 'internal') { $rowsToRender[] = ['module' => null, 'asg' => $asgRun, 'runLevel' => true]; } ?><?php foreach ($rowsToRender as $rowInfo): ?><?php $module = $rowInfo['module']; $asg = $rowInfo['asg']; $runLevel = $rowInfo['runLevel']; ?><?php $rowLabel = $runLevel ? ((string)$run['label'] . ' (' . $l->t('gesamter Durchlauf') . ')') : ((string)$run['label'] . ' · ' . (string)$module['title'] . ' — ' . $fmtDateDe((string)$module['date']) . ', ' . substr((string)$module['startsAt'], 0, 5) . '–' . substr((string)$module['endsAt'], 0, 5)); ?><div class="bq-assignment" data-assignment-row data-assignment-run="<?php p((string)$run['id']); ?>"<?php if (!$runLevel): ?> data-assignment-module="<?php p((string)$module['id']); ?>" data-module-title="<?php p((string)$module['title']); ?>" data-module-date="<?php p((string)$module['date']); ?>" data-module-start="<?php p(substr((string)$module['startsAt'], 0, 5)); ?>" data-module-end="<?php p(substr((string)$module['endsAt'], 0, 5)); ?>"<?php else: ?> data-assignment-runlevel="1"<?php endif; ?> data-run-label="<?php p((string)$run['label']); ?>" data-run-start="<?php p((string)$run['startsOn']); ?>" data-run-end="<?php p((string)$run['endsOn']); ?>" data-lead-label="<?php p($leadId > 0 && isset($lecturersById[$leadId]) ? $lecturerLabel($lecturersById[$leadId]) : ''); ?>">
                            <?php /* Z63: Mehrfachauswahl — Checkbox pro Modul-Zeile, eine Anfrage fasst mehrere Module zusammen */ ?>
                            <?php if (!$runLevel): ?><input type="checkbox" data-assignment-select value="<?php p((string)$module['id']); ?>" aria-label="<?php p($l->t('Modul für die Anfrage auswählen')); ?>: <?php p($rowLabel); ?>"><?php endif; ?>
                            <span class="bq-assignment-label"><?php p($rowLabel); ?></span>
                            <select data-assignment-status aria-label="<?php p($l->t('Zuordnungsstatus für')); ?> <?php p($rowLabel); ?>">
                                <option value="planned" <?php if (($asg['status'] ?? 'planned') === 'planned'): ?>selected<?php endif; ?>><?php p($l->t('Geplant')); ?></option>
                                <option value="requested" <?php if (($asg['status'] ?? '') === 'requested'): ?>selected<?php endif; ?>><?php p($l->t('Angefragt')); ?></option>
                                <option value="confirmed" <?php if (($asg['status'] ?? '') === 'confirmed'): ?>selected<?php endif; ?>><?php p($l->t('Eingebucht')); ?></option>
                            </select>
                            <input type="text" data-assignment-comment maxlength="500" value="<?php p((string)($asg['comment'] ?? '')); ?>" placeholder="<?php p($l->t('Kommentar')); ?>" aria-label="<?php p($l->t('Kommentar für')); ?> <?php p($rowLabel); ?>">
                            <button type="button" class="bq-assignment-mail" data-assignment-mail aria-label="<?php p($l->t('Anfragen')); ?>: <?php p($lecturerLabel($lecturer)); ?>" title="<?php p($l->t('Anfragen')); ?>">✉</button>
                        </div><?php endforeach; ?><?php endforeach; ?><?php else: ?><?php p(implode(', ', array_map(static fn (array $run): string => (string)$run['label'], $runs)) ?: '–'); ?><?php endif; ?></td>
                    </tr><?php endforeach; ?></tbody>
                </table></div>
                <?php /* Z57: Info- und Edit-Overlays pro Dozentin — echte Overlays (role=dialog) NACH der Tabelle, damit kein hidden-Ancestor greift (vgl. Z42) */ ?>
                <?php foreach ($lecturers as $lecturer): ?><?php $ov = $lecturerOverviewById[(int)$lecturer['id']] ?? null; ?><?php $canChangeLecturer = ($lecturer['kind'] ?? '') === 'internal' ? $capabilities['pfkPool'] : $capabilities['teaching']; ?>
                <div class="bq-overlay" data-overlay="lecturer-info-<?php p((string)$lecturer['id']); ?>" role="dialog" aria-modal="true" aria-label="<?php p($l->t('Info')); ?>: <?php p($lecturerLabel($lecturer)); ?>" hidden>
                    <div class="bq-overlay-dialog">
                    <button type="button" class="bq-overlay-close" data-close-overlay aria-label="<?php p($l->t('Overlay schließen')); ?>" title="<?php p($l->t('Overlay schließen')); ?>">×</button>
                    <h2><?php p($lecturerLabel($lecturer)); ?></h2>
                    <dl class="bq-lecturer-details">
                        <dt><?php p($l->t('Typ')); ?></dt><dd><?php if (($lecturer['kind'] ?? '') === 'internal'): ?><?php p($l->t('Interne PFK')); ?><?php elseif (($ov['hausintern'] ?? false)): ?><?php p($l->t('Extern (hausintern)')); ?><?php else: ?><?php p($l->t('Extern')); ?><?php endif; ?></dd>
                        <dt><?php p($l->t('Referenz')); ?></dt><dd><?php p((string)($lecturer['nextcloudUid'] ?? '–')); ?></dd>
                        <dt><?php p($l->t('Kontakt')); ?></dt><dd><?php p((string)($lecturer['email'] ?? '–')); ?></dd>
                        <dt><?php p($l->t('Telefon')); ?></dt><dd><?php p((string)($lecturer['phone'] ?? '') !== '' ? (string)$lecturer['phone'] : '–'); ?></dd>
                        <dt><?php p($l->t('Status')); ?></dt><dd><?php p(($lecturer['active'] ?? false) ? $l->t('Aktiv') : $l->t('Inaktiv')); ?></dd>
                        <dt><?php p($l->t('Angefragt')); ?></dt><dd><?php p(implode(', ', (array)($ov['requested'] ?? [])) ?: '–'); ?></dd>
                        <dt><?php p($l->t('Bestätigt')); ?></dt><dd><?php p(implode(', ', (array)($ov['confirmed'] ?? [])) ?: '–'); ?></dd>
                    </dl>
                    <?php /* Z60: Bearbeiten-Button wandert vom Tabellen-Body ins Info-Overlay — Klick wechselt zum Edit-Overlay */ ?>
                    <?php if ($canChangeLecturer): ?>
                    <button type="button" data-open-overlay="lecturer-edit-<?php p((string)$lecturer['id']); ?>"><?php p($l->t('Bearbeiten')); ?></button>
                    <?php endif; ?>
                    </div>
                </div>
                <div class="bq-overlay" data-overlay="lecturer-edit-<?php p((string)$lecturer['id']); ?>" role="dialog" aria-modal="true" aria-label="<?php p($l->t('Bearbeiten')); ?>: <?php p($lecturerLabel($lecturer)); ?>" hidden>
                    <div class="bq-overlay-dialog">
                    <button type="button" class="bq-overlay-close" data-close-overlay aria-label="<?php p($l->t('Overlay schließen')); ?>" title="<?php p($l->t('Overlay schließen')); ?>">×</button>
                    <h2><?php p($l->t('Bearbeiten')); ?>: <?php p($lecturerLabel($lecturer)); ?></h2>
                    <dl class="bq-lecturer-details">
                        <dt><?php p($l->t('Typ')); ?></dt><dd><?php if (($lecturer['kind'] ?? '') === 'internal'): ?><?php p($l->t('Interne PFK')); ?><?php elseif (($ov['hausintern'] ?? false)): ?><?php p($l->t('Extern (hausintern)')); ?><?php else: ?><?php p($l->t('Extern')); ?><?php endif; ?></dd>
                        <dt><?php p($l->t('Referenz')); ?></dt><dd><?php p((string)($lecturer['nextcloudUid'] ?? '–')); ?></dd>
                        <dt><?php p($l->t('Status')); ?></dt><dd><?php p(($lecturer['active'] ?? false) ? $l->t('Aktiv') : $l->t('Inaktiv')); ?></dd>
                    </dl>
                    <?php if ($canChangeLecturer): ?>
                    <form class="bq-inline-form" data-endpoint="/api/lecturers/<?php p((string)$lecturer['id']); ?>/status" data-method="POST">
                        <input name="version" type="hidden" value="<?php p((string)$lecturer['version']); ?>">
                        <label><?php p($l->t('Status')); ?>
                            <select name="targetStatus">
                                <option value="active" <?php if ($lecturer['active'] ?? false): ?>selected<?php endif; ?>><?php p($l->t('Aktiv')); ?></option>
                                <option value="inactive" <?php if (!($lecturer['active'] ?? false)): ?>selected<?php endif; ?>><?php p($l->t('Inaktiv')); ?></option>
                            </select>
                        </label>
                        <button type="submit"><?php p($l->t('Status speichern')); ?></button>
                    </form>
                    <?php /* Z56: Edit-Formular (Name/E-Mail/Telefon) — POST /api/lecturers/<id> */ ?>
                    <form class="bq-inline-form" data-endpoint="/api/lecturers/<?php p((string)$lecturer['id']); ?>" data-method="POST">
                        <input name="version" type="hidden" value="<?php p((string)$lecturer['version']); ?>">
                        <label><?php p($l->t('Name')); ?><input name="displayName" maxlength="128" value="<?php p((string)($lecturer['displayName'] ?? '')); ?>" <?php if (($lecturer['kind'] ?? '') === 'internal'): ?>readonly<?php endif; ?>></label>
                        <label><?php p($l->t('E-Mail')); ?><input name="email" type="email" maxlength="254" value="<?php p((string)($lecturer['email'] ?? '')); ?>" <?php if (($lecturer['kind'] ?? '') === 'internal'): ?>readonly<?php endif; ?>></label>
                        <?php if (($lecturer['kind'] ?? '') === 'external'): ?>
                        <label><?php p($l->t('Telefonnummer')); ?><input name="phone" type="tel" maxlength="64" value="<?php p((string)($lecturer['phone'] ?? '')); ?>" placeholder="+49 30 123456"></label>
                        <?php endif; ?>
                        <button type="submit"><?php p($l->t('Bearbeiten')); ?></button>
                    </form>
                    <?php else: ?>
                    <p><?php p($l->t('Kontakt')); ?>: <?php p((string)($lecturer['email'] ?? '–')); ?><?php if ((string)($lecturer['phone'] ?? '') !== ''): ?> · <?php p($l->t('Telefon')); ?>: <?php p((string)$lecturer['phone']); ?><?php endif; ?></p>
                    <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <?php /* Z63: Compose-Overlay — Mail als änderbare Copy-Vorlage (editierbarer Text) + optional mailto: */ ?>
        <div class="bq-overlay" data-overlay="mail-compose" role="dialog" aria-modal="true" aria-label="<?php p($l->t('Anfrage verfassen')); ?>" hidden>
            <div class="bq-overlay-dialog">
                <button type="button" class="bq-overlay-close" data-close-overlay aria-label="<?php p($l->t('Overlay schließen')); ?>" title="<?php p($l->t('Overlay schließen')); ?>">×</button>
                <h2><?php p($l->t('Anfrage verfassen')); ?></h2>
                <label><?php p($l->t('Betreff')); ?><input type="text" data-mail-compose-subject maxlength="255"></label>
                <?php /* Z65: Nachricht als RTE  — HTML wird vorbefuellt, Plain-Fallback wird daraus abgeleitet; mailto nutzt Plain */ ?>
                <div class="bq-field-full">
                    <label><?php p($l->t('Nachricht')); ?></label>
                    <span class="bq-rte-toolbar" role="toolbar" aria-label="<?php p($l->t('Textformatierung')); ?>">
                        <button type="button" data-compose-rte-cmd="bold" aria-label="<?php p($l->t('Fett')); ?>" title="<?php p($l->t('Fett')); ?>"><b>B</b></button>
                        <button type="button" data-compose-rte-cmd="italic" aria-label="<?php p($l->t('Kursiv')); ?>" title="<?php p($l->t('Kursiv')); ?>"><i>K</i></button>
                        <button type="button" data-compose-rte-cmd="insertUnorderedList" aria-label="<?php p($l->t('Aufzählung')); ?>" title="<?php p($l->t('Aufzählung')); ?>">•&nbsp;<?php p($l->t('Aufzählung')); ?></button>
                        <button type="button" data-compose-rte-link aria-label="<?php p($l->t('Link einfügen')); ?>" title="<?php p($l->t('Link einfügen')); ?>">&#128279;</button>
                    </span>
                    <div class="bq-rte bq-compose-rte" data-compose-rte contenteditable="true" role="textbox" aria-multiline="true" aria-label="<?php p($l->t('Nachricht')); ?>"></div>
                    <pre class="bq-compose-plain" data-compose-plain hidden></pre>
                </div>
                <div class="bq-inline-actions flz-buttonset">
                    <span class="bq-compose-view-toggle flz-buttonset" role="group" aria-label="<?php p($l->t('Ansicht')); ?>">
                        <button type="button" class="primary" data-compose-view="html"><?php p($l->t('HTML')); ?></button>
                        <button type="button" data-compose-view="plain"><?php p($l->t('Plain')); ?></button>
                    </span>
                    <button type="button" class="primary" data-mail-compose-send><?php p($l->t('Als E-Mail öffnen')); ?></button>
                </div>
            </div>
        </div>

        <?php /* Z61: Sektion „Externe Anfragen“ entfernt — Status/Aktionen (angefragt/eingebucht) laufen über die Zuordnungs-Spalte der Übersicht (Z54/Z59); serverseitige Transition-Endpunkte bleiben erhalten */ ?>
    </section>
    <?php endif; ?>
