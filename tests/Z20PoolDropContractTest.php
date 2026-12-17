<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

/**
 * Z20: Modul per Drag&Drop/Taste P zurueck in den Modul-Pool (ungeplant).
 * Serverseitig: moveModule mit dayIndex null -> day_index NULL + starts_at NULL,
 * Validierung lehnt ungueltige Ziele (0, > workdayCount) ab, null ist zulaessig.
 */
final class Z20PoolDropContractTest {
    public static function register(): void {
        TestRunner::test('Z20 Service: normalizeDayIndex — null/leer = Pool (ungeplant), 1..workdayCount sonst, ungueltig -> Fehler', static function (): void {
            $svc = (string)file_get_contents(dirname(__DIR__) . '/lib/Service/CurriculumTemplateService.php');
            assertTrue((bool)preg_match('/function normalizeDayIndex\(mixed \$dayIndex\): \?int \{\s*if \(\$dayIndex === null \|\| \$dayIndex === \'\'\) \{\s*return null/s', $svc), 'Z20: normalizeDayIndex muss null/leer auf null (Pool) mappen');
            assertTrue((bool)preg_match('/\$value < 1 \|\| \$value > \$max/', $svc), 'Z20: normalizeDayIndex muss Werte ausserhalb 1..workdayCount ablehnen');
        });

        TestRunner::test('Z20 Service: moveModule — Pool-Ziel (dayIndex null) setzt Startzeit auf null ("ohne Zeit")', static function (): void {
            $svc = (string)file_get_contents(dirname(__DIR__) . '/lib/Service/CurriculumTemplateService.php');
            assertTrue(str_contains($svc, '$rawStart = $dayIndex === null ? null :'), 'Z20: moveModule muss bei Pool-Ziel die Startzeit auf null setzen');
        });

        TestRunner::test('Z20 Controller + Repository: move-Pfad akzeptiert dayIndex null und persistiert day_index/start NULL', static function (): void {
            $ctrl = (string)file_get_contents(dirname(__DIR__) . '/lib/Controller/CurriculumTemplateController.php');
            assertTrue((bool)preg_match('/function moveModule\(int \$moduleId, \?int \$dayIndex = null/', $ctrl), 'Z20: Controller moveModule muss ?int $dayIndex erlauben');
            $repo = (string)file_get_contents(dirname(__DIR__) . '/lib/Repository/CurriculumTemplateRepository.php');
            assertTrue((bool)preg_match('/function moveModule\(int \$moduleId, \?int \$dayIndex,/', $repo), 'Z20: Repository moveModule muss ?int $dayIndex erlauben');
            assertTrue((bool)preg_match("/->set\('day_index', \\\$qb->createNamedParameter\(\\\$row\['dayIndex'\] \?\? \(\\\$isTarget \? \\\$dayIndex : null\)/", $repo), 'Z20: Repository muss day_index NULL persistieren, wenn Pool-Ziel');
            assertTrue((bool)preg_match("/->set\('starts_at', \\\$qb->createNamedParameter\(\\\$startsAt\)\)/", $repo), 'Z20: Repository muss starts_at NULL persistieren, wenn Pool-Ziel (startsAt null)');
        });
    }
}

Z20PoolDropContractTest::register();
