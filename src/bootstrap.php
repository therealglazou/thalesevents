<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('APP_VERSION', '1.7.4');

spl_autoload_register(static function (string $class): void {
    $file = APP_ROOT . '/src/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require APP_ROOT . '/src/helpers.php';

$configFile = APP_ROOT . '/config/config.php';
if (!is_file($configFile)) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo "ThalesEvents n'est pas encore installé. Lancez ./install.sh (Linux) ou ./install-macos.sh (macOS).\n"
       . "ThalesEvents is not installed yet. Run ./install.sh (Linux) or ./install-macos.sh (macOS).";
    exit;
}
Config::load(require $configFile);
date_default_timezone_set((string) Config::get('timezone', 'Europe/Paris'));

ini_set('display_errors', Config::get('debug', false) ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', APP_ROOT . '/storage/logs/php-error.log');
error_reporting(E_ALL);
