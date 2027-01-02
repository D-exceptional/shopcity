CREATE TABLE queue_jobs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    queue VARCHAR(100) NOT NULL DEFAULT 'default',

    payload LONGTEXT NOT NULL,

    available_at INT UNSIGNED NOT NULL,

    reserved_at INT UNSIGNED NULL,

    created_at INT UNSIGNED NOT NULL,

    INDEX idx_claim (queue, reserved_at, available_at, id),
    INDEX idx_reserved (reserved_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE jobs_log (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    queue VARCHAR(100) NOT NULL DEFAULT 'default',

    job_class VARCHAR(255) NOT NULL,

    payload LONGTEXT NOT NULL,

    status ENUM(
        'pending',
        'processing',
        'retrying',
        'completed',
        'failed'
    ) NOT NULL DEFAULT 'pending',

    attempts INT UNSIGNED NOT NULL DEFAULT 0,

    max_attempts INT UNSIGNED NOT NULL DEFAULT 5,

    error_message TEXT NULL,

    execution_time_ms INT UNSIGNED NULL,

    available_at INT UNSIGNED NULL,

    processed_at INT UNSIGNED NULL,

    failed_at INT UNSIGNED NULL,

    created_at INT UNSIGNED NOT NULL,

    updated_at INT UNSIGNED NOT NULL,

    INDEX idx_queue_status_available (queue, status, available_at),
    INDEX idx_status_created (status, created_at),
    INDEX idx_job_class_status (job_class, status),
    INDEX idx_failed_at (failed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
