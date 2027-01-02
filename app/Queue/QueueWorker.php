<?php

declare(strict_types=1);

namespace App\Queue;

use App\Core\Application;
use App\Core\LogManager;
use App\Contracts\JobInterface;
use App\Contracts\QueueInterface;
use App\Exceptions\InvalidJobException;
use App\Models\Jobs;

class QueueWorker
{
    private bool $shouldStop = false;

    private int $jobsProcessed = 0;

    public function __construct(
        private Application $app,
        private QueueInterface $driver,
        private Jobs $jobModel,
        private int $maxJobs = 1000,
        private int $memoryLimitMb = 128,
    ) {}

    public function work(
        string $queue = 'default'
    ): void {
        $this->registerSignalHandlers();

        $this->output("Worker started on queue [{$queue}]");

        while (!$this->shouldStop) {
            try {
                $this->driver->promoteDelayed($queue);

                $rawPayload = $this->driver->pop($queue, 2);

                if ($rawPayload === null) {
                    continue;
                }

                $this->process($queue, $rawPayload);

                $this->jobsProcessed++;

                if ($this->shouldRestart()) {
                    $this->output('Worker restarting: limit reached');
                    break;
                }
            } catch (\Throwable $e) {
                // Driver-level failure, e.g. Redis down or DB gone away.
                // Log, wait, keep worker alive.
                $this->logError('Worker loop error: ' . $e->getMessage());
                sleep(3);
            }
        }

        $this->output('Worker stopped');
    }

    private function process(
        string $queue, 
        string $rawPayload
    ): void {
        $payload = json_decode($rawPayload, true);

        if (!is_array($payload) || !isset($payload['job_id'], $payload['class'])) {
            $this->logError('Invalid job payload: ' . $rawPayload);
            $this->driver->pushFailed($rawPayload);
            $this->driver->ack($queue, $rawPayload);
            return;
        }

        $jobId = (int) $payload['job_id'];
        $class = $payload['class'];
        $attempts = (int) ($payload['attempts'] ?? 0);
        $maxAttempts = (int) ($payload['max_attempts'] ?? 5);
        $timeout = (int) ($payload['timeout'] ?? 60);

        $start = microtime(true);

        try {
            if (!class_exists($class)) {
                throw new InvalidJobException("Job class {$class} does not exist");
            }

            $job = $this->app->get($class);

            if (!$job instanceof JobInterface) {
                throw new InvalidJobException("{$class} must implement JobInterface");
            }

            $this->jobModel->updateProcessingJobLog($jobId);

            $job->setPayload($payload['data'] ?? []);
            $job->handle();

            $duration = microtime(true) - $start;
            $durationMs = (int) round($duration * 1000);

            if ($duration > $timeout) {
                $this->logError(
                    "Job {$class} (#{$jobId}) exceeded timeout: "
                    . round($duration, 2) . "s > {$timeout}s"
                );
            }

            $this->jobModel->updateSuccessJobLog($jobId, $durationMs);
            $this->driver->ack($queue, $rawPayload);

            $this->output("Processed {$class} (#{$jobId}) in " . round($duration, 3) . 's');
        } catch (InvalidJobException $e) {
            // Permanent failure, retrying cannot fix it
            $this->jobModel->updateFailedJobLog($jobId, $e->getMessage(), $attempts + 1);
            $this->driver->pushFailed($rawPayload);
            $this->driver->ack($queue, $rawPayload);

            $this->logError("Job permanently failed {$class} (#{$jobId}): " . $e->getMessage());
        } catch (\Throwable $e) {
            $attempts++;

            if ($attempts < $maxAttempts) {
                $delay = $this->backoff($attempts);

                $payload['attempts'] = $attempts;
                $payload['available_at'] = time() + $delay;

                $retryPayload = json_encode($payload, JSON_THROW_ON_ERROR);

                $this->driver->pushDelayed($queue, $retryPayload, time() + $delay);
                $this->jobModel->updateRetryJobLog($jobId, $e->getMessage(), $attempts, $delay);
                $this->driver->ack($queue, $rawPayload);

                $this->output(
                    "Job {$class} (#{$jobId}) failed, retry {$attempts}/{$maxAttempts} in {$delay}s"
                );
            } else {
                $this->jobModel->updateFailedJobLog($jobId, $e->getMessage(), $attempts);
                $this->driver->pushFailed($rawPayload);
                $this->driver->ack($queue, $rawPayload);

                $this->logError(
                    "Job exhausted {$class} (#{$jobId}) after {$attempts} attempts: "
                    . $e->getMessage()
                );
            }
        }
    }

    private function backoff(
        int $attempts
    ): int {
        // 5, 10, 20, 40, 80... capped at 300s
        return min(5 * (2 ** ($attempts - 1)), 300);
    }

    private function shouldRestart(): bool
    {
        if ($this->jobsProcessed >= $this->maxJobs) {
            return true;
        }

        $memoryMb = memory_get_usage(true) / 1024 / 1024;

        return $memoryMb >= $this->memoryLimitMb;
    }

    private function registerSignalHandlers(): void
    {
        if (!function_exists('pcntl_async_signals')) {
            return; // Windows dev environment
        }

        pcntl_async_signals(true);

        pcntl_signal(SIGTERM, fn() => $this->shouldStop = true);
        pcntl_signal(SIGINT, fn() => $this->shouldStop = true);
    }

    private function output(
        string $message
    ): void {
        echo '[' . date('Y-m-d H:i:s') . "] {$message}\n";
    }

    private function logError(string $message): void {
        $this->output('ERROR: ' . $message);

        try {
            app(LogManager::class)->channel('queue')->error($message);
        } catch (\Throwable) {
            // Logging failure suppose not to kill worker
        }
    }
}