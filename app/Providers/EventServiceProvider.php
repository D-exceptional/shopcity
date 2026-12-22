<?php

declare(strict_types=1);

namespace App\Providers;

use App\Events\EventDispatcher;

class EventServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container()
            ->singleton(
                EventDispatcher::class,
                fn () => new EventDispatcher(
                    $this->app
                )
            );
    }

    public function boot(): void
    {
        $dispatcher = $this->container()
            ->get(EventDispatcher::class);

        $events = $this->config()
            ->get('events', []);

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