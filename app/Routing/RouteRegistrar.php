<?php

declare(strict_types=1);

namespace App\Routing;

class RouteRegistrar
{
    protected string $prefix = '';
    protected array $middlewares = [];
    protected string $namePrefix = '';
    protected ?string $controller = null;

    public function __construct(
        protected Router $router
    ) {}

    public function prefix(
        string $prefix
    ): static {

        $this->prefix = '/' . trim($prefix, '/');
        return $this;
    }

    public function middleware(
        string|array $middlewares
    ): static {

        if (is_string($middlewares)) {
            $middlewares = [$middlewares];
        }

        $this->middlewares = array_merge($this->middlewares, $middlewares);
        return $this;
    }

    public function name(
        string $namePrefix
    ): static {

        $this->namePrefix = $namePrefix;
        return $this;
    }

    public function controller(
        string $controller
    ): static {

        $this->controller = $controller;
        return $this;
    }

    public function group(
        callable $callback
    ): void {
        
        $this->router->group(
            $this->prefix,
            $callback,
            $this->middlewares,
            $this->namePrefix,
            $this->controller
        );
    }
}