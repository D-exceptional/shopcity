<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\Container;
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
        /*
        |--------------------------------------------------------------------------
        | Request
        |--------------------------------------------------------------------------
        */

        $this->container()
            ->singleton(
                Request::class, 
                function () {
                    return Request::capture();
                }
            );

        // Alias, so $container->get('request') still work
        $this->container()
            ->singleton(
                'request', 
                function (Container $container) {
                    return $container->get(Request::class);
                }
            );

        /*
        |--------------------------------------------------------------------------
        | Response
        |--------------------------------------------------------------------------
        */

        $this->container()
            ->bind(
                Response::class,
                fn (Container $container) => new Response(
                    $container->get(View::class)
                )
            );

        /*
        |--------------------------------------------------------------------------
        | Response Emitter
        |--------------------------------------------------------------------------
        */

        $this->container()
            ->singleton(
                ResponseEmitter::class
            );

        /*
        |--------------------------------------------------------------------------
        | HTTP Kernel
        |--------------------------------------------------------------------------
        */

        $this->container()
            ->singleton(
                Kernel::class
            );
    }

    /**
     * Boot the core service.
     */
    public function boot(): void
    {
        // No core boot process is currently required.
    }
}