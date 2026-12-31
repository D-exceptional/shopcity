<?php

declare(strict_types=1);

// ------------------------------------
// DEFINE ROOT PATH
// ------------------------------------
define(
    'ROOT_PATH',
    dirname(__DIR__)
);

// ------------------------------------
// ERROR REPORTING
//
// Enable error reporting:
// Set the values to 1 for local development
// Set the values to 0 for production
// ------------------------------------
$isLocal = in_array($_ENV['APP_ENV'] ?? 'local', ['local', 'development']);
ini_set('display_errors', $isLocal ? '1' : '0');
ini_set('display_startup_errors', $isLocal ? '1' : '0');

error_reporting(E_ALL);

// ------------------------------------
// TRACK BOOT TIME
// ------------------------------------
$appStart = microtime(true);

// ------------------------------------
// BOOT APPLICATION 
// ------------------------------------
$app = require ROOT_PATH . '/bootstrap/app.php';

// ------------------------------------
// LOG FULL BOOT TIME (IN ms)
// ------------------------------------
$app->logger()
    ->channel('application')
    ->info('Application ready', [
        'total_boot_ms' => round((microtime(true) - $appStart) * 1000, 2),
    ]);

// ---------------------------------------------
// HANDLE INCOMING REQUEST VIA THE APPLICATION
// ---------------------------------------------
$app->handle();

/**
 * Use this block if you wish to use 
 * the kernel instead of the application 
 * to handle the request and emit the response.
 */

// ------------------------------------
// LOAD REQUEST CLASS
// ------------------------------------
// $request = $app->get(Request::class);

// ------------------------------------
// HANDLE INCOMING REQUEST VIA KERNEL
// ------------------------------------
// $kernel = $app->get(Kernel::class);
// $kernel->handle($request);
