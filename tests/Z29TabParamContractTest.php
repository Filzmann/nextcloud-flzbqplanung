<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use OCA\FlzBqPlanning\Controller\PageController;
    use ReflectionMethod;

    final class Z29TabParamContractTest {
        public static function register(): void {
            TestRunner::test('Z29.1 PageController: activeTab() respektiert ?tab= gegen Berechtigungen, Default erster verfuegbarer Tab', static function (): void {
                $controllerSource = (string)file_get_contents(dirname(__DIR__) . '/lib/Controller/PageController.php');
                assertTrue(str_contains($controllerSource, "getParam('tab'"), 'PageController liest GET-Param tab');
                assertTrue(str_contains($controllerSource, "'activeTab' =>"), 'PageController uebergibt activeTab an das Template');

                // private activeTab() per Reflection direkt pruefen (kein DB noetig)
                $ref = new ReflectionMethod(PageController::class, 'activeTab');
                $ref->setAccessible(true);
                $controller = (new \ReflectionClass(PageController::class))->newInstanceWithoutConstructor();
                $caps = ['admin' => true, 'planning' => true, 'teaching' => true, 'publishing' => true, 'pfkPool' => true];

                // Default: runs (hasRunAccess true)
                $request = new class implements \OCP\IRequest {
                    public string $tab = '';
                    public function getParam(string $key, mixed $default = null): mixed {
                        return $key === 'tab' ? $this->tab : $default;
                    }
                };
                $prop = new \ReflectionProperty(PageController::class, 'request');
                $prop->setAccessible(true);
                $prop->setValue($controller, $request);

                $request->tab = '';
                assertSame('runs', $ref->invoke($controller, $caps, true), 'Default-Tab mit Run-Zugriff ist runs');
                $request->tab = 'vorlagen';
                assertSame('vorlagen', $ref->invoke($controller, $caps, true), '?tab=vorlagen wird respektiert');
                $request->tab = 'settings';
                assertSame('settings', $ref->invoke($controller, $caps, true), '?tab=settings (admin) wird respektiert');
                $request->tab = 'unsinn';
                assertSame('runs', $ref->invoke($controller, $caps, true), 'unbekannter Tab faellt auf Default zurueck');
                // ohne Run-Zugriff: Default vorlagen (planning), runs nicht erlaubt
                $request->tab = 'runs';
                assertSame('vorlagen', $ref->invoke($controller, $caps, false), 'ohne Run-Zugriff ist runs nicht waehlbar, Default vorlagen');
                // ohne planning: vorlagen/ibf nicht erlaubt
                $capsNoPlanning = ['admin' => true, 'planning' => false, 'teaching' => false, 'publishing' => false, 'pfkPool' => false];
                $request->tab = 'vorlagen';
                assertSame('runs', $ref->invoke($controller, $capsNoPlanning, true), 'ohne planning ist ?tab=vorlagen ungueltig -> runs');
                $request->tab = 'settings';
                assertSame('settings', $ref->invoke($controller, $capsNoPlanning, true), 'admin darf ?tab=settings');
            });

            TestRunner::test('Z29.2 Template: Tabs/Panels rendern aria-selected/hidden dynamisch aus $activeTab (alle 5 Tabs)', static function (): void {
                $template = (string)file_get_contents(dirname(__DIR__) . '/templates/index.php');
                $tabValues = ['runs' => 'runs', 'templates' => 'vorlagen', 'lecturers' => 'lecturers', 'ibf' => 'ibf', 'settings' => 'settings'];
                foreach ($tabValues as $id => $value) {
                    assertTrue(str_contains($template, '$activeTab === ' . var_export($value, true) . ' ? \'true\' : \'false\''), "Tab bq-tab-{$id}: aria-selected aus \$activeTab");
                    assertTrue((bool)preg_match('/id="bq-panel-' . $id . '"[\s\S]{0,120}?\$activeTab !== ' . preg_quote(var_export($value, true), '/') . '/', $template), "Panel bq-panel-{$id}: hidden aus \$activeTab");
                }
            });

            TestRunner::test('Z29.3 JS: alle template-Navigationen (Wechsel + create + delete) setzen tab=vorlagen', static function (): void {
                $js = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
                assertTrue(str_contains($js, "url.searchParams.set('tab', 'vorlagen')"), 'navigateToTemplate setzt tab=vorlagen');
                assertTrue(str_contains($js, "url.searchParams.set('template', key || 'central')"), 'navigateToTemplate setzt template=<key>');
                // create- und delete-Pfad nutzen navigateToTemplate
                assertTrue(str_contains($js, 'navigateToTemplate(newKey)'), 'create-Pfad navigiert ueber navigateToTemplate');
                assertTrue(str_contains($js, "navigateToTemplate('central')"), 'delete-Pfad navigiert auf central ueber navigateToTemplate');
            });
        }
    }

    Z29TabParamContractTest::register();
}
