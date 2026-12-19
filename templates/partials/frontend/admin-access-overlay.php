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
