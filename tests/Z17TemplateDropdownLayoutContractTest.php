<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

/**
 * Z17: Vorlagen-Tabelle -> Dropdown, kompakte Kopfzeile, weniger Ueberschriften/Leerraum.
 */
final class Z17TemplateDropdownLayoutContractTest {
    public static function register(): void {
        TestRunner::test('Z17 Repository: findByKey oeffentlich, CENTRAL_KEY public, current() delegiert', static function (): void {
            $repo = (string)file_get_contents(dirname(__DIR__) . '/lib/Repository/CurriculumTemplateRepository.php');
            assertTrue(str_contains($repo, 'public const CENTRAL_KEY'), 'Z17: CENTRAL_KEY muss public sein (PageController referenziert ihn)');
            assertTrue(str_contains($repo, 'public function findByKey(string $key)'), 'Z17: findByKey(string $key) fehlt im Repository');
            assertTrue((bool)preg_match('/function current\(\)[^}]*findByKey\(self::CENTRAL_KEY\)/s', $repo), 'Z17: current() muss an findByKey(self::CENTRAL_KEY) delegieren');
        });

        TestRunner::test('Z17 PageController: template-GET-Parameter waehlt angezeigte Vorlage', static function (): void {
            $ctrl = (string)file_get_contents(dirname(__DIR__) . '/lib/Controller/PageController.php');
            assertTrue(str_contains($ctrl, "getParam('template'"), 'Z17: PageController liest GET-Param template');
            assertTrue(str_contains($ctrl, 'findByKey('), 'Z17: PageController nutzt findByKey fuer die gewaehlte Vorlage');
            assertTrue(str_contains($ctrl, "'selectedTemplateKey'"), 'Z17: selectedTemplateKey wird ans Template gegeben');
        });

        TestRunner::test('Z17 Template: eine Ueberschrift, Dropdown + Meta + Titelfeld in einer Zeile, Planer ohne eigene h2', static function (): void {
            $tpl = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
            $panelStart = strpos($tpl, 'id="bq-panel-templates"');
            assertTrue($panelStart !== false, 'Vorlagen-Panel fehlt');
            $panel = substr($tpl, $panelStart, strpos($tpl, 'id="bq-panel-lecturers"') - $panelStart);
            // genau eine Bereichs-Ueberschrift im Panel
            assertTrue(substr_count($panel, '<h2') === 1, 'Z17: Panel darf nur noch eine h2 haben, gefunden: ' . substr_count($panel, '<h2'));
            assertTrue(str_contains($panel, 'id="bq-template-select"'), 'Z17: Dropdown bq-template-select fehlt');
            assertTrue(str_contains($panel, 'data-template-select'), 'Z17: data-template-select fuer JS-Wechsel fehlt');
            assertTrue((bool)preg_match('/<option value="<\?php p\(\(string\)\(\$template\[\'key\'\] \?\? \'\'\)\); \?>"/', $panel), 'Z17: Optionen mit template-key als value fehlen');
            assertTrue(str_contains($panel, 'selected'), 'Z17: gewaehlte Vorlage muss selected markiert sein');
            assertTrue(str_contains($panel, 'data-template-meta'), 'Z17: Meta-Anzeige (Version/Modulanzahl) neben Dropdown fehlt');
            assertTrue(!str_contains($panel, 'id="bq-templates-list"'), 'Z17: alte Tabelle darf nicht mehr gerendert werden');
            assertTrue(!str_contains($panel, 'id="bq-planer-title"'), 'Z17: Planer-Ueberschrift (Wochenplaner) muss entfernt sein');
            // Titelfeld bleibt im Panel vor dem Planer
            $posForm = strpos($panel, 'id="bq-template-title-form"');
            $posPlaner = strpos($panel, 'data-planer-week');
            assertTrue($posForm !== false && $posPlaner !== false && $posForm < $posPlaner, 'Z17: Titelfeld muss vor dem Planer stehen');
            // Hilfetexte gekuerzt
            assertTrue(!str_contains($panel, 'Module per Drag & Drop in der Wochentabelle platzieren'), 'Z17: langer Hilfetext muss gekuerzt sein');
            assertTrue(!str_contains($panel, 'Drag & Drop: horizontal Tag wechseln, vertikal Startzeit'), 'Z35: Bedienhinweis ueber der Tabelle muss entfallen sein');
            assertTrue(!str_contains($panel, 'Jede Spalte mit Tag-Nummer'), 'Z17: langer Sonntags-Erklaertext muss gekuerzt sein');
        });

        TestRunner::test('Z17 JS: Dropdown-Wechsel navigiert mit ?template=key', static function (): void {
            $js = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
            assertTrue(str_contains($js, 'data-template-select'), 'Z17: main.js verdrahtet das Dropdown nicht');
            assertTrue(str_contains($js, "searchParams.set('template'"), 'Z17: main.js setzt template-Query-Param');
            assertTrue(str_contains($js, 'location.assign('), 'Z17: main.js laedt die gewaehlte Vorlage per location.assign');
        });

        TestRunner::test('Z17 CSS: kompakte Kopfzeile + reduzierte Abstaende im Vorlagen-Panel', static function (): void {
            $css = (string)file_get_contents(dirname(__DIR__) . '/css/style.css');
            assertTrue((bool)preg_match('/\.bq-templates-bar\s*\{[^}]*display:\s*flex/s', $css), 'Z17: .bq-templates-bar als kompakte Zeile fehlt');
            assertTrue((bool)preg_match('/#bq-panel-templates\s+[^\{]*\{[^}]*margin/s', $css), 'Z17: reduzierte Abstaende im Vorlagen-Panel fehlen');
        });
    }
}

Z17TemplateDropdownLayoutContractTest::register();
