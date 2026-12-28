<?php

declare(strict_types=1);

namespace App\Providers;

use App\Routing\Router;
use App\Routing\RouteLoader;
use App\Routing\UrlGenerator;

class RoutingServiceProvider extends ServiceProvider
{
    /**
     * Register routing services.
     */
    public function register(): void
    {
        $app = $this->app;

        /*
        |--------------------------------------------------------------------------
        | Router
        |--------------------------------------------------------------------------
        */

        $app->singleton(Router::class);

        /*
        |--------------------------------------------------------------------------
        | Route Loader
        |--------------------------------------------------------------------------
        */

        $app->singleton(RouteLoader::class);

        /*
        |--------------------------------------------------------------------------
        | Url Generator
        |--------------------------------------------------------------------------
        */

        $app->singleton(
            UrlGenerator::class,
            fn () =>
                new UrlGenerator(
                    $app->get(Router::class)
                )
        );
    }

    /**
     * Boot the routing system.
     */
    public function boot(): void
    {
        $app = $this->app;

        $app->get(RouteLoader::class)->load();
    }
}
