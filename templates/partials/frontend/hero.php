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

