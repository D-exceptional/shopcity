<?php

declare(strict_types=1);

namespace App\Providers;

use App\Auth\Jwt;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Register auth services.
     */
    public function register(): void
    {
        $app = $this->app;

        $jwtConfig = $app->config()->get('jwt');

        $app->singleton(
            Jwt::class, 
            fn () => new Jwt(
                secret: $jwtConfig['secret'],
                defaultTtl: (int) $jwtConfig['ttl']
            )
        );
    }

    /**
     * Boot the auth services.
     */
    public function boot(): void
    {
        // No boot process required for now
    }
}
