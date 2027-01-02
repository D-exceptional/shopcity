<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Application;
use App\Core\Container;
use App\Core\LogManager;
use App\Routing\UrlGenerator;

/**
 * -----------------------------------------
 * Dual (application & getter) helper
 * -----------------------------------------
 */
if (!function_exists('app')) {

    function app(
        ?string $abstract = null
    ): mixed {

        $app = Application::getInstance();

       return $abstract === null ? $app : $app->get($abstract);
    }
}

/**
 * -----------------------------------------
 * Container helper
 * -----------------------------------------
 */
if (!function_exists('container')) {

    function container(): Container
    {
        return app()
            ->container();
    }
}

/**
 * -----------------------------------------
 * Config helper
 * -----------------------------------------
 */
if (!function_exists('config')) {

    function config(
        string $key,
        mixed $default = null
    ): mixed {

        return app()
            ->get(Config::class)
            ->get($key, $default);
    }
}

/**
 * -----------------------------------------
 * Route url helper
 * -----------------------------------------
 */
if (!function_exists('route')) {

    /**
     * Generate a URL from a named route.
     */
    function route(
        string $name,
        array $parameters = []
    ): string {

        return app()
            ->get(UrlGenerator::class)
            ->route(
                $name,
                $parameters
            );
    }
}

/**
 * -----------------------------------------
 * Logger helper
 * -----------------------------------------
 */
if (!function_exists('logger')) {

    /**
     * Get logger class
     */
    function logger(): LogManager
    {
        return app()
            ->get(LogManager::class);
    }
}

/**
 * -----------------------------------------------
 * Generate asset url with optional versioning
 * -----------------------------------------------
 */
if (!function_exists('asset')) {

    function asset(
        string $path
    ): string {

        $path = ltrim($path, '/');

        $url = '/assets/' . $path;

        return $url;
    }
}

/**
 * -----------------------------------------------
 * Generate asset url with full versioning
 * -----------------------------------------------
 */
if (!function_exists('asset_versioned')) {

    function asset_versioned(
        string $path
    ): string {
        
        $publicUrl = asset($path);
        
        $absolutePath = $_SERVER['DOCUMENT_ROOT'] . $publicUrl;

        if (is_file($absolutePath)) {
            return $publicUrl . '?v=' . filemtime($absolutePath);
        }

        return $publicUrl;
    }
}
