<?php

declare(strict_types=1);

namespace App\Providers;

use App\Database\Connection;
use App\Database\Database;
use PDO;

class DatabaseServiceProvider extends ServiceProvider 
{
    /**
     * Register database services.
     */
    public function register(): void
    {
        $app = $this->app;

        $app->singleton(
            Connection::class, 
            function () use ($app) {
                return new Connection($app);
            }
        );

        $app->singleton(
            Database::class, 
            function () use ($app) {
                return new Database($app->get(Connection::class));
            }
        );

        // Optional: allow type-hinting PDO directly anywhere
        $app->singleton(
            PDO::class, 
            function () use ($app) {
                return $app->get(Connection::class)->getConnection();
            }
        );
    }

    /**
     * Boot database services.
     */
    public function boot(): void {}
}