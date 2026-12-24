<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\LogManager;
use App\Exceptions\ExceptionHandler;
use App\Http\Request;
use App\Http\Response;
use App\Http\ResponseEmitter;

class ExceptionServiceProvider extends ServiceProvider
{
    /**
     * Register the exception handler.
     */
    public function register(): void
    {
        $this->container()
            ->singleton(
                ExceptionHandler::class,
                function () {

                    return new ExceptionHandler(
                        $this->app,
                        $this->container()->get(LogManager::class),
                        $this->container()->get(Request::class),
                        $this->container()->get(Response::class),
                        $this->container()->get(ResponseEmitter::class),
                        BASE_PATH . '/storage/logs/application.log'
                    );
                }
            );
    }

    /**
     * Boot the exception handler.
     */
    public function boot(): void
    {
        $this->container()
            ->get(
                ExceptionHandler::class
            );
    }
}
