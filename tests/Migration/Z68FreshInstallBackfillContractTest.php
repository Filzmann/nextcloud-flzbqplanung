<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

// Z68 (CI Store-Review Dry-Run): Auf frischer Installation lief der Z43-Backfill in
// changeSchema gegen eine noch nicht existierende Tabelle -> WARN "no such table:
// oc_flz_bq_runs" im nextcloud.log waehrend app:enable. Fix: Backfill in
// postSchemaChange (Schema ist dann angewendet) + Exists-Check gegen information_schema;
// "no such table" wird leise uebersprungen, nur echte Fehler loggen ein WARN.

TestRunner::test('Z68.1 Version000015: Backfill liegt in postSchemaChange, nicht in changeSchema', static function (): void {
    $src = (string)file_get_contents(dirname(__DIR__, 2) . '/lib/Migration/Version000015Date202612280001.php');
    assertTrue(str_contains($src, 'function postSchemaChange'), 'Z68: postSchemaChange fehlt — Backfill muss nach dem Schema-Apply laufen');
    // changeSchema darf den Backfill nicht mehr direkt aufrufen
    assertTrue((bool)preg_match('/function changeSchema[\s\S]*?\n    \}\n/s', $src), 'Z68: changeSchema nicht gefunden');
    $changeSchema = (string)preg_replace('/[\s\S]*function changeSchema/', 'function changeSchema', $src);
    $changeSchemaBody = substr($changeSchema, 0, (int)strpos($changeSchema, 'function postSchemaChange'));
    assertTrue(!str_contains($changeSchemaBody, 'backfill('), 'Z68: changeSchema darf backfill() nicht aufrufen (frische Installation: Tabelle existiert in der DB noch nicht)');
    assertTrue(str_contains($src, 'postSchemaChange') && (bool)preg_match('/function postSchemaChange[\s\S]*?\$this->backfill\(\$output\)/', $src), 'Z68: postSchemaChange muss backfill() aufrufen');
});

TestRunner::test('Z68.2 Version000015: backfill() prueft Tabellen-Existenz (information_schema) und behandelt "no such table" leise', static function (): void {
    $src = (string)file_get_contents(dirname(__DIR__, 2) . '/lib/Migration/Version000015Date202612280001.php');
    assertTrue(str_contains($src, 'information_schema.TABLES'), 'Z68: Exists-Check gegen information_schema fehlt');
    assertTrue(str_contains($src, "TABLE_SCHEMA = DATABASE()"), 'Z68: Exists-Check muss das aktuelle Schema (DATABASE()) verwenden');
    assertTrue(str_contains($src, "'no such table'"), 'Z68: "no such table" muss explizit leise behandelt werden (kein WARN)');
    // WARN nur noch im catch fuer echte Fehler
    assertTrue((bool)preg_match("/catch \(\\\\Throwable \\\$e\) \{[\s\S]*?no such table[\s\S]*?return;[\s\S]*?warning\(/", $src), 'Z68: catch muss "no such table" vor dem WARN abfangen');
});
