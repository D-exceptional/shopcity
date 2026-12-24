<?php

declare(strict_types=1);

// ------------------------------------
// DEFINE ROOT PATH
// ------------------------------------
define(
    'BASE_PATH',
    dirname(__DIR__)
);

// ------------------------------------
// LOAD VENDOR AUTOLOADER
// ------------------------------------
require_once BASE_PATH . '/vendor/autoload.php';

// ------------------------------------
// LOAD BOOTSTRAP DEFAULT HELPER
// ------------------------------------
require_once BASE_PATH . '/bootstrap/default.php';

// ------------------------------------
// LOAD LOGGING CONFIG
// ------------------------------------
$loggingConfig = require BASE_PATH . '/config/logging.php';

// ------------------------------------
// IMPORT STARTUP CLASSES
// ------------------------------------
use App\Core\Application;
use App\Core\Container;
use App\Core\LogManager;

// ------------------------------------
// INITIALIZE STARTUP CLASSES 
// ------------------------------------
$container = new Container();
$logger = new LogManager($loggingConfig);
$application = new Application(BASE_PATH, $container, $logger, false);

// ------------------------------------
// LOAD APPLICATION HELPERS
// ------------------------------------
require_once BASE_PATH . '/bootstrap/helpers.php';

// ------------------------------------
// BOOT APPLICATION IN CLI MODE
// ------------------------------------
$application->boot();

// ------------------------------------
// RETURN THE APPLICATION INSTANCE
// ------------------------------------
return $application;