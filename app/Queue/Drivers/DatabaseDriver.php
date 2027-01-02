<?php

declare(strict_types=1);

namespace App\Queue\Drivers;

use App\Contracts\QueueInterface;
use App\Models\Queue;

class DatabaseDriver implements QueueInterface
{
    public function __construct(
        private Queue $jobs
    ) {}

    public function push(
        string $queue,
        string $payload
    ): void {
        $this->jobs->enqueue($queue, $payload, time());
    }

    public function pushDelayed(
        string $queue,
        string $payload,
        int $availableAt
    ): void {
        $this->jobs->enqueue($queue, $payload, $availableAt);
    }

    public function promoteDelayed(
        string $queue
    ): int {
        // Delayed jobs become visible automatically
        // via available_at check in claimNext().
        // Use this hook to recover crashed workers' jobs.
        $this->jobs->releaseStale(90);

        return 0;
    }

    public function pop(
        string $queue,
        int $timeout = 2
    ): ?string {
        $deadline = time() + $timeout;

        do {
            $job = $this->jobs->claimNext($queue);

            if ($job !== null) {
                return $job['payload'];
            }

            usleep(200_000); // 200ms
        } while (time() < $deadline);

        return null;
    }

    public function ack(
        string $queue,
        string $payload
    ): void {
        $this->jobs->deleteReserved($queue, $payload);
    }

    public function pushFailed(
        string $payload
    ): void {
        $this->jobs->enqueue('failed', $payload, time());
    }
}