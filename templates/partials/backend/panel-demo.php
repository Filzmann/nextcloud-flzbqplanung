<?php

declare(strict_types=1);

/**
 * DC-01 Demo-Pack: Admin-Sektion mit Statusanzeige und Install-/Cleanup-Buttons.
 * Wird aus templates/admin.php via Template-Variable $_['demoActive'] eingebunden.
 */

$demoActive = (bool)($_['demoActive'] ?? false);
?>
<section class="bq-card flz-box flz-bq-demo-panel" aria-labelledby="flz-bq-demo-heading">
    <h3 id="flz-bq-demo-heading"><?php p($l->t('Demo-Pack')); ?></h3>
    <p><?php p($l->t('Das Pack legt zwei synthetische Demo-BQ-Durchläufe mit Terminen und Modulen an und provisioniert das Demokonto flz-demo-bq-planung in der Demo-Gruppe flz-demo-bq. Es wird ausschließlich nach dieser Bestätigung installiert.')); ?></p>
    <p><?php p($l->t('Die Demo-Durchläufe bleiben im Entwurfsstatus und werden nicht an Recruitment gemeldet. Fremde Konten und Gruppen werden vor der ersten Änderung abgewiesen und beim Aufräumen nicht berührt.')); ?></p>
    <p id="flz-bq-demo-status" class="flz-bq-demo-status" role="status" aria-live="polite"><?php p($demoActive ? $l->t('Demo-Pack ist aktiv.') : $l->t('Demo-Pack ist nicht aktiv.')); ?></p>
    <p id="flz-bq-demo-notice" class="flz-bq-demo-notice" role="status" aria-live="polite" hidden></p>
    <p>
        <label for="flz-bq-demo-confirm"><input id="flz-bq-demo-confirm" type="checkbox"> <?php p($l->t('Ich bestätige die Installation synthetischer Demodaten.')); ?></label>
    </p>
    <p>
        <button id="flz-bq-demo-install" type="button" class="primary" disabled><?php p($l->t('BQ-Demo-Pack installieren')); ?></button>
    </p>
    <p>
        <label for="flz-bq-demo-cleanup-confirm"><input id="flz-bq-demo-cleanup-confirm" type="checkbox"> <?php p($l->t('Ich bestätige die Entfernung der synthetischen Demodaten.')); ?></label>
    </p>
    <p>
        <button id="flz-bq-demo-cleanup" type="button" disabled><?php p($l->t('BQ-Demo-Pack entfernen')); ?></button>
    </p>
</section>
