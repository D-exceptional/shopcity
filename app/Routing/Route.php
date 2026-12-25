<?php

declare(strict_types=1);

namespace App\Routing;

use App\Exceptions\InvalidRoutePatternException;
use Closure;
use InvalidArgumentException;

class Route
{
    protected ?Closure $nameRegistrar = null;

    public function __construct(
        protected string $method,
        protected string $path,
        protected string $controller,
        protected string $action,
        protected array $middlewares = [],
        protected ?string $name = null,
        protected ?string $pattern = null,
        protected array $constraints = [],
        protected string $namePrefix = '',
    ) {}

    // =========================================
    // GETTERS
    // =========================================

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function controller(): string
    {
        return $this->controller;
    }

    public function action(): string
    {
        return $this->action;
    }

    public function middlewares(): array
    {
        return $this->middlewares;
    }

    public function pattern(): ?string
    {
        return $this->pattern;
    }

    public function constraints(): array
    {
        return $this->constraints;
    }

    public function hasName(): bool
    {
        return $this->name !== null && $this->name !== '';
    }

    public function parameters(): array
    {
        preg_match_all('/\{([\w]+)\}/', $this->path, $matches);

        return $matches[1] ?? [];
    }

    // =========================================
    // FLUENT: NAME
    // $route->name()          -> getter, returns ?string
    // $route->name('x.y')     -> setter, returns $this
    // =========================================

    public function name(
        ?string $name = null
    ): static|string|null {

        if ($name === null) {
            return $this->name;
        }

        if ($this->namePrefix !== '' && !str_starts_with($name, $this->namePrefix)) {
            $name = $this->namePrefix . $name;
        }

        $this->name = $name;
        $this->notifyNameRegistrar();

        return $this;
    }

    public function setName(
        string $name
    ): void {

        $this->name = $name;
        $this->notifyNameRegistrar();
    }

    public function setNameRegistrar(
        ?Closure $registrar
    ): void {

        $this->nameRegistrar = $registrar;
    }

    private function notifyNameRegistrar(): void
    {
        if ($this->nameRegistrar !== null) {
            ($this->nameRegistrar)($this);
        }
    }

    // =========================================
    // FLUENT: MIDDLEWARE
    // =========================================

    public function middleware(
        string|array $middlewares
    ): static {

        if (is_string($middlewares)) {
            $middlewares = [$middlewares];
        }

        $this->middlewares = array_merge(
            $this->middlewares,
            self::normalizeMiddlewares($middlewares)
        );

        return $this;
    }

    /**
     * Convert every accepted format to [$class, 'handle', $config]:
     *
     * AuthMiddleware::class
     * [AuthMiddleware::class, ['role' => 'admin']]
     * [AuthMiddleware::class, 'handle', ['role' => 'admin']]  (old format)
     */
    public static function normalizeMiddlewares(
        array $middlewares
    ): array {

        $normalized = [];

        foreach ($middlewares as $middleware) {
            if (is_string($middleware)) {
                $normalized[] = [$middleware, 'handle', []];
                continue;
            }

            if (is_array($middleware) && isset($middleware[0]) && is_string($middleware[0])) {
                if (isset($middleware[1]) && is_array($middleware[1])) {
                    $normalized[] = [$middleware[0], 'handle', $middleware[1]];
                } else {
                    $normalized[] = [
                        $middleware[0],
                        $middleware[1] ?? 'handle',
                        $middleware[2] ?? [],
                    ];
                }
                continue;
            }

            throw new InvalidArgumentException('Invalid middleware definition.');
        }

        return $normalized;
    }

    // =========================================
    // FLUENT: CONSTRAINTS
    // =========================================

    public function where(
        array|string $parameter,
        ?string $pattern = null
    ): static {

        if (is_array($parameter)) {
            if ($pattern !== null) {
                // where(['id', 'page'], '[0-9]+')
                foreach ($parameter as $name) {
                    $this->where($name, $pattern);
                }
            } else {
                // where(['id' => '[0-9]+', 'slug' => '[a-z-]+'])
                foreach ($parameter as $name => $constraint) {
                    $this->where($name, $constraint);
                }
            }

            return $this;
        }

        if ($pattern === null) {
            throw new InvalidArgumentException(
                "Pattern required for route parameter [{$parameter}]."
            );
        }

        if (!str_contains($this->path, '{' . $parameter . '}')) {
            throw new InvalidArgumentException(
                "Route parameter [{$parameter}] does not exist in path [{$this->path}]."
            );
        }

        $this->constraints[$parameter] = $pattern;

        $this->pattern = null;
        $this->compilePattern();

        return $this;
    }

    public function whereNumber(
        string|array $parameter
    ): static {

        return $this->where($parameter, '[0-9]+');
    }

    public function whereAlpha(
        string|array $parameter
    ): static {

        return $this->where($parameter, '[A-Za-z]+');
    }

    public function whereAlphaNumeric(
        string|array $parameter
    ): static {

        return $this->where($parameter, '[A-Za-z0-9]+');
    }

    public function whereUuid(
        string|array $parameter
    ): static {

        return $this->where(
            $parameter,
            '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}'
        );
    }

    public function whereIn(
        string $parameter, 
        array $values
    ): static {

        $pattern = implode('|', array_map(
            fn ($value) => preg_quote((string) $value, '#'),
            $values
        ));

        return $this->where($parameter, $pattern);
    }

    // =========================================
    // PATTERN
    // =========================================

    public function setPattern(
        string $pattern
    ): void {

        $this->pattern = $pattern;
    }

    public function compilePattern(): ?string
    {
        if (!str_contains($this->path, '{')) {
            return $this->pattern = null;
        }

        $pattern = preg_replace_callback(
            '/\{([\w]+)\}/',
            fn ($match) => '(?P<' . $match[1] . '>'
                . ($this->constraints[$match[1]] ?? '[^/]+')
                . ')',
            $this->path
        );

        $pattern = "#^{$pattern}$#";

        if (@preg_match($pattern, '') === false) {
            throw new InvalidRoutePatternException(
                "Invalid route pattern: {$this->path}"
            );
        }

        return $this->pattern = $pattern;
    }

    // =========================================
    // CACHE
    // =========================================

    public function toArray(): array
    {
        return [
            'method'      => $this->method,
            'path'        => $this->path,
            'controller'  => $this->controller,
            'action'      => $this->action,
            'middlewares' => $this->middlewares,
            'name'        => $this->name,
            'pattern'     => $this->pattern,
            'constraints' => $this->constraints,
        ];
    }

    public static function toObject(
        array $data
    ): self {

        return new self(
            method: $data['method'],
            path: $data['path'],
            controller: $data['controller'],
            action: $data['action'],
            middlewares: $data['middlewares'] ?? [],
            name: $data['name'] ?? null,
            pattern: $data['pattern'] ?? null,
            constraints: $data['constraints'] ?? [],
        );
    }
}