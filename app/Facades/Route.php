<?php

declare(strict_types=1);

namespace App\Facades;

use App\Routing\RouteRegistrar;
use App\Routing\Router;

/**
 * @method static \App\Routing\Route get(string $path, array|string $handler, array $middlewares = [], ?string $name = null)
 * @method static \App\Routing\Route post(string $path, array|string $handler, array $middlewares = [], ?string $name = null)
 * @method static \App\Routing\Route put(string $path, array|string $handler, array $middlewares = [], ?string $name = null)
 * @method static \App\Routing\Route patch(string $path, array|string $handler, array $middlewares = [], ?string $name = null)
 * @method static \App\Routing\Route delete(string $path, array|string $handler, array $middlewares = [], ?string $name = null)
 * @method static RouteRegistrar prefix(string $prefix)
 * @method static RouteRegistrar middleware(string|array $middlewares)
 * @method static RouteRegistrar name(string $namePrefix)
 * @method static RouteRegistrar controller(string $controller)
 * @method static void group(string $prefix, callable $callback, array $middlewares = [], string $namePrefix = '', ?string $controller = null)
 * @method static array getRoutes()
 * @method static \App\Routing\Route getRouteByName(string $name)
 *
 * @see \App\Routing\Router
 */
class Route extends Facade
{
    protected static function accessor(): string
    {
        return Router::class;
    }
}
