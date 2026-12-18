<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    /**
     * Z35: kompakte Kopfzeile im Vorlagen-Tab und keine Erklaerungstexte mehr.
     * - Speichern-Button inline rechts neben dem Titel-Input (gleiches Formular, eine Zeile via CSS)
     * - Untertitel unter "Basisqualifizierung" entfernt (Feedback-Status bleibt)
     * - graue Info-Texte (Drag&Drop-Hinweis, Kurstage-Hinweis) ueber der Tabelle entfernt
     * - Tagesbeginn/-ende-Zeile und Form-Submit-Vertrag bleiben
     */
    final class Z35CompactHeaderContractTest {
        public static function register(): void {
            TestRunner::test('Z35.1 Template: Untertitel + Info-Texte entfernt, Tageszeiten-Zeile bleibt', static function (): void {
                $template = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
                assertTrue(!str_contains($template, 'Termine, Curriculum, Dozentinnen und Praxisreflexionen'), 'Z35: Untertitel unter Basisqualifizierung muss entfernt sein');
                assertTrue(str_contains($template, 'id="bq-feedback"'), 'Z35: Feedback-Statusmeldung muss bleiben');
                assertTrue(!str_contains($template, 'bq-planer-help'), 'Z35: Hinweiskasten ueber der Tabelle muss entfallen');
                assertTrue(!str_contains($template, 'bq-planer-span-note'), 'Z35: Kurstage-Hinweis muss entfallen');
                assertTrue(!str_contains($template, 'Drag & Drop: horizontal Tag wechseln'), 'Z35: Drag&Drop-Erklaertext muss entfallen');
                assertTrue(!str_contains($template, 'Kurstage 1-%s ab %s'), 'Z35: Kurstage-Erklaertext muss entfallen');
                assertTrue(str_contains($template, 'data-planer-day-time="start"'), 'Z35: Tagesbeginn-Zeile muss bleiben');
                assertTrue(str_contains($template, 'data-planer-day-time="end"'), 'Z35: Tagesende-Zeile muss bleiben');
            });

            TestRunner::test('Z35.2 Template: Titel-Form inline (Input -> Button) mit unveraendertem Vertrag', static function (): void {
                $template = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
                $formPos = strpos($template, 'id="bq-template-title-form"');
                assertTrue($formPos !== false, 'Z35: Titelfeld-Form fehlt');
                $form = substr($template, $formPos, 1200);
                $inputPos = strpos($form, 'name="title"');
                $btnPos = strpos($form, '<button type="submit"');
                assertTrue($inputPos !== false && $btnPos !== false && $inputPos < $btnPos, 'Z35: Speichern-Button muss direkt nach dem Titel-Input stehen (eine Zeile)');
                assertTrue((bool)preg_match('/id="bq-template-title-form"[^>]*data-method="PUT"/', $template), 'Z35: Form-Vertrag (PUT) muss unveraendert bleiben');
                assertTrue(str_contains($template, '<label for="bq-template-title-input">'), 'Z35: Label fuer Titel-Input muss bleiben (ARIA)');
            });

            TestRunner::test('Z35.3 CSS: eine Zeile in der Kopfzeile (nowrap + flex-Input)', static function (): void {
                $css = (string)file_get_contents(dirname(__DIR__) . '/css/style.css');
                assertTrue((bool)preg_match('/\.bq-templates-bar form\s*\{[^}]*flex-wrap:\s*nowrap/s', $css), 'Z35: Titelfeld-Form darf nicht umbrechen (nowrap)');
                assertTrue((bool)preg_match('/\.bq-template-title-form input\[name="title"\]\s*\{[^}]*flex:\s*1/s', $css), 'Z35: Titel-Input muss flex wachsen');
                assertTrue(!str_contains($css, '.bq-planer-help'), 'Z35: Hilfetext-CSS muss entfernt sein');
                assertTrue(!str_contains($css, '.bq-planer-span-note'), 'Z35: Span-Note-CSS muss entfernt sein');
            });
        }
    }

    Z35CompactHeaderContractTest::register();
}
