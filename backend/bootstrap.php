<?php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

define('BASE_PATH', dirname(__DIR__));

autoloadBackend();

$config = require __DIR__ . '/config.php';

\Backend\Database::configure($config);
\Backend\SessionManager::configure($config['session_name']);

function autoloadBackend(): void
{
    spl_autoload_register(function (string $class): void {
        $prefix = 'Backend\\';
        $baseDir = __DIR__ . '/lib/';

        if (strpos($class, $prefix) !== 0) {
            return;
        }

        $relativeClass = substr($class, strlen($prefix));
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

        if (is_file($file)) {
            require_once $file;
        }
    });
}
