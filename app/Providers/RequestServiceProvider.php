<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\Kernel;
use App\Core\View;
use App\Http\Request;
use App\Http\Response;
use App\Http\ResponseEmitter;

class RequestServiceProvider extends ServiceProvider
{
    /**
     * Register core HTTP services.
     */
    public function register(): void
    {
        $app = $this->app;

        /*
        |--------------------------------------------------------------------------
        | Request
        |--------------------------------------------------------------------------
        */

        $app->singleton(
            Request::class, 
            function () {
                return Request::capture();
            }
        );

        // Alias, so $app->get('request') still work
        $app->singleton(
            'request', 
            function () {
                return $app->get(Request::class);
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Response
        |--------------------------------------------------------------------------
        */

        $app->bind(
            Response::class,
            fn () => new Response(
                $app->get(View::class)
            )
        );

        /*
        |--------------------------------------------------------------------------
        | Response Emitter
        |--------------------------------------------------------------------------
        */

        $app->singleton(ResponseEmitter::class);

        /*
        |--------------------------------------------------------------------------
        | HTTP Kernel
        |--------------------------------------------------------------------------
        */

        $app->singleton(Kernel::class);
    }

    /**
     * Boot the core service.
     */
    public function boot(): void
    {
        // No core boot process is currently required.
    }
}