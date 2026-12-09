<?php

declare(strict_types=1);

/**
 * PSR-4 style autoloader for TelMe\ namespace.
 */
spl_autoload_register(static function (string $class): void {
    $prefix = 'TelMe\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $parts = explode('\\', $relative);
    if (count($parts) < 2) {
        return;
    }

    $baseDir = dirname(__DIR__);
    $dirMap = [
        'Config' => 'config',
        'Controllers' => 'controllers',
        'Helpers' => 'helpers',
        'Middleware' => 'middleware',
        'Models' => 'models',
        'Repositories' => 'repositories',
        'Services' => 'services',
    ];

    $top = array_shift($parts);
    $mapped = $dirMap[$top] ?? strtolower($top);
    $subPath = implode(DIRECTORY_SEPARATOR, $parts);

    $candidates = [
        $baseDir . DIRECTORY_SEPARATOR . $mapped . DIRECTORY_SEPARATOR . $subPath . '.php',
        $baseDir . DIRECTORY_SEPARATOR . $mapped . DIRECTORY_SEPARATOR . strtolower($subPath) . '.php',
    ];

    foreach ($candidates as $file) {
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});
