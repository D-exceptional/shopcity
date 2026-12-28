<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\Config;
use App\Core\LogManager;
use App\Exceptions\ExceptionHandler;
use App\Exceptions\ExceptionRenderer;
use App\Http\Request;
use App\Http\Response;
use App\Http\ResponseEmitter;

class ExceptionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $app = $this->app;
        
        /*
         * Renderer first, handler depend on it.
         */
        $app->singleton(
            ExceptionRenderer::class,
            fn () => new ExceptionRenderer(
                $app->get(Config::class),
                $app->get(Request::class),
                $app->get(Response::class),
                base_path()
            )
        );

        $app->singleton(
            ExceptionHandler::class,
            fn () => new ExceptionHandler(
                $app->get(Config::class),
                $app->get(LogManager::class),
                $app->get(ExceptionRenderer::class),
                $app->get(ResponseEmitter::class),
                base_path()
            )
        );
    }

    public function boot(): void
    {
        $app = $this->app;
        
        /*
         * Force creation now, so PHP error, exception
         * and shutdown handlers register early.
         * Without this, handler won't go exist until
         * something requests it from container.
         */
        $app->get(ExceptionHandler::class);
    }
}