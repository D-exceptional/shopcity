<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\SessionInterface;
use App\Session\Drivers\FileDriver;
use App\Session\Drivers\RedisDriver;

class SessionServiceProvider extends ServiceProvider
{
    /**
     * Register the session service.
     */
    public function register(): void
    {
        $app = $this->app;

        $driver = $app->config()->get('session.driver');

        $app->singleton(
            SessionInterface::class,
            function () use ($app, $driver) {

                return match ($driver) {

                    'file' => $app->get(FileDriver::class),

                    'redis' => $app->get(RedisDriver::class),

                    default => throw new \RuntimeException(
                        "Unsupported session driver [{$driver}]."
                    ),
                };
            }
        );
    }

    /**
     * Boot the session service.
     */
    public function boot(): void
    {
        $app = $this->app;

        $app->get(SessionInterface::class)->start();
    }
}
