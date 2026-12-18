<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use FlzBqPlanning\Tests\Support\InMemoryDatabase;
use OCA\FlzBqPlanning\Controller\IbfController;
use OCA\FlzBqPlanning\Exception\AccessDeniedException;
use OCA\FlzBqPlanning\Repository\IbfSyncRepository;
use OCA\FlzBqPlanning\Service\IbfInitialSyncService;
use OCA\FlzBqPlanning\Service\IbfOutboundSyncService;
use OCA\FlzBqPlanning\Service\IbfSyncService;
use OCA\FlzBqPlanning\Sync\IbfSyncConfig;
use OCP\IRequest;

// CI-Coverage: IbfController wird vollstaendig ausgefuehrt (alle Endpunkte mit
// Planungs-Berechtigung + Deny-Pfad ohne Session-User).

TestRunner::test('CI-Cov IbfController: alle Endpunkte ausführbar (fortbildungen/anmeldungen/create/update/delete/pull + deny)', static function (): void {
    $db = new InMemoryDatabase();
    $repo = new IbfSyncRepository($db, new IbfTestClock());
    $logger = new IbfTestLogger();
    $sync = new IbfSyncService($repo, $logger);
    $clientService = new IbfFakeClientService();
    $config = new IbfSyncConfig(ibfConfig());
    $outbound = new IbfOutboundSyncService($config, $clientService, $logger);
    $initial = new IbfInitialSyncService($config, $clientService, $sync, $logger);
    $request = new class implements IRequest {
        public function getParam(string $key, mixed $default = null): mixed { return $default; }
    };
    $session = new FrameworkSession(new FrameworkUser('admin-a'));
    $controller = new IbfController($request, $sync, adminAuthorization(), $outbound, $initial, $session);

    // fortbildungen: leer, dann mit Datensatz
    assertSame(200, $controller->fortbildungen()->status);
    $created = $controller->createFortbildung(
        'Fortbildung A', '<p>Kurz</p>', 'Ort 1', 'PFK', 10, '2027-01-31',
        true, 'Pflege', '#ff0000',
        [['datum' => '2027-02-01', 'beginn' => '08:00', 'ende' => '12:00']],
    );
    assertSame(200, $created->status, 'CI-Cov: createFortbildung legt Fortbildung an');
    $wpPostId = (int)$created->data['wp_post_id'];
    assertTrue($wpPostId !== 0, 'CI-Cov: wp_post_id geliefert');
    $list = $controller->fortbildungen();
    assertSame(200, $list->status);
    assertSame(1, count($list->data['fortbildungen'] ?? []));

    // create mit leerem Titel -> 4xx
    $invalid = $controller->createFortbildung('', '', '', '', 0, '', true, '', '', []);
    assertTrue($invalid->status >= 400, 'CI-Cov: createFortbildung ohne Titel -> 4xx');

    // anmeldungen: Filter-Varianten
    assertSame(200, $controller->anmeldungen()->status);
    assertSame(422, $controller->anmeldungen('abc')->status, 'CI-Cov: ungültiger fortbildung-Filter -> 422');
    assertSame(422, $controller->anmeldungen('', 'unbekannt')->status, 'CI-Cov: ungültiger status-Filter -> 422');
    assertSame(200, $controller->anmeldungen((string)$wpPostId, 'angemeldet')->status);

    // updateFortbildung + updateAnmeldungStatus
    $updated = $controller->updateFortbildung($wpPostId, 'Fortbildung A v2', '<p>Neu</p>', 'Ort 2', 'PFK', 12, '2027-02-15', true, 'Pflege', '#00FF00', []);
    assertSame(200, $updated->status);
    assertSame(404, $controller->updateFortbildung(999, 'X')->status, 'CI-Cov: update unbekannter WP-Post -> 404');
    assertSame(422, $controller->updateAnmeldungStatus(501, 'kaputt')->status, 'CI-Cov: ungültiger Anmeldestatus -> 422');

    // deleteFortbildung: unbekannt -> 404, vorhanden -> 200
    assertSame(404, $controller->deleteFortbildung(999)->status);
    assertSame(200, $controller->deleteFortbildung($wpPostId)->status);

    // pullInitial: Fake-Client antwortet 200 {"ok":true} -> Sync-Pfad durchlaufen
    $pull = $controller->pullInitial();
    assertTrue(in_array($pull->status, [200, 502], true), 'CI-Cov: pullInitial liefert 200 oder 502');

    // Deny: kein Session-User -> AccessDeniedException
    $denySession = new FrameworkSession(null);
    $denyController = new IbfController($request, $sync, adminAuthorization(), $outbound, $initial, $denySession);
    assertThrows(static fn () => $denyController->fortbildungen(), AccessDeniedException::class, 'CI-Cov: ohne User -> AccessDeniedException');
    assertThrows(static fn () => $denyController->deleteFortbildung($wpPostId), AccessDeniedException::class);
    assertThrows(static fn () => $denyController->pullInitial(), AccessDeniedException::class);
});
