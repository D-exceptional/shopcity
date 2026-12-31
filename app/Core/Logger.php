<?php

declare(strict_types=1);

namespace App\Core;

class Logger
{
    private array $levels = [
        'debug' => 100,
        'info' => 200,
        'warning' => 300,
        'error' => 400,
        'critical' => 500,
    ];

    public function __construct(
        protected string $channel,
        protected string $path,
        protected string $minLevel = 'debug',
    ) {
        if (!isset($this->levels[$this->minLevel])) {
            throw new \InvalidArgumentException(
                "Invalid log level: {$this->minLevel}"
            );
        }

        $directory = dirname($this->path);

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
    }

    /**
     * Log Handler
     */
    protected function log(
        string $level,
        string $message,
        array $context = []
    ): void {
        if (!isset($this->levels[$level])) {
            throw new \InvalidArgumentException(
                "Invalid log level: {$level}"
            );
        }

        if ($this->levels[$level] < $this->levels[$this->minLevel]) {
            return;
        }

        $now = \DateTimeImmutable::createFromFormat(
            'U.u',
            sprintf('%.6f', microtime(true))
        );
        $timestamp = $now->format('Y-m-d H:i:s.v');

        $jsonContext = '';
        if ($context) {
            $encoded = json_encode($context, JSON_UNESCAPED_SLASHES);
            $jsonContext = ' ' . ($encoded !== false ? $encoded : '{"context":"unencodable"}');
        }

        $line = "[{$timestamp}] [{$this->channel}] "
            . strtoupper($level)
            . ": {$message}{$jsonContext}"
            . PHP_EOL;

        $logged = @file_put_contents(
            $this->path,
            $line,
            FILE_APPEND | LOCK_EX
        );

        if ($logged === false) {
            // Never throw from logger, it will mask original error.
            // Fallback to PHP built-in log.
            error_log("Logger [{$this->channel}] failed to write: {$line}");
        }
    }

    public function debug(string $message, array $context = []): void
    {
        $this->log('debug', $message, $context);
    }

    public function info(string $message, array $context = []): void
    {
        $this->log('info', $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->log('warning', $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->log('error', $message, $context);
    }

    public function critical(string $message, array $context = []): void
    {
        $this->log('critical', $message, $context);
    }
}