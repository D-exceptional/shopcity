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
// IMPORT APPLICATION CLASS
// ------------------------------------
use App\Core\Application;

// ------------------------------------
// CREATE APPLICATION
// ------------------------------------
$app = new Application(BASE_PATH);

// ------------------------------------
// BOOT APPLICATION
// ------------------------------------
$app->boot();

// ------------------------------------
// LOAD APPLICATION HELPERS
// ------------------------------------
require_once BASE_PATH . '/bootstrap/helpers.php';

// ------------------------------------
// RETURN THE APPLICATION INSTANCE
// ------------------------------------
return $app;