<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use OCA\FlzBqPlanning\Listener\DemoContentStateChangedListener;
    use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
    use OCA\FlzBqPlanning\Vendor\Filzmann\Shared\Event\DemoContentStateChangedEvent;
    use OCP\EventDispatcher\Event;

    final class BqDemoListenerPack implements DemoContentPackInterface {
        /** @var list<bool> */
        public array $setActiveCalls = [];
        public function packId(): string { return 'flzbqplanung-demo'; }
        public function install(): array { return []; }
        public function cleanup(): array { return []; }
        public function isActive(): bool { return false; }
        public function setActive(bool $active): void { $this->setActiveCalls[] = $active; }
    }

    TestRunner::test('demo content state listener maps the shared event 1:1 onto the own pack status', static function (): void {
        $pack = new BqDemoListenerPack();
        $listener = new DemoContentStateChangedListener($pack);

        $listener->handle(new DemoContentStateChangedEvent(true));
        $listener->handle(new DemoContentStateChangedEvent(false));
        assertSame([true, false], $pack->setActiveCalls, 'Der Listener muss den Event-Zustand 1:1 auf setActive() abbilden');

        $listener->handle(new Event());
        assertSame(2, count($pack->setActiveCalls), 'Fremde Events duerfen den Demo-Content-Status nicht veraendern');
    });
}
