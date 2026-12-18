<?php

declare(strict_types=1);

namespace FlzBqPlanning\Tests {
    use OCA\FlzBqPlanning\Service\CurriculumTemplateService;

    /**
     * Z34: Serverseitiger Vertrag — das Tagesende (day_end, z. B. 16:00) ist NICHT
     * das harte Slot-Ende: ein Modul darf bis zum Ende des sichtbaren Rasters enden
     * (clientseitig rangeEnd = naechste volle Stunde, z. B. 17:00). moduleSlot darf
     * ein Ende von 17:00 also NICHT ablehnen oder kuerzen.
     * Ausserdem: JS-Clamp nutzt denselben Raster-Endwert (planerRangeEnd) und der
     * Ghost wird in allen Abbruch-Pfaden (dragstart/dragleave/Escape/pagehide/dragend/drop) versteckt.
     */
    final class Z34PlanerClampGhostContractTest {
        public static function register(): void {
            TestRunner::test('Z34.1 moduleSlot erlaubt Ende jenseits von day_end (z. B. 17:00 bei Tagesende 16:00)', static function (): void {
                $service = new CurriculumTemplateService();
                $dayTimes = ['start' => '08:00', 'end' => '16:00'];
                // 60-Min-Modul startet 16:00 -> endet 17:00: serverseitig erlaubt, nicht gekuerzt.
                $slot = $service->moduleSlot(1, '16:00', 60, $dayTimes);
                assertSame('16:00', $slot['startsAt']);
                assertSame('17:00', $slot['endsAt'], 'Ende 17:00 muss erlaubt sein (sichtbares Raster endet 17:00)');
                // 300-Min-Modul startet 15:00 -> endet 20:00: Format bleibt HH:MM, kein Clamp auf day_end.
                $slot2 = $service->moduleSlot(1, '15:00', 300, $dayTimes);
                assertSame('20:00', $slot2['endsAt'], 'keine serverseitige Kuerzung gegen Tagesende');
                // 15-Min-Raster bleibt: 16:07 -> 16:00.
                $slot3 = $service->moduleSlot(1, '16:07', 60, $dayTimes);
                assertSame('16:00', $slot3['startsAt'], 'Snap auf 15-Min-Raster bleibt aktiv');
                assertSame('17:00', $slot3['endsAt']);
            });

            TestRunner::test('Z34.2 JS: Clamp nutzt Raster-Ende (planerRangeEnd), Ghost-Cleanup in allen Pfaden', static function (): void {
                $js = (string)file_get_contents(dirname(__DIR__) . '/js/main.js');
                // Clamp gegen max(dayEnd, planerRangeEnd) — derselbe Endwert wie Achse/Zonenhoehe.
                assertTrue((bool)preg_match('/axisEnd\s*=\s*Math\.max\([^;]*planerRangeEnd[^;]*\)/', $js), 'clampStartForZone muss axisEnd = max(dayEnd, planerRangeEnd) verwenden');
                assertTrue(str_contains($js, 'hideAllGhosts'), 'hideAllGhosts-Helfer fehlt');
                // dragstart resettet Ghosts, dragleave ausserhalb aller Zonen, Escape, pagehide.
                assertTrue((bool)preg_match("/addEventListener\\('dragstart'[\\s\\S]{0,600}?hideAllGhosts\\(\\)/", $js), 'dragstart muss Ghosts zuruecksetzen');
                assertTrue((bool)preg_match("/addEventListener\\('dragleave'[\\s\\S]{0,700}?hideAllGhosts\\(\\)/", $js), 'dragleave ausserhalb aller Zonen muss Ghosts verstecken');
                assertTrue((bool)preg_match("/key === 'Escape'[\\s\\S]{0,200}?clearDragPreview\\(\\)/", $js), 'Escape muss clearDragPreview() rufen');
                assertTrue((bool)preg_match("/addEventListener\\('pagehide'[\\s\\S]{0,120}?clearDragPreview\\(\\)/", $js), 'pagehide muss clearDragPreview() rufen');
                assertTrue((bool)preg_match("/addEventListener\\('dragend'[\\s\\S]{0,120}?clearDragPreview\\(\\)/", $js), 'dragend muss clearDragPreview() rufen (Bestehen)');
            });
        }
    }

    Z34PlanerClampGhostContractTest::register();
}
