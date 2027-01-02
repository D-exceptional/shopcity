<?php

declare(strict_types=1);

// =========================================
// DEFINE BASE PATH
// =========================================
define('BASE_PATH', 
    dirname(__DIR__, 2)
);

// =========================================
// IMPORT QUEUE WORKER CLASS
// =========================================
use App\Queue\QueueWorker;

// =========================================
// BOOT APPLICATION
// =========================================
$app = require_once BASE_PATH . '/bootstrap/console.php';

// ===================================================
// INITIALIZE QUEUE WORKER
// ===================================================
$worker = $app->get(QueueWorker::class);

// =============================================
// GET WORKER TYPE FROM CLI PARAM (emails, otp)
// =============================================
$queue = $argv[1] ?? 'default';

// =========================================
// RUN QUEUE WORKER
// =========================================
$worker->work($queue);

