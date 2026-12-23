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
        $this->container()
            ->singleton(
                Jwt::class, 
                fn () => new Jwt(
                    secret: $this->config()->get('jwt.secret'),
                    defaultTtl: (int) ($this->config()->get('jwt.ttl'))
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
