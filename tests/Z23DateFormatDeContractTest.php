<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

/**
 * Z23: Alle sichtbaren Datums-Ausgaben in der NC-App müssen deutsches Format
 * (tt.mm.jjjj, z. B. 17.12.2026) liefern — in templates/index.php via $flzDatumDe
 * und in js/main.js + js/ibf.js via flzBqFormatDateDe. ISO (JJJJ-MM-TT) nur
 * intern/technisch. Datums-Inputs tragen den Platzhalter "tt.mm.jjjj".
 * Ausnahme: Auto-Titel-Schema "BQ 2026-01" (technischer Name) bleibt.
 */
final class Z23DateFormatDeContractTest {
    public static function register(): void {
        TestRunner::test('Z23 Template: $flzDatumDe-Helper vorhanden und an allen sichtbaren Datums-Zellen genutzt', static function (): void {
            $tpl = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
            assertTrue((bool)preg_match('/\$flzDatumDe\s*=\s*static function/', $tpl), 'Z23: $flzDatumDe-Helper fehlt im Template');
            assertTrue(str_contains($tpl, "\$flzDatumDe((string)(\$termin['datum'] ?? ''))"), 'Z23: Termin-Datum (IBF-Übersicht) muss $flzDatumDe nutzen');
            assertTrue(str_contains($tpl, "\$flzDatumDe((string)(\$ibfFb['anmeldeschluss'] ?? ''))"), 'Z23: Anmeldeschluss (IBF-Übersicht) muss $flzDatumDe nutzen');
            assertTrue(str_contains($tpl, "\$flzDatumDe((string)(\$ibfAn['sourceUpdatedAt'] ?? ''))"), 'Z23: Anmeldedatum (Gesamtübersicht) muss $flzDatumDe nutzen');
            assertTrue((bool)preg_match('/p\(\$flzDatumDe\(\(string\)\$run\[\'startsOn\'\]\)\)/', $tpl), 'Z23: Run-Start muss $flzDatumDe nutzen');
            assertTrue((bool)preg_match('/p\(\$flzDatumDe\(\(string\)\$run\[\'endsOn\'\]\)\)/', $tpl), 'Z23: Run-Ende muss $flzDatumDe nutzen');
            assertTrue(!preg_match('/<td><\?php p\(\(string\)\(\$termin\[\'datum\'\] \?\? \'\'\)\); \?>/', $tpl), 'Z23: rohes Termin-Datum darf nicht mehr ausgegeben werden');
            assertTrue(!preg_match('/<td><\?php p\(\(string\)\(\$ibfFb\[\'anmeldeschluss\'\] \?\? \'\'\)\); \?>/', $tpl), 'Z23: roher Anmeldeschluss darf nicht mehr ausgegeben werden');
            assertTrue(!preg_match('/<td><\?php p\(\(string\)\(\$ibfAn\[\'sourceUpdatedAt\'\] \?\? \'\'\)\); \?>/', $tpl), 'Z23: rohes Anmeldedatum darf nicht mehr ausgegeben werden');
        });

        TestRunner::test('Z23 Template: alle type="date"-Inputs mit Platzhalter tt.mm.jjjj', static function (): void {
            $tpl = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
            preg_match_all('/<input[^>]*type="date"[^>]*>/', $tpl, $m);
            assertTrue(count($m[0]) >= 5, 'Z23: mindestens 5 date-Inputs erwartet (Z47: Legacy-Run-Formulare entfernt), gefunden ' . count($m[0]));
            foreach ($m[0] as $tag) {
                assertTrue(str_contains($tag, 'placeholder="tt.mm.jjjj"'), 'Z23: date-Input ohne Platzhalter tt.mm.jjjj: ' . substr($tag, 0, 120));
            }
        });

        TestRunner::test('Z23 JS: flzBqFormatDateDe in main.js + ibf.js; Vorschlags-Texte formatiert', static function (): void {
            $main = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
            $ibf  = (string)file_get_contents(dirname(__DIR__) . '/js/ibf.js');
            assertTrue((bool)preg_match('/globalThis\.flzBqFormatDateDe\s*=\s*globalThis\.flzBqFormatDateDe\s*\|\|/', $main), 'Z23: main.js muss flzBqFormatDateDe als guarded global definieren');
            assertTrue(str_contains($ibf, 'flzBqFormatDateDe'), 'Z23: ibf.js braucht flzBqFormatDateDe (Fallback)');
            assertTrue((bool)preg_match('/formatDateDe\(proposal\.startsOn\)/', $main), 'Z23: Monatsvorschlag-Text muss formatDateDe(proposal.startsOn) nutzen');
            assertTrue((bool)preg_match('/formatDateDe\(month\.proposal\.startsOn\)/', $main), 'Z23: Jahresvorschau muss formatDateDe(month.proposal.startsOn) nutzen');
            assertTrue(str_contains($ibf, 'type="date" name="termin_datum[]" required placeholder="tt.mm.jjjj"'), 'Z23: Termin-Datum-Input braucht placeholder="tt.mm.jjjj"');
        });
    }
}

Z23DateFormatDeContractTest::register();
