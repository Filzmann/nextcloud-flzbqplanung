    <?php if ($capabilities['admin']): ?>
    <section id="bq-panel-settings" class="bq-tab-panel" role="tabpanel" aria-labelledby="bq-tab-settings"<?php if ($activeTab !== 'settings'): ?> hidden<?php endif; ?>>
        <section class="bq-grid" aria-label="BQ-Konfiguration">
        <form class="bq-card flz-box bq-form" data-endpoint="/api/settings" data-method="PUT">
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
        <?php /* Z63/Z64: Mail-Template für Dozentinnen-Anfragen — breiter RTE mit Toolbar , volle Kartenbreite; Speichern: PUT /api/settings/mail-template (sanitized) */ ?>
        <form class="bq-card flz-box bq-form bq-mail-template-card" data-endpoint="/api/settings/mail-template" data-method="PUT" data-mail-template-form>
            <h2><?php p($l->t('Mail-Template für Anfragen')); ?></h2>
            <div class="bq-field-full">
                <span class="bq-rte-toolbar" role="toolbar" aria-label="<?php p($l->t('Textformatierung')); ?>">
                    <button type="button" data-mail-rte-cmd="bold" aria-label="<?php p($l->t('Fett')); ?>" title="<?php p($l->t('Fett')); ?>"><b>B</b></button>
                    <button type="button" data-mail-rte-cmd="italic" aria-label="<?php p($l->t('Kursiv')); ?>" title="<?php p($l->t('Kursiv')); ?>"><i>K</i></button>
                    <button type="button" data-mail-rte-cmd="insertUnorderedList" aria-label="<?php p($l->t('Aufzählung')); ?>" title="<?php p($l->t('Aufzählung')); ?>">•&nbsp;<?php p($l->t('Aufzählung')); ?></button>
                    <button type="button" data-mail-rte-link aria-label="<?php p($l->t('Link einfügen')); ?>" title="<?php p($l->t('Link einfügen')); ?>">&#128279;</button>
                </span>
                <div id="bq-mail-template-rte" class="bq-rte bq-mail-rte" data-mail-rte contenteditable="true" role="textbox" aria-multiline="true" aria-label="<?php p($l->t('Mail-Template für Anfragen')); ?>"><?php echo (string)($settings['mailTemplate'] ?? ''); ?></div>
                <input type="hidden" name="mailTemplate" value="<?php p((string)($settings['mailTemplate'] ?? '')); ?>">
                <small><?php p($l->t('Platzhalter: {dozentin}, {dozentinEmail}, {bq}, {termine}, {kontakt}, {verantwortlichePfk}.')); ?></small>
            </div>
            <button type="submit" class="primary"><?php p($l->t('Mailvorlage speichern')); ?></button>
        </form>
        </section>
    </section>
    <?php endif; ?>

