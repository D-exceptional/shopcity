<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\Application;

abstract class ServiceProvider
{
    public function __construct(
        protected Application $app
    ) {}

    /**
     * Register services into the container.
     */
    public function register(): void
    {}

    /**
     * Boot services after all providers
     * have been registered.
     */
    public function boot(): void
    {}
}