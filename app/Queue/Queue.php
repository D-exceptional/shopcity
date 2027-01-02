<?php

declare(strict_types=1);

namespace App\Queue;

use App\Contracts\QueueInterface;
use App\Models\Jobs;

class Queue
{
    public function __construct(
        private QueueInterface $driver,
        private Jobs $jobModel,
    ) {}

    /**
     * Dispatch a job onto a queue.
     *
     * @param string $jobClass    Fully qualified job class name
     * @param array  $data        Associative payload for the job
     * @param string $queue       Queue name
     * @param int    $delay       Seconds to delay execution
     * @param int    $maxAttempts Maximum attempts before marking failed
     * @param int    $timeout     Soft timeout in seconds (logged, not enforced)
     */
    public function dispatch(
        string $jobClass,
        array $data = [],
        string $queue = 'default',
        int $delay = 0,
        int $maxAttempts = 5,
        int $timeout = 60,
    ): void {
        $availableAt = time() + $delay;

        $jobId = $this->jobModel->createJobLog(
            $queue,
            $jobClass,
            json_encode($data, JSON_THROW_ON_ERROR),
            $maxAttempts,
            $delay
        );

        $payload = json_encode([
            'job_id'       => $jobId,
            'class'        => $jobClass,
            'data'         => $data,
            'attempts'     => 0,
            'max_attempts' => $maxAttempts,
            'timeout'      => $timeout,
            'available_at' => $availableAt,
            'created_at'   => time(),
        ], JSON_THROW_ON_ERROR);

        try {
            if ($delay > 0) {
                $this->driver->pushDelayed($queue, $payload, $availableAt);
            } else {
                $this->driver->push($queue, $payload);
            }
        } catch (\Throwable $e) {
            $this->jobModel->updateFailedJobLog(
                $jobId,
                'Queue push failed: ' . $e->getMessage(),
                0
            );

            throw $e;
        }
    }

    /**
     * Convenience wrapper for delayed dispatch.
     */
    public function dispatchDelayed(
        int $delay,
        string $jobClass,
        array $data = [],
        string $queue = 'default',
    ): void {
        $this->dispatch($jobClass, $data, $queue, $delay);
    }

    /**
     * Expose the underlying driver for the worker.
     */
    public function driver(): QueueInterface
    {
        return $this->driver;
    }
}