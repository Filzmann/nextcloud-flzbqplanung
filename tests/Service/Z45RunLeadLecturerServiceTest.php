<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use DomainException;
use OCA\FlzBqPlanning\Service\TeachingService;

TestRunner::test('Z45.4b: TeachingService::setLead — nur aktive interne PFK, nur Entwurf, Version geschuetzt', static function (): void {
    $store = new MemoryTeachingStore();
    $service = new TeachingService();
    $pfk = $store->createLecturer(['kind' => 'internal', 'nextcloudUid' => 'pfk1']);
    $external = $store->createLecturer(['kind' => 'external', 'displayName' => 'Ext']);

    $run = $service->setLead($store, 1, $pfk, 1, 'admin');
    assertSame($pfk, $run['leadLecturerId'], 'Z45.4: Haupt-PFK gesetzt');

    // externe Dozentin nicht zulaessig (Run-Version nach erstem setLead = 2)
    assertThrows(static fn () => $service->setLead($store, 1, $external, 2, 'admin'), DomainException::class);
    // inaktiver PFK nicht zulaessig (Lecturer-Version nach createLecturer = 1)
    $store->updateLecturerStatus($pfk, true, false, 1, 'admin');
    assertThrows(static fn () => $service->setLead($store, 1, $pfk, 2, 'admin'), DomainException::class);
    // stale Run-Version
    $store->updateLecturerStatus($pfk, false, true, 2, 'admin');
    assertThrows(static fn () => $service->setLead($store, 1, $pfk, 99, 'admin'), DomainException::class);
    // nicht-Entwurf
    $store->runRows[1]['status'] = 'published';
    assertThrows(static fn () => $service->setLead($store, 1, $pfk, $store->runRows[1]['version'], 'admin'), DomainException::class);
});

