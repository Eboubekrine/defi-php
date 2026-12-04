<?php
declare(strict_types=1);

/*
 * Autoloader PSR-4 minimal : Chronos\Core\Router => app/Core/Router.php.
 * Aucune dépendance externe, aucun Composer requis.
 */
spl_autoload_register(static function (string $class): void {
    $prefix = 'Chronos\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = __DIR__ . '/' . $relative . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require __DIR__ . '/helpers.php';
