<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\CacheInterface;
use App\Cache\Drivers\ApcuDriver;
use App\Cache\Drivers\FileDriver;
use App\Cache\Drivers\RedisDriver;
use App\Cache\CacheManager;

class CacheServiceProvider extends ServiceProvider
{
    /**
     * Register the cache service.
     */
    public function register(): void
    {
        $app = $this->app;

        $driver = $app->config()->get('cache.driver');

        $app->singleton(
            CacheInterface::class,
            function () use ($app, $driver) {

                return match ($driver) {

                    'apcu' =>  $app->get(ApcuDriver::class),

                    'file' =>  $app->get(FileDriver::class),

                    'redis' => $app->get(RedisDriver::class),

                    default => throw new \RuntimeException(
                        "Unsupported cache driver [{$driver}]."
                    ),
                };
            }
        );
    }

    /**
     * Boot the cache service.
     */
    public function boot(): void
    {
        // No cache boot process is currently required.
    }
}
    