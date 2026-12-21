<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\Container;
use App\Events\EventDispatcher;

class EventServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container()
            ->singleton(
                EventDispatcher::class,
                fn (Container $container) => new EventDispatcher(
                    $container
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