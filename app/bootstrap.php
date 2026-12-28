<?php
/**
 * Amorçage de l'application : constantes, autoloader, fuseau horaire, session.
 */
declare(strict_types=1);

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}
if (!defined('APP_PATH')) {
    define('APP_PATH', ROOT_PATH . '/app');
}
if (!defined('PUBLIC_PATH')) {
    define('PUBLIC_PATH', ROOT_PATH . '/public');
}

require_once APP_PATH . '/Core/Autoloader.php';

use App\Core\Auth;
use App\Core\Config;

$config = Config::load();
date_default_timezone_set((string) ($config['app']['timezone'] ?? 'Africa/Brazzaville'));

if (!empty($config['app']['debug'])) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}

Auth::start();
