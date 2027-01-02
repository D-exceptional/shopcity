<?php

declare(strict_types=1);

namespace App\Facades;

abstract class Facade
{
    abstract protected static function accessor(): string;

    public static function __callStatic(string $method, array $args): mixed
    {
        return app()->get(static::accessor())->$method(...$args);
    }
}
