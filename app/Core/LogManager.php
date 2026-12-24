<?php

declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;

class LogManager
{
    protected array $resolved = [];

    public function __construct(
        protected array $config
    ) {}

    /**
     * Select channel for logging.
     */
    public function channel(
        ?string $name = null
    ): Logger {

        $name ??= $this->config['default'] ?? 'application';

        if (isset($this->resolved[$name])) {
            return $this->resolved[$name];
        }

        if (!isset($this->config['channels'][$name])) {
            throw new InvalidArgumentException("Log channel [{$name}] not configured.");
        }

        $channel = $this->config['channels'][$name];

        return $this->resolved[$name] = new Logger(
            channel: $name,
            path: $channel['path'],
            minLevel: $channel['level'] ?? 'debug',
        );
    }

    /**
     * Helper methods:- Various logging support.
     */
    public function debug(
        string $message, 
        array $context = []
    ): void {

        $this->channel()->debug($message, $context);
    }

    public function info(
        string $message, 
        array $context = []
    ): void {

        $this->channel()->info($message, $context);
    }

    public function warning(
        string $message, 
        array $context = []
    ): void {

        $this->channel()->warning($message, $context);
    }

    public function error(
        string $message, 
        array $context = []
    ): void {

        $this->channel()->error($message, $context);
    }

    public function critical(
        string $message, 
        array $context = []
    ): void {
        
        $this->channel()->critical($message, $context);
    }
}