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
// LOAD BOOTSTRAP ENV HELPER
// ------------------------------------
require_once BASE_PATH . '/bootstrap/env.php';

// ------------------------------------
// IMPORT APPLICATION CLASS
// ------------------------------------
use App\Core\Application;

// ------------------------------------
// CREATE APPLICATION
// ------------------------------------
$app = new Application(BASE_PATH, false);

// ------------------------------------
// LOAD APPLICATION HELPERS
// ------------------------------------
require_once BASE_PATH . '/bootstrap/helpers.php';

// ------------------------------------
// BOOT APPLICATION IN CLI MODE
// ------------------------------------
$app->boot();

// ------------------------------------
// RETURN THE APPLICATION INSTANCE
// ------------------------------------
return $app;