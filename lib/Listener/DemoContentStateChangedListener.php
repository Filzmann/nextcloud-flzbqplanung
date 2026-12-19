<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\Listener;

use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\Event\DemoContentStateChangedEvent;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/**
 * Zweck: Bildet das gemeinsame DemoContentStateChangedEvent (DC-01, z. B. über die
 * Gruppe 'Datenschutzbeauftragte' in flz_organization/flz_data_protection
 * ausgelöst) 1:1 auf den app-eigenen Demo-Content-Status ab. Serverseitige
 * Admin-/Berechtigungsprüfungen der Auslöser bleiben maßgeblich; der Listener
 * setzt ausschließlich den AppConfig-Status des eigenen Packs.
 *
 * @template-implements IEventListener<DemoContentStateChangedEvent>
 */
final class DemoContentStateChangedListener implements IEventListener {
    public function __construct(private DemoContentPackInterface $demoPack) {}

    public function handle(Event $event): void {
        if (!$event instanceof DemoContentStateChangedEvent) {
            return;
        }
        $this->demoPack->setActive($event->isActive());
    }
}
