<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\QueueInterface;
use App\Queue\Drivers\DatabaseDriver;
use App\Queue\Drivers\RedisDriver;
use App\Queue\Queue;
use App\Models\Jobs;
use App\Redis\Redis;

class QueueServiceProvider extends ServiceProvider 
{
    /**
     * Register queue services.
     */
    public function register(): void
    {
        $app = $this->app;

        $app->singleton(
            RedisDriver::class,
            function () use ($app) {
                return new RedisDriver(
                    $app->get(Redis::class)->queue()
                );
            }
        );

        $app->singleton(
            QueueInterface::class, 
            function () use ($app) {
                return match ($app->config()->get('queue.driver', 'redis')) {
                    'database' => $app->get(DatabaseDriver::class),
                    default    => $app->get(RedisDriver::class),
                };
            }
        );

        $app->singleton(
            Queue::class, 
            function () use ($app) {
                return new Queue(
                    $app->get(QueueInterface::class),
                    $app->get(Jobs::class), 
                );
            }
        );
    }

    /**
     * Boot queue services.
     */
    public function boot(): void {}
}