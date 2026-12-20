<?php
declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');

require APP_PATH . '/core/Env.php';
Env::load(ROOT_PATH . '/.env');


spl_autoload_register(function (string $class): void {
    if (!preg_match('/^[A-Za-z0-9_]+$/', $class)) {
        return;
    }

    foreach (['core', 'controllers', 'models', 'services'] as $dir) {
        $file = APP_PATH . '/' . $dir . '/' . $class . '.php';
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

require APP_PATH . '/helpers/functions.php';
require APP_PATH . '/helpers/validators.php';

$config = require ROOT_PATH . '/config/app.php';
date_default_timezone_set($config['timezone']);


set_exception_handler(function (Throwable $e): void {
    $logDir = ROOT_PATH . '/storage/logs';
    if (is_dir($logDir)) {
        error_log(
            '[' . date('Y-m-d H:i:s') . '] ' . $e::class . ': ' . $e->getMessage()
            . ' in ' . $e->getFile() . ':' . $e->getLine() . PHP_EOL,
            3,
            $logDir . '/error.log'
        );
    }

    http_response_code(500);

    if (Env::bool('APP_DEBUG')) {
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Помилка: ' . $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine();
    } else {
        echo 'Сталася помилка. Спробуйте пізніше.';
    }
});

if (Env::bool('APP_DEBUG')) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

Auth::init();
Auth::sync();
$router = new Router();
require ROOT_PATH . '/config/routes.php';

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);