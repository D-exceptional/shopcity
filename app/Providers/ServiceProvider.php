<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\Application;
use App\Core\Container;
use App\Core\Config;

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

    /**
     * Make container available 
     * to all providers
     */
    public function container(): Container
    {
        return $this->app->container();
    }

    /**
     * Make config available 
     * to all providers
     */
    public function config(): Config
    {
        return $this->app->config();
    }
}