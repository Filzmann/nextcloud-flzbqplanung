<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Service;

use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManagerPolicy;
use OCP\IL10N;
use OCP\IUser;

/** Nur kontobezogene Sichtbarkeit, ohne das Laden einzelner Fachdaten. */
final class SuiteViewProvider {
    public function __construct(
        private AuthorizationService $access,
        private TemporaryAdminAccessManagerPolicy $manager,
        private IL10N $l10n,
    ) {
    }

    /** @return array{visible:bool,sections:list<array{label:string,controls:list<string>}>,complete:bool} */
    public function view(IUser $target, bool $includeControls): array {
        $uid = $target->getUID();
        $sections = [];
        $rights = $this->access->capabilitiesFor($uid);
        $manage = $this->manager->canManageGrants($uid);
        $visible = $manage || in_array(true, $rights, true);
        if ($visible && $includeControls) {
            if ($rights['planning'] || $rights['teaching'] || $rights['publishing']) {
                $actions = [$this->l10n->t('Jahresübersicht')];
                if ($rights['planning']) {
                    $actions[] = $this->l10n->t('Durchlauf anlegen');
                }
                $sections[] = ['label' => $this->l10n->t('Durchläufe'), 'controls' => $actions];
            }
            if ($rights['planning']) {
                $sections[] = [
                    'label' => $this->l10n->t('Vorlagen'),
                    'controls' => [$this->l10n->t('+ Neue Vorlage …')],
                ];
            }
            if ($rights['teaching'] || $rights['pfkPool']) {
                $sections[] = [
                    'label' => $this->l10n->t('Dozentinnen'),
                    'controls' => [$this->l10n->t('Neu PFK / Extern')],
                ];
            }
            if ($rights['admin']) {
                $sections[] = [
                    'label' => $this->l10n->t('Einstellungen'),
                    'controls' => [$this->l10n->t('Planungsregeln')],
                ];
            }
            if ($manage) {
                $sections[] = ['label' => $this->l10n->t('Zeitlich begrenzter Admin-Vollzugriff'), 'controls' => []];
            }
        }

        return [
            'visible' => $visible,
            'sections' => $sections,
            'complete' => !$visible || !$includeControls,
        ];
    }
}
