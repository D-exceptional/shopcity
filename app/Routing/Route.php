<?php

declare(strict_types=1);

namespace App\Routing;

use App\Exceptions\InvalidRoutePatternException;
use Closure;
use InvalidArgumentException;
use Throwable;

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
        preg_match_all('/\{(\w+)\}/', $this->path, $matches);

        return $matches[1] ?? [];
    }

    // =========================================
    // FLUENT: NAME
    // $route->name()       -> getter, returns ?string
    // $route->name('x.y')  -> setter, returns $this
    // =========================================

    public function name(
        ?string $name = null
    ): static|string|null {

        if ($name === null) {
            return $this->name;
        }

        $this->applyName($name);

        return $this;
    }

    public function setName(
        string $name
    ): void {

        $this->applyName($name);
    }

    private function applyName(
        string $name
    ): void {

        if (trim($name) === '') {
            throw new InvalidArgumentException(
                "Route name cannot be empty for path [{$this->path}]."
            );
        }

        if (
            $this->namePrefix !== ''
            && !str_starts_with($name, $this->namePrefix)
        ) {
            $name = $this->namePrefix . $name;
        }

        $previous = $this->name;
        $this->name = $name;

        try {
            $this->notifyNameRegistrar();
        } catch (Throwable $e) {
            // If registrar rejects name, restore old name so
            // object and registry sync.
            $this->name = $previous;
            throw $e;
        }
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
     * [AuthMiddleware::class, 'handle', ['role' => 'admin']]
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

            if (
                is_array($middleware)
                && isset($middleware[0])
                && is_string($middleware[0])
            ) {
                if (isset($middleware[1]) && is_array($middleware[1])) {
                    $normalized[] = [$middleware[0], 'handle', $middleware[1]];
                    continue;
                }

                $method = $middleware[1] ?? 'handle';
                $config = $middleware[2] ?? [];

                if (!is_string($method) || !is_array($config)) {
                    throw new InvalidArgumentException(
                        'Invalid middleware definition for ['
                        . $middleware[0] . '].'
                    );
                }

                $normalized[] = [$middleware[0], $method, $config];
                continue;
            }

            throw new InvalidArgumentException(
                'Invalid middleware definition.'
            );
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
                foreach ($parameter as $name) {
                    $this->where($name, $pattern);
                }
            } else {
                foreach ($parameter as $name => $constraint) {
                    $this->where($name, $constraint);
                }
            }

            return $this;
        }

        if ($pattern === null || $pattern === '') {
            throw new InvalidArgumentException(
                "Pattern required for route parameter [{$parameter}]."
            );
        }

        if (str_contains($pattern, '#')) {
            throw new InvalidArgumentException(
                "Pattern for [{$parameter}] cannot contain '#': {$pattern}"
            );
        }

        if (!str_contains($this->path, '{' . $parameter . '}')) {
            throw new InvalidArgumentException(
                "Route parameter [{$parameter}] does not exist "
                . "in path [{$this->path}]."
            );
        }

        $this->constraints[$parameter] = $pattern;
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
            '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}'
            . '-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}'
        );
    }

    public function whereIn(
        string $parameter, 
        array $values
    ): static {

        if ($values === []) {
            throw new InvalidArgumentException(
                "whereIn() for [{$parameter}] requires at least one value."
            );
        }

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

        $parameters = $this->parameters();

        if (count($parameters) !== count(array_unique($parameters))) {
            throw new InvalidRoutePatternException(
                "Duplicate route parameter in path: {$this->path}"
            );
        }

        $parts = preg_split(
            '/(\{\w+\})/',
            $this->path,
            -1,
            PREG_SPLIT_DELIM_CAPTURE
        );

        $pattern = '';

        foreach ($parts as $part) {
            if (preg_match('/^\{(\w+)\}$/', $part, $matches)) {
                $pattern .= '(?P<' . $matches[1] . '>'
                    . ($this->constraints[$matches[1]] ?? '[^/]+')
                    . ')';
            } else {
                // Static text is a literal, not a regex.
                $pattern .= preg_quote($part, '#');
            }
        }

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
            'namePrefix'  => $this->namePrefix,
        ];
    }

    public static function toObject(
        array $data
    ): self {

        $route = new self(
            method: $data['method'],
            path: $data['path'],
            controller: $data['controller'],
            action: $data['action'],
            middlewares: $data['middlewares'] ?? [],
            name: $data['name'] ?? null,
            pattern: null,
            constraints: $data['constraints'] ?? [],
            namePrefix: $data['namePrefix'] ?? '',
        );

        // Derive pattern afresh because cached data may be stale.
        $route->compilePattern();

        return $route;
    }
}