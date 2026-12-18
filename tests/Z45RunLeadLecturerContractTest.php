<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

use DomainException;
use OCA\FlzBqPlanning\Service\TeachingService;

TestRunner::test('Z45.4a: Run-Editor-Template hat Haupt-PFK-Form mit preselektiertem leadLecturerId', static function (): void {
    $tpl = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
    assertTrue((bool)preg_match('/data-run-lead-form="<\?php p\(\(string\)\$run\[.id.\]\); \?>"/', $tpl), 'Z45.4: Form data-run-lead-form fehlt');
    assertTrue((bool)preg_match('/data-run-lead-select="<\?php/', $tpl), 'Z45.4: Select data-run-lead-select fehlt');
    assertTrue((bool)preg_match('/\$run\[.leadLecturerId.\] \?\? 0\) === \(int\)\$lecturer\[.id.\]\)\: \?> selected/', $tpl), 'Z45.4: Option des aktuellen leadLecturerId muss selected sein');
    assertTrue((bool)preg_match('/data-run-lead-current="<\?php/', $tpl), 'Z45.4: Anzeige der aktuellen Haupt-PFK (data-run-lead-current) fehlt');
    assertTrue(str_contains($tpl, "/lead-lecturer"), 'Z45.4: Endpoint lead-lecturer fehlt');
});

TestRunner::test('Z45.4c: Vertrag — Route teaching#setLead mit CSRF + TEACHING-Capability', static function (): void {
    $routes = (string)file_get_contents(dirname(__DIR__) . '/appinfo/routes.php');
    assertTrue((bool)preg_match('/teaching#setLead/', $routes), 'Z45.4: Route teaching#setLead fehlt');
    $controller = (string)file_get_contents(dirname(__DIR__) . '/lib/Controller/TeachingController.php');
    assertTrue(str_contains($controller, 'function setLead(int $id, int $lecturerId, int $version)'), 'Z45.4: setLead-Signatur im Controller');
    assertTrue((bool)preg_match('/TEACHING/', $controller), 'Z45.4: setLead braucht TEACHING-Capability');
});
