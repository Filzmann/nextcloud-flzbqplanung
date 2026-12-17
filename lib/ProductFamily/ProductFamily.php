<?php

declare(strict_types=1);

namespace OCA\FlzBqPlanning\ProductFamily;

/**
 * App-lokale Deklaration der Produktfamilie (ProductFamily-V1-Vertrag, siehe
 * Parent docs/architecture.md). Einzige Quelle in dieser App für Familie,
 * Menü-Label, Reihenfolge innerhalb der Familie, Route und Menü-Flag; OrgSuite
 * liest sie über die ProductFamilyCapability aus und pflegt keine eigene Liste.
 */
final class ProductFamily {
    public const FAMILY = 'flz';
    public const NAVIGATION_LABEL = 'BQ-Planer';
    public const ORDER = 85;
    public const ROUTE = 'flzbqplanung.page.index';
    public const MENU = true;
}
