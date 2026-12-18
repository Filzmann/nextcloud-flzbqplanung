<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use DomainException;

    /**
     * Z43: „BQ bearbeiten“ bei Run ohne zugewiesene Curriculum-Vorlage zeigt zuerst einen
     * Template-Picker (bestehende Vorlage ODER „Leere Vorlage“); der Run-Editor nutzt danach
     * DENSELBEN Planer wie der Vorlagen-Tab (gleiche data-planer-*-Hooks).
     */
    final class Z43RunTemplatePickerContractTest {
        public static function register(): void {
            TestRunner::test('Z43.1 Migration: template_assigned an flz_bq_runs + color an flz_bq_modules (additiv)', static function (): void {
                $migrations = glob(dirname(__DIR__, 2) . '/lib/Migration/Version000015*.php') ?: [];
                assertTrue(count($migrations) === 1, 'genau eine Version000015-Migration erwartet, gefunden: ' . count($migrations));
                $src = (string)file_get_contents($migrations[0]);
                assertTrue(str_contains($src, 'flz_bq_runs') && str_contains($src, 'template_assigned'), 'template_assigned-Spalte fehlt');
                assertTrue(str_contains($src, 'flz_bq_modules') && str_contains($src, 'color'), 'color-Spalte an flz_bq_modules fehlt');
                assertTrue(str_contains($src, '->addColumn('), 'additive Spalte (addColumn) erwartet');
            });

            TestRunner::test('Z43.2 Contract: RunStore deklariert assignTemplate + deleteModule', static function (): void {
                $contract = (string)file_get_contents(dirname(__DIR__, 2) . '/lib/Contract/RunStore.php');
                assertTrue((bool)preg_match('/function assignTemplate\(\s*int \$runId,\s*\?int \$templateId,\s*int \$templateVersion,\s*array \$modules,\s*int \$expectedVersion,\s*string \$actorUid,?\s*\): array/s', $contract), 'assignTemplate-Signatur fehlt');
                assertTrue((bool)preg_match('/function deleteModule\(int \$runId, int \$moduleId, int \$expectedRunVersion, string \$actorUid\): array/', $contract), 'deleteModule-Signatur fehlt');
            });

            TestRunner::test('Z43.3 Routes: POST /api/runs/{id}/template + DELETE /api/runs/{id}/modules/{moduleId}', static function (): void {
                $routes = (string)file_get_contents(dirname(__DIR__, 2) . '/appinfo/routes.php');
                assertTrue((bool)preg_match('/run#assignTemplate.*\/api\/runs\/\{id\}\/template.*POST/s', $routes), 'Route assignTemplate (POST) fehlt');
                assertTrue((bool)preg_match('/run#deleteModule.*\/api\/runs\/\{id\}\/modules\/\{moduleId\}.*DELETE/s', $routes), 'Route deleteModule (DELETE) fehlt');
            });

            TestRunner::test('Z43.4 Controller: assignTemplate/deleteModule deny by default + PLANNING + CSRF', static function (): void {
                $src = (string)file_get_contents(dirname(__DIR__, 2) . '/lib/Controller/RunController.php');
                assertTrue((bool)preg_match('/function assignTemplate\([\s\S]{0,400}?respond\(AuthorizationService::PLANNING/s', $src), 'assignTemplate ohne PLANNING-Gate');
                assertTrue((bool)preg_match('/function deleteModule\([\s\S]{0,300}?respond\(AuthorizationService::PLANNING/s', $src), 'deleteModule ohne PLANNING-Gate');
                assertTrue(!((bool)preg_match('/function assignTemplate[\s\S]{0,80}?NoCSRFRequired/s', $src)), 'assignTemplate darf nicht NoCSRFRequired sein');
                assertTrue(!((bool)preg_match('/function deleteModule[\s\S]{0,80}?NoCSRFRequired/s', $src)), 'deleteModule darf nicht NoCSRFRequired sein');
                assertTrue(str_contains($src, 'findByKey($templateKey)'), 'assignTemplate loest die Vorlage per findByKey auf');
            });

            TestRunner::test('Z43.5 Service: assignTemplate — Snapshot, leere Vorlage, Doppelzuweisung, Versionskonflikt', static function (): void {
                $service = new \OCA\FlzBqPlanning\Service\RunService();
                $rules = new \OCA\FlzBqPlanning\Domain\Scheduling\PlanningRules();

                // (a) Vorlage mit Modulen -> Snapshot uebernommen, assigned=1
                $store = new MemoryRunStore();
                $runId = $service->createRun($store, 'BQ 2026-09', '2026-09-11', '2026-09-18', 10, $rules, 'hr-user');
                assertSame(0, (int)($store->runRows[$runId]['templateAssigned'] ?? 0), 'neuer Run startet ohne Vorlage');
                $template = [
                    'id' => 5,
                    'key' => 'central',
                    'version' => 12,
                    'modules' => [
                        ['moduleKey' => 'pflege-1', 'moduleId' => 42, 'title' => 'Pflege 1', 'minutes' => 300, 'color' => '#4a90d9', 'dayIndex' => 1, 'startsAt' => '08:00', 'endsAt' => '13:00'],
                        ['moduleKey' => 'pool-modul', 'moduleId' => 43, 'title' => 'Reflexion', 'minutes' => 45, 'color' => '', 'dayIndex' => null],
                    ],
                ];
                $run = $service->assignTemplate($store, $runId, $template, 1, 'hr-user');
                assertSame(1, (int)$run['templateAssigned'], 'templateAssigned=1 nach Zuweisung');
                assertSame(5, (int)$run['templateId'], 'templateId gespeichert');
                assertSame(12, (int)$run['templateVersion'], 'templateVersion gespeichert');
                $modules = $store->modules($runId);
                assertSame(2, count($modules), 'Snapshot mit 2 Modulen angelegt');
                assertSame('Pflege 1', (string)$modules[0]['title'], 'Snapshot-Titel');
                assertSame(1, (int)$modules[0]['dayIndex'], 'Snapshot-Platzierung dayIndex');
                assertSame('08:00', (string)$modules[0]['startsAt'], 'Snapshot-Startzeit');
                assertSame(42, (int)$modules[0]['libraryModuleId'], 'Snapshot libraryModuleId');
                assertSame(null, $modules[1]['dayIndex'] ?? null, 'Pool-Modul ohne dayIndex im Snapshot');

                // (b) erneute Zuweisung -> DomainException
                assertThrows(static fn () => $service->assignTemplate($store, $runId, $template, (int)$store->runRows[$runId]['version'], 'hr-user'), DomainException::class);

                // (c) „Leere Vorlage“ (null) -> 0 Module, assigned=1
                $store2 = new MemoryRunStore();
                $runId2 = $service->createRun($store2, 'BQ 2026-10', '2026-09-25', '2026-10-02', 10, $rules, 'hr-user');
                $run2 = $service->assignTemplate($store2, $runId2, null, 1, 'hr-user');
                assertSame(1, (int)$run2['templateAssigned'], 'leere Vorlage setzt assigned=1');
                assertSame(0, count($store2->modules($runId2)), 'leere Vorlage -> 0 Snapshot-Module');

                // (d) Versionskonflikt -> DomainException
                $store3 = new MemoryRunStore();
                $runId3 = $service->createRun($store3, 'BQ 2026-11', '2026-10-09', '2026-10-16', 10, $rules, 'hr-user');
                assertThrows(static fn () => $service->assignTemplate($store3, $runId3, $template, 999, 'hr-user'), DomainException::class);

                // (e) unbekannter Run -> DomainException
                assertThrows(static fn () => $service->assignTemplate($store3, 999, $template, 1, 'hr-user'), DomainException::class);

                // (f) ohne handelnde Person -> DomainException
                assertThrows(static fn () => $service->assignTemplate($store3, $runId3, $template, 1, '  '), DomainException::class);

                // (g) nicht-Entwurf -> DomainException
                $store4 = new MemoryRunStore();
                $runId4 = $service->createRun($store4, 'BQ 2026-12', '2026-10-23', '2026-10-30', 10, $rules, 'hr-user');
                $store4->runRows[$runId4]['status'] = 'published';
                assertThrows(static fn () => $service->assignTemplate($store4, $runId4, $template, 1, 'hr-user'), DomainException::class);
            });

            TestRunner::test('Z43.6 Store: deleteModule entfernt Snapshot-Modul des Runs + Versionsschutz', static function (): void {
                $store = new MemoryRunStore();
                $service = new \OCA\FlzBqPlanning\Service\RunService();
                $rules = new \OCA\FlzBqPlanning\Domain\Scheduling\PlanningRules();
                $runId = $service->createRun($store, 'BQ 2026-09', '2026-09-11', '2026-09-18', 10, $rules, 'hr-user');
                $moduleId = $store->addModule($runId, ['moduleKey' => 'm1', 'title' => 'M1', 'minutes' => 60], 1, 'hr-user');
                $version = (int)$store->runRows[$runId]['version'];
                $run = $store->deleteModule($runId, $moduleId, $version, 'hr-user');
                assertSame(0, count($store->modules($runId)), 'Modul entfernt');
                assertSame($version + 1, (int)$run['version'], 'Version erhoeht');
                assertThrows(static fn () => $store->deleteModule($runId, $moduleId, $version, 'hr-user'), DomainException::class);
            });

            TestRunner::test('Z43.7 PageController: needsTemplate + templateChoices im Template', static function (): void {
                $src = (string)file_get_contents(dirname(__DIR__, 2) . '/lib/Controller/PageController.php');
                assertTrue(str_contains($src, 'needsTemplate'), 'needsTemplate fehlt');
                assertTrue(str_contains($src, 'templateAssigned'), 'templateAssigned-Auswertung fehlt');
                assertTrue(str_contains($src, 'templateChoices'), 'templateChoices fehlt');
            });

            TestRunner::test('Z43.8 Template: Picker + Run-Editor(hidden bei needsTemplate) + Run-Planer mit data-planer-Hooks', static function (): void {
                $tpl = (string)file_get_contents(dirname(__DIR__, 2) . '/templates/index.php');
                assertTrue(str_contains($tpl, 'data-run-template-picker='), 'Picker-Container fehlt');
                assertTrue(str_contains($tpl, 'data-run-template-select='), 'Picker-Select fehlt');
                assertTrue(str_contains($tpl, 'data-run-template-choose='), 'Button „Vorlage übernehmen“ fehlt');
                assertTrue(str_contains($tpl, 'data-run-template-empty='), 'Button „Leere Vorlage“ fehlt');
                assertTrue(str_contains($tpl, 'data-run-editor='), 'Run-Editor-Wrapper fehlt');
                assertTrue((bool)preg_match('/data-run-editor="<\?php[\s\S]{0,200}?needsTemplate[\s\S]{0,120}?hidden/', $tpl), 'Run-Editor muss bei needsTemplate hidden sein');
                // Run-Planer nutzt dieselben Hooks wie der Vorlagen-Planer
                $runPlaner = substr($tpl, (int)strpos($tpl, 'data-run-planer="'));
                assertTrue(str_contains($runPlaner, 'data-planer-zone data-day-index='), 'Run-Zonen ohne data-planer-zone-Hook');
                assertTrue(str_contains($runPlaner, 'data-planer-module'), 'Run-Chips ohne data-planer-module-Hook');
                assertTrue(str_contains($runPlaner, 'data-planer-earlier') && str_contains($runPlaner, 'data-planer-later'), 'Chevron-Buttons fehlen im Run-Planer');
                assertTrue(str_contains($runPlaner, 'data-planer-edit'), 'Edit-Button fehlt im Run-Planer');
                assertTrue(str_contains($runPlaner, 'data-planer-dialog'), 'Run-Dialog fehlt');
                assertTrue(str_contains($runPlaner, 'data-planer-pool'), 'Run-Pool fehlt');
            });

            TestRunner::test('Z43.9 main.js: Picker-POST + Run-Scope in movePlanerModule + scope-bezogene Dialoge', static function (): void {
                $js = (string)file_get_contents(dirname(__DIR__, 2) . '/js/main.js');
                assertTrue((bool)preg_match('/data-run-template-choose[\s\S]{0,200}data-run-template-empty/s', $js), 'Picker-Handler fehlt');
                assertTrue((bool)preg_match('/api\/runs\/\$\{encodeURIComponent\(runId\)\}\/template/', $js), 'Picker POST auf /api/runs/{id}/template fehlt');
                assertTrue((bool)preg_match('/payload\.empty = true/', $js), 'Picker „Leere Vorlage“ (empty:true) fehlt');
                assertTrue((bool)preg_match('/payload\.templateKey/', $js), 'Picker templateKey fehlt');
                assertTrue((bool)preg_match('/runPlaner[\s\S]{0,200}?\/modules\/\$\{encodeURIComponent\(moduleId\)\}\/place/', $js), 'Run-Zweig (PUT place) fehlt in movePlanerModule');
                assertTrue(str_contains($js, 'runVersion: Number(runPlaner.dataset.runVersion'), 'runVersion im place-Payload fehlt');
                assertTrue(str_contains($js, "querySelectorAll('[data-planer-form]')"), 'Submit-Binding auf alle Planer-Formen fehlt');
                assertTrue(str_contains($js, "querySelectorAll('[data-planer-new]')"), 'Neu-Button-Binding auf alle Scopes fehlt');
                assertTrue(str_contains($js, 'dialogOfScope'), 'dialogOfScope fehlt');
                assertTrue(str_contains($js, 'runPlanerOfDialog'), 'runPlanerOfDialog fehlt');
                assertTrue(!str_contains($js, 'data-run-zone'), 'alte data-run-zone-Handler noch vorhanden');
                assertTrue(!str_contains($js, 'runPlaceModule'), 'alter runPlaceModule-Handler noch vorhanden');
            });
        }
    }
}

namespace {
    \FlzBqPlanning\Tests\Z43RunTemplatePickerContractTest::register();
}
