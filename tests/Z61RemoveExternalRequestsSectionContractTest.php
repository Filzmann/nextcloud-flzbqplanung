<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests;

/**
 * Z61: Die Sektion „Externe Anfragen“ unten auf dem Dozentinnen-Tab entfällt —
 * Infos/Aktionen (angefragt/eingebucht) laufen über die Zuordnungs-Spalte der
 * Übersichtstabelle (Z54/Z59). Serverseitige Transition-Endpunkte bleiben erhalten.
 */

TestRunner::test('Z61 Template: Sektion „Externe Anfragen“ (Überschrift + Karten + Aktions-Buttons) entfernt', static function (): void {
    $template = (string)file_get_contents(__DIR__ . '/../templates/index.php');
    $panelStart = strpos($template, 'id="bq-panel-lecturers"');
    assertTrue($panelStart !== false, 'Z61: Dozentinnen-Panel fehlt');
    $panel = substr($template, $panelStart);

    assertTrue(!str_contains($panel, 'bq-requests-title'), 'Z61: Überschrift „Externe Anfragen“ (bq-requests-title) muss entfernt sein');
    assertTrue((bool)preg_match('/<h2[^>]*>Externe Anfragen<\\/h2>/', $panel) === false, 'Z61: h2 „Externe Anfragen“ muss entfernt sein');
    assertTrue(!str_contains($panel, 'class="bq-request"'), 'Z61: Anfrage-Karten (article.bq-request) müssen entfernt sein');
    assertTrue(!str_contains($panel, '/transition"'), 'Z61: Aktions-Formulare (POST .../transition) im Tab müssen entfernt sein');
    foreach (['Zusage erfassen', 'Ablehnung erfassen', 'Anfrage absagen', 'Zusage absagen', 'Noch keine externen Dozentinnen angefragt.'] as $text) {
        assertTrue(!str_contains($panel, $text), "Z61: Text „{$text}“ muss aus dem Dozentinnen-Tab entfernt sein");
    }
    // Zuordnungs-Spalte bleibt erhalten (Z54/Z59 deckt die Aktionen ab)
    assertTrue(str_contains($panel, 'data-assignments'), 'Z61: Zuordnungs-Spalte muss erhalten bleiben');
    assertTrue(str_contains($panel, 'data-assignment-status'), 'Z61: Status-Select (geplant/angefragt/eingebucht) muss erhalten bleiben');
});

TestRunner::test('Z61 Template: keine toten lokalen Variablen der entfernten Sektion mehr', static function (): void {
    $template = (string)file_get_contents(__DIR__ . '/../templates/index.php');
    assertTrue(!str_contains($template, '$requestStatusNames'), 'Z61: $requestStatusNames wird nur noch von der entfernten Sektion genutzt');
    assertTrue(!str_contains($template, '$moduleLabels'), 'Z61: $moduleLabels wird nur noch von der entfernten Sektion genutzt');
});

TestRunner::test('Z61 Vertrag: serverseitige Transition-/Assignment-Endpunkte bleiben erhalten (Z47f/Z54/Z59)', static function (): void {
    $routes = (string)file_get_contents(__DIR__ . '/../appinfo/routes.php');
    assertTrue(str_contains($routes, "teaching#transitionRequest"), 'Z61: Route transitionRequest muss serverseitig erhalten bleiben');
    assertTrue(str_contains($routes, "teaching#setAssignment"), 'Z61: Route setAssignment muss erhalten bleiben');
    assertTrue(str_contains($routes, "teaching#setModuleAssignment"), 'Z61: Route setModuleAssignment (Z59) muss erhalten bleiben');
    // Controller-Methoden existieren weiterhin
    assertTrue(method_exists(\OCA\FlzBqPlanning\Controller\TeachingController::class, 'transitionRequest'), 'Z61: transitionRequest am Controller fehlt');
    assertTrue(method_exists(\OCA\FlzBqPlanning\Controller\TeachingController::class, 'setModuleAssignment'), 'Z61: setModuleAssignment am Controller fehlt');
});

TestRunner::test('Z61 JS: kein exklusiver Handler für die entfernte Sektion; generischer data-endpoint-Form-Handler bleibt', static function (): void {
    $script = (string)file_get_contents(__DIR__ . '/../js/main.js');
    assertTrue(!str_contains($script, 'bq-request'), 'Z61: JS darf keinen bq-request-spezifischen Handler mehr haben');
    assertTrue(!str_contains($script, '/transition'), 'Z61: JS darf keinen transition-spezifischen Handler mehr haben');
    // Der generische data-endpoint-Form-Submit (wird u. a. von anderen Formularen genutzt) bleibt
    assertTrue(str_contains($script, 'data-endpoint'), 'Z61: generischer data-endpoint-Handler muss für andere Formulare erhalten bleiben');
    // Zuordnungs-Handler (Z54/Z59) bleiben
    assertTrue(str_contains($script, 'data-assignment-status'), 'Z61: Zuordnungs-Status-Handler muss erhalten bleiben');
    assertTrue(str_contains($script, '/assignment'), 'Z61: Assignment-Endpunkte im JS müssen erhalten bleiben');
});
