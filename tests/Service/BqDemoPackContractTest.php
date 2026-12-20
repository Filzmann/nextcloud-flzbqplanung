<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    $root = dirname(__DIR__, 2);
    $files = [
        'service' => $root . '/lib/Service/BqDemoPackService.php',
        'command' => $root . '/lib/Command/SeedDemoCommand.php',
        'cleanupCommand' => $root . '/lib/Command/CleanupDemoCommand.php',
        'controller' => $root . '/lib/Controller/DemoAdminController.php',
        'routes' => $root . '/appinfo/routes.php',
        'info' => $root . '/appinfo/info.xml',
        'application' => $root . '/lib/AppInfo/Application.php',
        'listener' => $root . '/lib/Listener/DemoContentStateChangedListener.php',
        'adminTemplate' => $root . '/templates/admin.php',
        'demoPartial' => $root . '/templates/partials/backend/panel-demo.php',
        'adminJs' => $root . '/js/admin-demo.js',
        'repository' => $root . '/lib/Repository/RunRepository.php',
    ];
    $source = [];
    foreach ($files as $name => $path) {
        $source[$name] = is_file($path) ? (string)file_get_contents($path) : false;
        if ($source[$name] === false) {
            throw new \RuntimeException("BQ-Demo-Pack unvollstaendig: {$path} fehlt.");
        }
    }

    foreach (['DemoContentPackInterface', 'DemoAccountProvisioningService', 'function packId(', 'function install(', 'function cleanup(', 'function isActive(', 'function setActive(', "PACK_ID = 'flzbqplanung-demo'", "'demo_content_active'", 'flz-demo-bq-planung', '->provision(', '->cleanup(self::PACK_ID)', "'draft'"] as $contract) {
        if (!str_contains($source['service'], $contract)) {
            throw new \RuntimeException("BQ-Demo-Pack-Vertrag fehlt im Service: {$contract}");
        }
    }
    // ZM-07: Demo-Daten duerfen niemals in die read-only Inbox von Recruitment schreiben
    if (str_contains($source['service'], 'bq_hiring_event_inbox') || str_contains($source['service'], "'hired'") || str_contains($source['service'], "'published'")) {
        throw new \RuntimeException('Der Demo-Pack darf den ZM-07-Vertrag (bq_hiring_event_inbox, hired, published) nicht verletzen.');
    }
    foreach (['DemoContentPackInterface', 'flzbqplanung:demo:seed', '->install()'] as $contract) {
        if (!str_contains($source['command'], $contract)) {
            throw new \RuntimeException("Demo-Seed-Command-Vertrag fehlt: {$contract}");
        }
    }
    foreach (['DemoContentPackInterface', 'flzbqplanung:demo:cleanup', '->cleanup()'] as $contract) {
        if (!str_contains($source['cleanupCommand'], $contract)) {
            throw new \RuntimeException("Demo-Cleanup-Command-Vertrag fehlt: {$contract}");
        }
    }
    foreach (['/api/admin/demo-pack/install', '/api/admin/demo-pack/cleanup', "'verb' => 'POST'"] as $contract) {
        if (!str_contains($source['routes'], $contract)) {
            throw new \RuntimeException("Demo-Route fehlt: {$contract}");
        }
    }
    foreach (['DemoContentStateChangedEvent', 'DemoContentStateChangedListener'] as $contract) {
        if (!str_contains($source['application'], $contract)) {
            throw new \RuntimeException("DemoContentStateChangedEvent-Listener-Registrierung fehlt: {$contract}");
        }
    }
    foreach (['DemoContentStateChangedEvent', 'setActive('] as $contract) {
        if (!str_contains($source['listener'], $contract)) {
            throw new \RuntimeException("Demo-Event-Listener-Vertrag fehlt: {$contract}");
        }
    }
    foreach ([
        '<command>OCA\\FlzBqPlanning\\Command\\SeedDemoCommand</command>',
        '<command>OCA\\FlzBqPlanning\\Command\\CleanupDemoCommand</command>',
        '<admin>OCA\\FlzBqPlanning\\Settings\\Admin</admin>',
        '<admin-section>OCA\\FlzBqPlanning\\Settings\\AdminSection</admin-section>',
    ] as $contract) {
        if (!str_contains($source['info'], $contract)) {
            throw new \RuntimeException("info.xml-Registrierung fehlt: {$contract}");
        }
    }
    foreach (['private function isAdmin()', '$this->groups->isAdmin(', 'Http::STATUS_FORBIDDEN', 'Http::STATUS_BAD_REQUEST', '$confirmed !== true', 'function install(', 'function cleanup('] as $contract) {
        if (!str_contains($source['controller'], $contract)) {
            throw new \RuntimeException("Admin-/CSRF-Schutz im Controller fehlt: {$contract}");
        }
    }
    if (str_contains($source['controller'], 'NoCSRFRequired')) {
        throw new \RuntimeException('Demo-Routen duerfen CSRF nicht umgehen.');
    }
    if (str_contains($source['controller'], 'temporaryAdminAccess') || str_contains($source['controller'], 'TemporaryAdminAccess')) {
        throw new \RuntimeException('Der ausschliesslich synthetische Demo-Pack darf keine fachliche Adminfreigabe verlangen.');
    }
    foreach (['partials/backend/panel-demo.php', 'demoActive'] as $contract) {
        if (!str_contains($source['adminTemplate'], $contract)) {
            throw new \RuntimeException("Demo-Adminoberflaeche im Template fehlt: {$contract}");
        }
    }
    foreach (['id="flz-bq-demo-status"', 'id="flz-bq-demo-install"', 'id="flz-bq-demo-cleanup"', 'id="flz-bq-demo-confirm"', 'id="flz-bq-demo-cleanup-confirm"', 'aria-live="polite"'] as $contract) {
        if (!str_contains($source['demoPartial'], $contract)) {
            throw new \RuntimeException("Demo-Partial fehlt: {$contract}");
        }
    }
    foreach (['/api/admin/demo-pack/install', '/api/admin/demo-pack/cleanup', '{"confirmed":true}', 'requesttoken'] as $contract) {
        if (!str_contains($source['adminJs'], $contract)) {
            throw new \RuntimeException("Demo-Admin-JS fehlt: {$contract}");
        }
    }
    foreach (['function runsByCreator('] as $contract) {
        if (!str_contains($source['repository'], $contract)) {
            throw new \RuntimeException("RunRepository-Vertrag fehlt: {$contract}");
        }
    }

    TestRunner::test('BQ demo pack source contract (DC-01) is complete', static function (): void {
        // Die obigen Pruefungen laufen beim Laden der Datei; dieser Test dokumentiert den bestandenen Vertrag.
        assertTrue(true);
    });

    echo 'BqDemoPackContractTest: OK' . PHP_EOL;
}
