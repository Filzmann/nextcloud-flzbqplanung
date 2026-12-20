    <nav class="bq-tabs flz-tabs" role="tablist" aria-label="BQ-Planungsbereiche">
        <?php if ($hasRunAccess): ?>
        <button type="button" id="bq-tab-runs" class="bq-tab" role="tab" aria-controls="bq-panel-runs" aria-selected="<?php p($activeTab === 'runs' ? 'true' : 'false'); ?>" tabindex="<?php p($activeTab === 'runs' ? '0' : '-1'); ?>" data-tab-target="bq-panel-runs">Durchläufe</button>
        <?php endif; ?>
        <?php if ($capabilities['planning']): ?><button type="button" id="bq-tab-templates" class="bq-tab" role="tab" aria-controls="bq-panel-templates" aria-selected="<?php p($activeTab === 'vorlagen' ? 'true' : 'false'); ?>" tabindex="<?php p($activeTab === 'vorlagen' ? '0' : '-1'); ?>" data-tab-target="bq-panel-templates"><?php p($l->t('Vorlagen')); ?></button><?php endif; ?>
        <?php if ($capabilities['teaching'] || $capabilities['pfkPool']): ?><button type="button" id="bq-tab-lecturers" class="bq-tab" role="tab" aria-controls="bq-panel-lecturers" aria-selected="<?php p($activeTab === 'lecturers' ? 'true' : 'false'); ?>" tabindex="<?php p($activeTab === 'lecturers' ? '0' : '-1'); ?>" data-tab-target="bq-panel-lecturers">Dozentinnen</button><?php endif; ?>
        <?php if ($capabilities['admin']): ?><button type="button" id="bq-tab-settings" class="bq-tab" role="tab" aria-controls="bq-panel-settings" aria-selected="<?php p($activeTab === 'settings' ? 'true' : 'false'); ?>" tabindex="<?php p($activeTab === 'settings' ? '0' : '-1'); ?>" data-tab-target="bq-panel-settings">Einstellungen</button><?php endif; ?>
    </nav>


