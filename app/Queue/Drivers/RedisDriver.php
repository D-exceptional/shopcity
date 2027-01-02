<?php

declare(strict_types=1);

namespace App\Queue\Drivers;

use App\Contracts\QueueInterface;
use Predis\Client;

class RedisDriver implements QueueInterface
{
    private const STALE_AFTER = 90; // seconds

    public function __construct(
        private Client $redis,
    ) {}

    public function push(
        string $queue,
        string $payload
    ): void {
        $this->redis->rpush("queue:{$queue}", [$payload]);
    }

    public function pushDelayed(
        string $queue,
        string $payload,
        int $availableAt
    ): void {
        $this->redis->zadd("queue:{$queue}:delayed", [$payload => $availableAt]);
    }

    public function promoteDelayed(
        string $queue
    ): int {
        $moved = 0;

        // Promote due delayed jobs
        $due = $this->redis->zrangebyscore(
            "queue:{$queue}:delayed",
            '-inf',
            (string) time(),
            ['limit' => [0, 100]]
        );

        foreach ($due as $payload) {
            if ($this->redis->zrem("queue:{$queue}:delayed", $payload)) {
                $this->push($queue, $payload);
                $moved++;
            }
        }

        // Release stale reserved jobs from crashed workers
        $stale = $this->redis->zrangebyscore(
            "queue:{$queue}:processing",
            '-inf',
            (string) (time() - self::STALE_AFTER),
            ['limit' => [0, 100]]
        );

        foreach ($stale as $payload) {
            if ($this->redis->zrem("queue:{$queue}:processing", $payload)) {
                $this->push($queue, $payload);
                $moved++;
            }
        }

        return $moved;
    }

    public function pop(
        string $queue,
        int $timeout = 2
    ): ?string {
        $deadline = time() + $timeout;

        // Atomic claim: move from list to processing sorted set
        $script = <<<'LUA'
            local payload = redis.call('LPOP', KEYS[1])
            if payload then
                redis.call('ZADD', KEYS[2], ARGV[1], payload)
                return payload
            end
            return false
        LUA;

        do {
            $result = $this->redis->eval(
                $script,
                2,
                "queue:{$queue}",
                "queue:{$queue}:processing",
                time()
            );

            if ($result) {
                return $result;
            }

            usleep(200_000); // 200ms
        } while (time() < $deadline);

        return null;
    }

    public function ack(
        string $queue,
        string $payload
    ): void {
        $this->redis->zrem("queue:{$queue}:processing", $payload);
    }

    public function pushFailed(
        string $payload
    ): void {
        $this->redis->rpush('queue:failed', [$payload]);
    }
}