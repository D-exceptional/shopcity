<?php

declare(strict_types=1);

namespace App\Providers;

use App\Events\EventDispatcher;

class EventServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $app = $this->app;

        $app->singleton(
            EventDispatcher::class,
            fn () => new EventDispatcher( $app )
        );
    }

    public function boot(): void
    {
        $app = $this->app;

        $dispatcher = $app->get(EventDispatcher::class);
        $events     = $app->config()->get('events', []);

        foreach ($events as $event => $listeners) {

            foreach ($listeners as $listener) {

                $dispatcher->listen(
                    $event,
                    $listener
                );
            }
        }
    }
}