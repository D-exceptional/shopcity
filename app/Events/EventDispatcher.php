<?php

declare(strict_types=1);

namespace App\Events;

use App\Core\Application;
use App\Contracts\EventInterface;

class EventDispatcher
{
    /**
     * Registered event listeners.
     */
    protected array $listeners = [];

    public function __construct(
        protected Application $app
    ) {}

    /**
     * Register a listener for an event.
     */
    public function listen(
        string $event,
        string $listener
    ): void {

        $this->listeners[$event][] = $listener;
    }

    /**
     * Dispatch an event.
     */
    public function dispatch(
        EventInterface $event
    ): void {

        $app = $this->app;

        $eventClass = $event::class;

        foreach (
            $this->listeners[$eventClass] ?? []
            as $listenerClass
        ) {
            try {
                $listener = $app->get($listenerClass);

                $app->container()
                    ->call(
                        [$listener, 'handle'],
                        [
                            'event' => $event
                        ]
                    );
                
            } catch (\Throwable $se) {
                $app->logger()
                    ->channel('events')
                    ->error("Listener {$listener} failed for " . $eventClass, [
                        ['error' => $se->getMessage()]
                    ]);
            }
        }
    }
}