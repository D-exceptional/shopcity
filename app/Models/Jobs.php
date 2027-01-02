<?php

declare(strict_types=1);

namespace App\Models;

class Jobs extends Model
{
    protected string $table = 'jobs_log';

    private const STATUSES = [
        'pending',
        'processing',
        'retrying',
        'completed',
        'failed',
    ];

    // =========================================
    // CREATE JOB LOG
    // =========================================
    public function createJobLog(
        string $queue,
        string $jobClass,
        string $payload,
        int $maxAttempts,
        int $delay
    ): int {

        $now = time();

        return $this->table()
            ->insertGetId([
                'queue'        => $queue,
                'job_class'    => $jobClass,
                'payload'      => $payload,
                'status'       => 'pending',
                'attempts'     => 0,
                'max_attempts' => $maxAttempts,
                'available_at' => $now + $delay,
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
    }

    // =========================================
    // UPDATE PROCESSING JOB LOG
    // =========================================
    public function updateProcessingJobLog(
        int $jobId
    ): bool {

        return $this->table()
            ->where('id', '=', $jobId)
            ->update([
                'status'     => 'processing',
                'updated_at' => time(),
            ]);
    }

    // =========================================
    // UPDATE SUCCESS JOB LOG
    // =========================================
    public function updateSuccessJobLog(
        int $jobId,
        int $durationMs
    ): bool {

        $now = time();

        return $this->table()
            ->where('id', '=', $jobId)
            ->update([
                'status'            => 'completed',
                'execution_time_ms' => $durationMs,
                'error_message'     => null,
                'processed_at'      => $now,
                'updated_at'        => $now,
            ]);
    }

    // =========================================
    // UPDATE FAILED JOB LOG
    // =========================================
    public function updateFailedJobLog(
        int $jobId,
        string $errorMessage,
        int $attempts
    ): bool {

        $now = time();

        return $this->table()
            ->where('id', '=', $jobId)
            ->update([
                'status'        => 'failed',
                'error_message' => $errorMessage,
                'attempts'      => $attempts,
                'failed_at'     => $now,
                'updated_at'    => $now,
            ]);
    }

    // =========================================
    // UPDATE RETRY JOB LOG
    // =========================================
    public function updateRetryJobLog(
        int $jobId,
        string $errorMessage,
        int $attempts,
        int $delay
    ): bool {

        $now = time();

        return $this->table()
            ->where('id', '=', $jobId)
            ->update([
                'status'        => 'retrying',
                'error_message' => $errorMessage,
                'attempts'      => $attempts,
                'available_at'  => $now + $delay,
                'updated_at'    => $now,
            ]);
    }

    // =========================================
    // DELETE JOB LOG
    // =========================================
    public function deleteJobLog(
        int $jobId
    ): bool {

        return $this->table()
            ->where('id', '=', $jobId)
            ->delete();
    }

    // =========================================
    // FIND ONE JOB LOG
    // =========================================
    public function findOne(
        int $jobId
    ): ?array {

        return $this->table()
            ->where('id', '=', $jobId)
            ->first();
    }

    // =========================================
    // FIND JOBS BY STATUS
    // =========================================
    public function findByStatus(
        ?string $status = null,
        int $page = 1,
        int $perPage = 20
    ): array {

        return $this->table()
            ->when(
                $status !== null
                && in_array($status, self::STATUSES, true),

                fn($query) =>
                    $query->where('status', '=', $status)
            )
            ->orderBy('id', 'DESC')
            ->paginate($page, $perPage)
            ->get();
    }

    // =========================================
    // COUNT JOBS BY STATUS
    // =========================================
    public function countJobs(
        ?string $status = null
    ): int {

        return $this->table()
            ->when(
                $status !== null
                && in_array($status, self::STATUSES, true),

                fn($query) =>
                    $query->where('status', '=', $status)
            )
            ->count();
    }

    // =========================================
    // GET JOB DASHBOARD STATS
    // =========================================
    public function getJobStats(): array
    {
        $stats = array_fill_keys(self::STATUSES, 0);

        $rows = $this->table()
            ->select(['status', 'COUNT(*) AS total'])
            ->groupBy('status')
            ->get();

        foreach ($rows as $row) {
            $stats[$row['status']] = (int) $row['total'];
        }

        return $stats;
    }
}