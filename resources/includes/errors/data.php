<?php
$status  = $status  ?? 500;
$message = $message ?? 'Something went wrong.';
$method  = $method  ?? ($_SERVER['REQUEST_METHOD'] ?? 'GET');
$path    = $path    ?? parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$debug   = $debug   ?? false;

$digits = str_split((string) $status);

$titles = [
    401 => 'Unauthorized',
    403 => 'Forbidden',
    404 => 'Page Not Found',
    405 => 'Method Not Allowed',
    419 => 'Page Expired',
    422 => 'Validation Failed',
    429 => 'Too Many Requests',
    500 => 'Server Error',
];

$title = $titles[$status] ?? 'Error';