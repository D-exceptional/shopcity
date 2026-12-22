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
        $this->container()
            ->singleton(
                CacheInterface::class,
                function () {

                    $driver = $this->config()
                        ->get('cache.driver', 'file');

                    return match ($driver) {

                        'apcu' =>  $this->container()->get(ApcuDriver::class),

                        'file' =>  $this->container()->get(FileDriver::class),

                        'redis' =>  $this->container()->get(RedisDriver::class),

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
    