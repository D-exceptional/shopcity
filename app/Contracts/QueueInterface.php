<?php

declare(strict_types=1);

namespace App\Contracts;

interface QueueInterface
{
    public function push(
        string $queue, 
        string $payload
    ): void;

    public function pushDelayed(
        string $queue, 
        string $payload, 
        int $availableAt
    ): void;

    public function promoteDelayed(
        string $queue
    ): int;

    public function pop(
        string $queue, 
        int $timeout = 2
    ): ?string;

    public function ack(
        string $queue, 
        string $payload
    ): void;

    public function pushFailed(
        string $payload
    ): void;
}