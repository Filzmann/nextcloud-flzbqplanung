<?php

declare(strict_types=1);

$appRoot = dirname(__DIR__);
$workspaceRoot = dirname($appRoot);

// Kategorie-A-Bundle (ADR 0004) zuerst registrieren, damit die Vendor-PSR-4-Präfixe
// vor dem app-lokalen Autoloader aufgelöst werden.
if (is_file($appRoot . '/vendor/flz-shared/php/vendor/autoload.php')) {
    require_once $appRoot . '/vendor/flz-shared/php/vendor/autoload.php';
}

spl_autoload_register(static function (string $class) use ($appRoot, $workspaceRoot): void {
    $mappings = [
        'OCA\\FlzDataProtection\\' => $appRoot . '/tests/stubs/FlzDataProtection/',
        'OCA\\FlzRecruitment\\' => $workspaceRoot . '/flzrecruitment/lib/',
        'OCA\\FlzBqPlanning\\' => $appRoot . '/lib/',
        'FlzBqPlanning\\Tests\\' => $appRoot . '/tests/',
    ];

    foreach ($mappings as $prefix => $root) {
        if (!str_starts_with($class, $prefix)) {
            continue;
        }
        $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
        $path = $root . $relative . '.php';
        if (is_file($path)) {
            require_once $path;
        }
        return;
    }
});

require_once __DIR__ . '/Support/template_source.php';
