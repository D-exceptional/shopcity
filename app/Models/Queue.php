<?php

declare(strict_types=1);

namespace App\Models;

class Queue extends Model
{
    protected string $table = 'queue_jobs';

    // =========================================
    // ENQUEUE JOB
    // =========================================
    public function enqueue(
        string $queue,
        string $payload,
        int $availableAt
    ): int {

        return $this->table()
            ->insertGetId([
                'queue'        => $queue,
                'payload'      => $payload,
                'available_at' => $availableAt,
                'created_at'   => time(),
            ]);
    }

    // =========================================
    // CLAIM NEXT AVAILABLE JOB
    // =========================================
    /**
     * Atomically reserve the oldest available job.
     * Returns the full row, or null if queue empty.
     * SKIP LOCKED means concurrent workers never
     * block each other or claim the same job.
     */
    public function claimNext(
        string $queue
    ): ?array {
        return $this->transaction(function () use ($queue) {

            $job = $this->table()
                ->where('queue', '=', $queue)
                ->where('available_at', '<=', time())
                ->whereNull('reserved_at')
                ->orderBy('id', 'ASC')
                ->lockForUpdate()
                ->skipLocked()
                ->first();

            if (!$job) {
                return null;
            }

            $this->table()
                ->where('id', '=', $job['id'])
                ->update(['reserved_at' => time()]);

            $job['reserved_at'] = time();

            return $job;
        });
    }

    // =========================================
    // DELETE RESERVED JOB (ACK)
    // =========================================
    public function deleteReserved(
        string $queue,
        string $payload
    ): bool {

        return $this->table()
            ->where('queue', '=', $queue)
            ->where('payload', '=', $payload)
            ->whereNotNull('reserved_at')
            ->limit(1)
            ->delete();
    }

    // =========================================
    // RELEASE STALE RESERVED JOBS
    // =========================================
    /**
     * Jobs reserved longer than $seconds ago belong to
     * crashed workers. Make them available again.
     * Returns true if query ran; builder update()
     * no return affected count.
     */
    public function releaseStale(int $seconds = 90): bool
    {
        return $this->table()
            ->whereNotNull('reserved_at')
            ->where('reserved_at', '<', time() - $seconds)
            ->update(['reserved_at' => null]);
    }

    // =========================================
    // COUNT PENDING JOBS IN QUEUE
    // =========================================
    public function countPending(string $queue): int
    {
        return $this->table()
            ->where('queue', '=', $queue)
            ->whereNull('reserved_at')
            ->count();
    }
}