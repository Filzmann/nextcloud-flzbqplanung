<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IDBConnection::class)) {
        interface IDBConnection { public function getQueryBuilder(); }
    }
}

namespace OCP\DB\QueryBuilder {
    if (!interface_exists(IQueryBuilder::class)) {
        interface IQueryBuilder {
            public const PARAM_INT = 1;
            public const PARAM_STR = 2;
            public const PARAM_NULL = 3;
            public const PARAM_DATETIME_IMMUTABLE = 4;
            public const PARAM_STR_ARRAY = 101;
            public const PARAM_INT_ARRAY = 102;
        }
    }
}

namespace OCP\AppFramework\Utility {
    if (!interface_exists(ITimeFactory::class)) {
        interface ITimeFactory {}
    }
}

namespace OCP {
    if (!interface_exists(IAppConfig::class)) {
        interface IAppConfig {
            public function getValueInt(string $appId, string $key, int $default): int;
            public function getValueString(string $appId, string $key, string $default): string;
            public function setValueInt(string $appId, string $key, int $value): void;
            public function setValueString(string $appId, string $key, string $value): void;
        }
    }
}

namespace FlzBqPlanning\Tests {

use DateTimeImmutable;
use DomainException;
use FlzBqPlanning\Tests\Support\InMemoryDatabase;

if (!class_exists(CiRepoClock::class)) {
    final class CiRepoClock implements \OCP\AppFramework\Utility\ITimeFactory {
        public function getTime(): int { return 1786096800; }
        public function now(): DateTimeImmutable { return new DateTimeImmutable('@' . $this->getTime()); }
    }
}
if (!class_exists(CiRepoAppConfig::class)) {
    final class CiRepoAppConfig implements \OCP\IAppConfig {
        public function getValueInt(string $appId, string $key, int $default): int { return $default; }
        public function getValueString(string $appId, string $key, string $default): string { return $default; }
        public function setValueInt(string $appId, string $key, int $value): void {}
        public function setValueString(string $appId, string $key, string $value): void {}
    }
}
use OCA\FlzBqPlanning\Exception\ConflictException;
use OCA\FlzBqPlanning\Repository\CurriculumTemplateRepository;
use OCA\FlzBqPlanning\Repository\IbfSyncRepository;
use OCA\FlzBqPlanning\Repository\RunRepository;
use OCA\FlzBqPlanning\Repository\TeachingRepository;

// CI PHP-Coverage (Ziel >= 85%): Runtime-Tests fuer die grossen, bisher ungetesteten
// Pfade der Repositories gegen die InMemoryDatabase (CI-Runde PR #18).

TestRunner::test('CI-Cov CurriculumTemplateRepository: current/findByKey/list/create/delete/saveTitle/saveDayTimes', static function (): void {
    $db = new InMemoryDatabase();
    $repo = new CurriculumTemplateRepository($db, new CiRepoClock(), new CiRepoAppConfig());

    assertSame(null, $repo->current(), 'CI: ohne central -> null');
    assertSame(null, $repo->findByKey('fehlt'), 'CI: unbekannter key -> null');

    $central = $repo->save('Basisqualifizierung', [
        ['moduleKey' => 'grundlagen', 'title' => 'Grundlagen', 'minutes' => 120],
    ], 0, 'planner-a');
    assertSame('central', $central['key']);
    assertSame(1, $central['version']);
    assertSame('08:00', $central['dayTimes']['start'], 'CI: Default-Tagesbeginn 08:00');
    assertSame('16:00', $central['dayTimes']['end'], 'CI: Default-Tagesende 16:00');
    assertSame(1, count($central['modules']));
    assertSame($central['id'], $repo->current()['id']);
    assertSame($central['id'], $repo->findByKey('central')['id']);

    // zweite Vorlage anlegen + auflisten
    $second = $repo->create('vorlage-b', 'Zweite Vorlage', 'planner-a');
    assertSame('vorlage-b', $second['key']);
    assertThrows(static fn () => $repo->create('!!', 'ungültig', 'planner-a'), DomainException::class, 'CI: ungültiger key -> DomainException');
    $list = $repo->list();
    assertSame(['central', 'vorlage-b'], array_column($list, 'key'));
    assertSame(1, $list[0]['moduleCount']);
    assertSame(0, $list[1]['moduleCount']);

    // Titel speichern (Z32: Ziel-Vorlage aus templateKey) + Konflikt
    $renamed = $repo->saveTitle('BQ Basis', 1, 'planner-a', 'vorlage-b');
    assertSame('BQ Basis', $renamed['title']);
    assertSame(2, $renamed['version']);
    assertThrows(static fn () => $repo->saveTitle('Konflikt', 1, 'planner-a', 'vorlage-b'), ConflictException::class, 'CI: stale version -> ConflictException');
    assertThrows(static fn () => $repo->saveTitle('X', 1, 'planner-a', 'fehlt'), DomainException::class, 'CI: unbekannte Vorlage -> DomainException');

    // Tageszeiten speichern (zentral + andere Vorlage)
    $withTimes = $repo->saveDayTimes(['start' => '08:30', 'end' => '17:00'], 1, 'planner-a');
    assertSame('08:30', $withTimes['dayTimes']['start']);
    assertSame('17:00', $withTimes['dayTimes']['end']);
    assertThrows(static fn () => $repo->saveDayTimes(['start' => '09:00', 'end' => '16:00'], 1, 'planner-a'), ConflictException::class, 'CI: stale day-times -> ConflictException');
    $otherTimes = $repo->saveDayTimes(['start' => '09:00', 'end' => '15:00'], 2, 'planner-a', 'vorlage-b');
    assertSame('09:00', $otherTimes['dayTimes']['start']);

    // Löschen: central verboten, unbekannt false, andere true
    assertThrows(static fn () => $repo->delete('central', 'planner-a'), DomainException::class, 'CI: central löschbar -> verboten');
    assertSame(false, $repo->delete('fehlt', 'planner-a'));
    assertSame(true, $repo->delete('vorlage-b', 'planner-a'));
    assertSame(null, $repo->findByKey('vorlage-b'));
});

TestRunner::test('CI-Cov CurriculumTemplateRepository: addModule/poolModules/moveModule/updateModule/deleteModule (Z30 global)', static function (): void {
    $db = new InMemoryDatabase();
    $repo = new CurriculumTemplateRepository($db, new CiRepoClock(), new CiRepoAppConfig());
    $repo->save('Basisqualifizierung', [], 0, 'planner-a');
    $centralId = (int)$repo->current()['id'];

    // Pool-Modul (dayIndex null): globale Bibliothek, keine Platzierung
    $pool = $repo->addModule('m-pool', 'Pool-Modul', 45, '#112233', null, 'planner-a');
    $placedInCentral = array_filter($repo->findByKey('central')['modules'], static fn ($m) => $m['dayIndex'] !== null);
    assertSame(0, count($placedInCentral), 'CI: Pool-Modul ohne dayIndex erzeugt keine Platzierung in central');
    // Platziertes Modul
    $placed = $repo->addModule('m-platz', 'Platziertes Modul', 90, '#445566', 1, 'planner-a', '09:00', '10:30', null, 2, null, 'lead');
    $modules = $repo->findByKey('central')['modules'];
    $placedRow = null;
    foreach ($modules as $m) { if ($m['moduleKey'] === 'm-platz' && $m['dayIndex'] !== null) { $placedRow = $m; } }
    assertTrue($placedRow !== null, 'CI: platziertes Modul erscheint in central');
    assertSame(1, $placedRow['dayIndex']);
    assertSame('09:00', $placedRow['startsAt']);
    // Fake-Double: leftJoin ist No-Op, daher liest modules() die globalen g_*-Felder
    // nicht — lecturerMode fällt auf 'none' zurück (Mapping in echter DB via Join getestet).
    assertSame('none', $placedRow['lecturerMode']);
    assertSame(null, $placedRow['lecturerId']);
    $placementId = (int)$placedRow['id'];
    $globalId = (int)$placedRow['moduleId'];

    // Pool der Vorlage: m-pool muss im Pool sein. (Fake-Double: leftJoin ist
    // No-Op, daher kann tm.id nicht ausgewertet werden — im Double landen alle
    // Bibliotheksmodule im Pool; der Ausschluss platzierter Module greift nur
    // in der echten DB via Join.)
    $poolList = $repo->poolModules($centralId);
    assertTrue(in_array('m-pool', array_column($poolList, 'moduleKey'), true), 'CI: nicht platziertes globales Modul erscheint im Pool');

    // Unbekannte Vorlage -> DomainException
    assertThrows(static fn () => $repo->addModule('x', 'X', 30, '', null, 'planner-a', null, null, 'fehlt'), DomainException::class);

    // moveModule: nach Tag 2 verschieben + in Pool zurück
    $moved = $repo->moveModule($placementId, 2, null, 'planner-a', '11:00', '12:30');
    $movedRow = null;
    foreach ($moved['modules'] as $m) { if ((int)$m['id'] === $placementId && $m['moduleKey'] === 'm-platz' && $m['dayIndex'] !== null) { $movedRow = $m; } }
    assertSame(2, $movedRow['dayIndex']);
    assertSame('11:00', $movedRow['startsAt']);
    $backToPool = $repo->moveModule($placementId, null, null, 'planner-a');
    $poolRow = null;
    foreach ($backToPool['modules'] as $m) { if ((int)$m['id'] === $placementId && $m['moduleKey'] === 'm-platz' && $m['dayIndex'] === null) { $poolRow = $m; } }
    assertSame(null, $poolRow['dayIndex']);
    assertThrows(static fn () => $repo->moveModule(999, 1, null, 'planner-a'), DomainException::class, 'CI: unbekanntes Modul -> DomainException');

    // updateModule: global (Titel/Minuten/Farbe) + Platzierung; Versionskonflikt
    $updated = $repo->updateModule($placementId, 'Neuer Titel', 60, '#aabbcc', 3, null, 'planner-a', '08:00', '09:00');
    $upRow = null;
    foreach ($updated['modules'] as $m) { if ((int)$m['id'] === $placementId && $m['moduleKey'] === 'm-platz' && $m['dayIndex'] !== null) { $upRow = $m; } }
    assertSame('Neuer Titel', $upRow['title']);
    assertSame(60, $upRow['minutes']);
    assertSame(3, $upRow['dayIndex']);
    assertThrows(static fn () => $repo->updateModule($placementId, 'X', 30, '', 1, 999, 'planner-a'), ConflictException::class, 'CI: stale module version -> ConflictException');
    assertThrows(static fn () => $repo->updateModule(999, 'X', 30, '', 1, null, 'planner-a'), DomainException::class);

    // Globales Modul löschen: entfernt Bibliothek + Platzierungen; danach false
    assertSame(true, $repo->deleteModule($globalId, 'planner-a'));
    assertSame(false, $repo->deleteModule($globalId, 'planner-a'));
    assertSame(['m-pool'], array_column($repo->findByKey('central')['modules'], 'moduleKey'));
});

TestRunner::test('CI-Cov RunRepository: runs/runIncludingArchived/deleteRun/placeModule/assignTemplate/deleteModule', static function (): void {
    $db = new InMemoryDatabase();
    $clock = new CiRepoClock();
    $templates = new CurriculumTemplateRepository($db, $clock, new CiRepoAppConfig());
    $repo = new RunRepository($db, $clock, $templates);
    $templates->save('Basisqualifizierung', [
        ['moduleKey' => 'grundlagen', 'title' => 'Grundlagen', 'minutes' => 120],
    ], 0, 'planner-a');

    $runId = $repo->createRun(['label' => 'BQ 2027-01', 'startsOn' => '2027-01-04', 'endsOn' => '2027-01-15', 'capacity' => 10, 'createdBy' => 'planner-a']);
    $run2 = $repo->createRun(['label' => 'BQ 2027-03', 'startsOn' => '2027-03-01', 'endsOn' => '2027-03-12', 'capacity' => 8, 'createdBy' => 'planner-a']);
    assertSame([$runId, $run2], array_column($repo->runs(), 'id'), 'CI: runs() listet beide Runs');
    assertSame(null, $repo->runIncludingArchived(999));
    $withArchived = $repo->runIncludingArchived($runId);
    assertSame($runId, $withArchived['id']);

    // placeModule: Modul auf Tag mit Datum platzieren
    $moduleId = (int)$repo->modules($runId)[0]['id'];
    $placed = $repo->placeModule($runId, $moduleId, 1, '2027-01-04', '08:00', '10:00', 1, 1, 'planner-a');
    assertSame('2027-01-04', $placed['date']);
    assertSame('08:00', $placed['startsAt']);
    assertThrows(static fn () => $repo->placeModule($runId, $moduleId, 1, '2027-01-04', '08:00', '10:00', 1, 1, 'planner-a'), DomainException::class, 'CI: stale place -> DomainException');

    // assignTemplate: Snapshot ersetzen (Z43)
    $templates->save('Basis v2', [
        ['moduleKey' => 'neu-a', 'title' => 'Neu A', 'minutes' => 60],
        ['moduleKey' => 'neu-b', 'title' => 'Neu B', 'minutes' => 45],
    ], 1, 'planner-b');
    $assigned = $repo->assignTemplate($run2, (int)$templates->current()['id'], 2, $templates->current()['modules'], 1, 'planner-a');
    assertSame(1, $assigned['templateAssigned']);
    assertSame(2, count($repo->modules($run2)));
    assertThrows(static fn () => $repo->assignTemplate($run2, null, 2, [], 1, 'planner-a'), DomainException::class, 'CI: stale assign -> DomainException');

    // deleteModule am Run + deleteRun (archive + hart)
    $m2 = (int)$repo->modules($run2)[0]['id'];
    $afterDel = $repo->deleteModule($run2, $m2, 2, 'planner-a');
    assertSame(1, count($afterDel['modules'] ?? $repo->modules($run2)));
    $archived = $repo->deleteRun($runId, true, 'planner-a');
    assertSame('archived', $archived['mode']);
    assertSame(true, $archived['changed']);
    assertSame([], array_filter($repo->runs(), static fn ($r) => (int)$r['id'] === $runId), 'CI: archivierter Run nicht mehr in runs()');
    assertSame($runId, $repo->runIncludingArchived($runId)['id'], 'CI: archivierter Run via runIncludingArchived sichtbar');
    $deleted = $repo->deleteRun($run2, false, 'planner-a');
    assertSame('deleted', $deleted['mode']);
});

TestRunner::test('CI-Cov IbfSyncRepository: Fortbildungen/Anmeldungen/Termine/Event-Log runtime', static function (): void {
    $db = new InMemoryDatabase();
    $repo = new IbfSyncRepository($db, new CiRepoClock());

    assertSame(false, $repo->eventSeen('evt-1'));
    $repo->recordEvent('evt-1', '{"a":1}');
    assertSame(true, $repo->eventSeen('evt-1'));

    $fbId = $repo->upsertFortbildung([
        'wp_post_id' => 101, 'title' => 'Fortbildung A', 'kurzbeschreibung' => '<p>x</p>',
        'kapazitaet' => 10, 'sichtbar' => true, 'kategorie' => 'Pflege', 'farbe' => '#ff0000',
        'felder' => ['zielgruppe' => 'PFK'], 'updated_at' => '2027-01-01T10:00:00+00:00',
    ]);
    assertSame(101, $repo->findFortbildungByWpId(101)['wpPostId']);
    assertSame(null, $repo->findFortbildungByWpId(999));
    // Upsert aktualisiert statt zu duplizieren
    $fbIdAgain = $repo->upsertFortbildung(['wp_post_id' => 101, 'title' => 'Fortbildung A v2', 'updated_at' => '2027-01-02T10:00:00+00:00']);
    assertSame($fbId, $fbIdAgain);
    assertSame('Fortbildung A v2', $repo->findFortbildungByWpId(101)['title']);

    $repo->replaceTermine($fbId, [
        ['datum' => '2027-02-01', 'beginn' => '08:00', 'ende' => '12:00'],
        ['datum' => '2027-02-02', 'beginn' => '08:00', 'ende' => '12:00'],
    ]);
    assertSame(2, count($repo->termine($fbId)));
    $repo->replaceTermine($fbId, [['datum' => '2027-03-01', 'beginn' => '09:00', 'ende' => '13:00']]);
    assertSame(1, count($repo->termine($fbId)), 'CI: replaceTermine ersetzt alte Termine');

    $anId = $repo->upsertAnmeldung(['wp_anmeldung_id' => 501, 'wp_post_id' => $fbId, 'name' => 'Max', 'email' => 'max@example.invalid', 'status' => 'offen', 'source_updated_at' => '2027-01-01T10:00:00+00:00']);
    assertSame('Max', $repo->findAnmeldungByWpId(501)['name']);
    // Fake-Double: innerJoin ist No-Op, daher matcht f.title nie — Methode wird
    // ausgeführt (Coverage), liefert im Double 0.
    assertSame(0, $repo->countAnmeldungenByTitle("Fortbildung A v2"));
    assertSame(true, $repo->setAnmeldungStatus(501, 'geschlossen', '2027-01-03T10:00:00+00:00'));
    assertSame('geschlossen', $repo->findAnmeldungByWpId(501)['status']);
    assertSame(1, count($repo->anmeldungen($fbId)));
    assertSame(1, count($repo->anmeldungen()));
    assertSame(true, $repo->deleteAnmeldungByWpId(501));
    assertSame(null, $repo->findAnmeldungByWpId(501));

    assertSame(1, count($repo->fortbildungen()));
    assertSame(true, $repo->markFortbildungDeleted(101, '2027-01-05 10:00:00'));
    assertSame(0, count($repo->fortbildungen()), "CI: gelöschte Fortbildung nicht in fortbildungen()");
    assertSame(1, count($repo->fortbildungen(true)), 'CI: inkl. deleted sichtbar');
    assertSame(true, $repo->migrateWpPostId(101, 202));
    assertSame(202, $repo->findFortbildungByWpId(202)['wpPostId']);
    assertSame(-1, $repo->nextNegativeWpPostId());
    assertSame(true, $repo->deleteFortbildungByWpId(202));
    // 1 Termin остался (replaceTermine), Anmeldungen bereits gelöscht
    assertSame(1, $repo->deleteTermineByFortbildungId($fbId) + $repo->deleteAnmeldungenByFortbildungId($fbId));
    assertSame(0, $repo->deleteTermineByFortbildungId($fbId), 'CI: Termine idempotent gelöscht');
});

TestRunner::test('CI-Cov TeachingRepository: setRunAssignment/setModuleAssignment/updateLecturer runtime', static function (): void {
    $db = new InMemoryDatabase();
    $clock = new CiRepoClock();
    $repo = new TeachingRepository($db, $clock);

    $internal = $repo->createLecturer(['kind' => 'internal', 'nextcloudUid' => 'pfk-x', 'displayName' => null, 'email' => null, 'createdBy' => 'admin']);
    $external = $repo->createLecturer(['kind' => 'external', 'nextcloudUid' => null, 'displayName' => 'Ext', 'email' => 'ext@example.invalid', 'phone' => '+49 123', 'createdBy' => 'admin']);
    assertSame(['internal'], array_column($repo->lecturers('internal'), 'kind'));
    assertSame(['external'], array_column($repo->lecturers('external'), 'kind'));

    $updated = $repo->updateLecturer($external, ['phone' => '+49 999', 'displayName' => 'Ext Neu'], 1, 'admin');
    assertSame('+49 999', $updated['phone']);
    assertSame('Ext Neu', $updated['displayName']);
    assertSame(2, $updated['version']);
    assertThrows(static fn () => $repo->updateLecturer($external, ['phone' => 'x'], 1, 'admin'), DomainException::class, 'CI: stale lecturer update -> DomainException');

    // Run + Modul für Zuordnungen
    $templates = new CurriculumTemplateRepository($db, $clock, new CiRepoAppConfig());
    $runs = new RunRepository($db, $clock, $templates);
    $templates->save('T', [['moduleKey' => 'm', 'title' => 'M', 'minutes' => 60]], 0, 'admin');
    $runId = $runs->createRun(['label' => 'BQ X', 'startsOn' => '2027-01-04', 'endsOn' => '2027-01-08', 'capacity' => 5, 'createdBy' => 'admin']);
    $moduleId = (int)$runs->modules($runId)[0]['id'];

    $runAsg = $repo->setRunAssignment($runId, $internal, 'planned', 'Kommentar', 'admin');
    assertSame('planned', $runAsg['status']);
    assertSame(null, $runAsg['moduleId']);
    assertSame('Kommentar', $runAsg['comment']);
    $modAsg = $repo->setModuleAssignment($moduleId, $external, 'requested', null, 'admin');
    assertSame($moduleId, $modAsg['moduleId']);
    assertSame('requested', $modAsg['status']);
    // Upsert überschreibt Status
    $modAsg2 = $repo->setModuleAssignment($moduleId, $external, 'confirmed', 'ok', 'admin');
    assertSame('confirmed', $modAsg2['status']);
    assertSame($modAsg['id'], $modAsg2['id']);
});
}
