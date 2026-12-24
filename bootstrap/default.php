<?php

declare(strict_types=1);

/**
 * -----------------------------------------
 * Environment variable helper
 * -----------------------------------------
 */
if (!function_exists('env')) {

    function env(
        string $key,
        mixed $default = null
    ): mixed {

        $value = $_ENV[$key]
            ?? $_SERVER[$key]
            ?? getenv($key);

        return $value === false
            ? $default
            : $value;
    }
}

/**
 * -----------------------------------------
 * Base project path
 * -----------------------------------------
 */
if (!function_exists('base_path')) {

    function base_path(
        string $path = ''
    ): string {

        return BASE_PATH .
            ($path ? DIRECTORY_SEPARATOR . $path : '');
    }
}

/**
 * -----------------------------------------
 * Storage path helper
 * -----------------------------------------
 */
if (!function_exists('storage_path')) {

    function storage_path(
        string $path = ''
    ): string {

        return base_path('storage') .
            ($path ? DIRECTORY_SEPARATOR . $path : '');
    }
}

/**
 * -----------------------------------------
 * Log path helper
 * -----------------------------------------
 */
if (!function_exists('log_path')) {

    function log_path(
        string $path = ''
    ): string {

        return base_path('storage/logs') .
            ($path ? DIRECTORY_SEPARATOR . $path : '');
    }
}

