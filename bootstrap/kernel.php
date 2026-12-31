<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Container;
use App\Core\LogManager;

// ------------------------------------
// DEFINE ROOT PATH
// ------------------------------------
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

// ------------------------------------
// LOAD VENDOR AUTOLOADER
// ------------------------------------
require_once BASE_PATH . '/vendor/autoload.php';

// ------------------------------------
// LOAD FOUNDATION HELPERS
// ------------------------------------
require_once BASE_PATH . '/bootstrap/foundation.php';

// ------------------------------------
// LOAD LOGGING CONFIG
// ------------------------------------
$loggingConfig = require BASE_PATH . '/config/logging.php';

// ------------------------------------
// INITIALIZE APPLICATION
// ------------------------------------
$container = new Container();
$logger = new LogManager($loggingConfig);
$application = new Application(
    BASE_PATH,
    $container,
    $logger,
    $bootProviders ?? true
);

// ------------------------------------
// LOAD APPLICATION HELPERS
// ------------------------------------
require_once BASE_PATH . '/bootstrap/helpers.php';

// ------------------------------------
// BOOT APPLICATION
// ------------------------------------
$application->boot();

return $application;