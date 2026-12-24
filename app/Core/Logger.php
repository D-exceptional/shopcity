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
    ) {}

    /**
     * Log Handler
     */
    protected function log(
        string $level,
        string $message,
        array $context = []
    ): void {
        if ($this->levels[$level] < $this->levels[$this->minLevel]) {
            return;
        }

        $directory = dirname($this->path);

        if (!is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        $timestamp = date('Y-m-d H:i:s');
        $jsonContext = $context
            ? ' ' . json_encode($context, JSON_UNESCAPED_SLASHES)
            : ' ';
        $line = "[{$timestamp}] [{$this->channel}] " . strtoupper($level) . ": {$message} {$jsonContext}" . PHP_EOL;

        $logged = file_put_contents(
            $this->path,
            $line,
            FILE_APPEND | LOCK_EX
        );

        if ($logged === false) {
            throw new \RuntimeException(
                "Failed to write into {$this->channel} log."
            );
        }
    }

    /**
     * Helper methods:- Various logging support.
     */
    public function debug(
        string $message,
        array $context = []
    ): void {
        
        $this->log('debug', $message, $context);
    }

    public function info(
        string $message,
        array $context = []
    ): void {
        
        $this->log('info', $message, $context);
    }

    public function warning(
        string $message,
        array $context = []
    ): void {
        
        $this->log('warning', $message, $context);
    }

    public function error(
        string $message,
        array $context = []
    ): void {
        
        $this->log('error', $message, $context);
    }

    public function critical(
        string $message,
        array $context = []
    ): void {
        
        $this->log('critical', $message, $context);
    }
}