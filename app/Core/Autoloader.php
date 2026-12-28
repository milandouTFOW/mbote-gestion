<?php
/**
 * Autoloader PSR-4 minimaliste (aucune dépendance Composer) :
 * App\Core\Router  →  app/Core/Router.php
 */
declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = APP_PATH . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require_once APP_PATH . '/Core/helpers.php';
