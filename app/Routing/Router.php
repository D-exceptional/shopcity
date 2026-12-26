<?php

declare(strict_types=1);

namespace App\Routing;

use App\Core\Application;
use App\Core\LogManager;
use App\Exceptions\DuplicateRouteException;
use App\Exceptions\DuplicateRouteNameException;
use App\Exceptions\MethodNotAllowedException;
use App\Exceptions\RouteNameNotFoundException;
use App\Exceptions\RouteNotFoundException;
use App\Routing\Route;
use App\Http\Request;
use App\Http\FormRequest;
use App\Http\Response;
use App\Validations\Validator;
use InvalidArgumentException;

class Router
{
    /**
     * Registered route collections.
     */
    protected array $collections = [];

    /**
     * Current active collection.
     */
    protected string $activeCollection = 'web';

    /**
     * General group prefix
     */
    protected string $groupPrefix = '';

    /**
     * General group middlewares
     */
    protected array $groupMiddlewares = [];

    /**
     * General group name prefix
     */
    protected string $groupNamePrefix = '';

    /**
     * General group controller
     */
    protected ?string $groupController = null;

    /**
     * General named routes
     */
    protected array $namedRoutes = [];

    // =========================================
    // CONSTRUCTOR
    // =========================================

    public function __construct(
        protected Application $app,
        protected LogManager $logger,
    ) {}

    // =========================================
    // COLLECTION MANAGEMENT
    // =========================================

    /**
     * Initialize a route collection if it doesn't exist.
     */
    private function initializeCollection(
        string $name
    ): void {

        if (!isset($this->collections[$name])) {
            $this->collections[$name] = [
                'static' => [],
                'dynamic' => [],
            ];
        }
    }

    /**
     * Determine which route collection should handle the request.
     */
    private function resolveCollection(
        string $uri
    ): string {

        $firstSegment = explode('/', trim($uri, '/'))[0] ?? '';

        if (isset($this->collections[$firstSegment])) {
            return $firstSegment;
        }

        return 'web';
    }

    /**
     * Load routes based on appropriate collections
     */
    public function loadCollection(
        string $name,
        string $file
    ): void {

        $this->initializeCollection($name);

        $previousCollection = $this->activeCollection;

        try {
            $this->activeCollection = $name;

            $router = $this;

            require $file;
        } finally {
            $this->activeCollection = $previousCollection;
        }
    }

    // =========================================
    // GET ALL REGISTERED ROUTES
    // =========================================
    public function getRoutes(): array
    {
        return $this->collections;
    }

    // =========================================
    // NAMED ROUTES
    // =========================================
    private function registerNamedRoute(
        Route $route
    ): void {

        $name = $route->name();

        if ($name === null) {
            return;
        }

        foreach ($this->namedRoutes as $existingName => $existingRoute) {
            if ($existingRoute === $route && $existingName !== $name) {
                unset($this->namedRoutes[$existingName]);
            }
        }

        if (
            isset($this->namedRoutes[$name])
            && $this->namedRoutes[$name] !== $route
        ) {
            throw new DuplicateRouteNameException(
                "Duplicate route name: {$name}"
            );
        }

        $this->namedRoutes[$name] = $route;
    }

    public function getRouteByName(
        string $name
    ): Route {

        if (isset($this->namedRoutes[$name])) {
            return $this->namedRoutes[$name];
        }

        throw new RouteNameNotFoundException(
            "Route [{$name}] not found."
        );
    }

    // =========================================
    // ROUTE CACHE / HYDRATION
    // =========================================

    public function hydrateRoutes(
        array $routes
    ): void {

        $this->collections = [];
        $this->namedRoutes = [];

        foreach ($routes as $collection => $routeSet) {

            $this->collections[$collection] = [
                'static' => [],
                'dynamic' => [],
            ];

            // -----------------------------------------
            // Static Routes
            // -----------------------------------------

            foreach (
                $routeSet['static'] ?? [] as $method => $paths
            ) {
                foreach ($paths as $path => $routeData) {
                    $route = Route::toObject($routeData);

                    $this->collections[$collection]['static']
                        [$method][$path] = $route;

                    $this->registerNamedRoute($route);
                }
            }

            // -----------------------------------------
            // Dynamic Routes
            // -----------------------------------------

            foreach (
                $routeSet['dynamic'] ?? [] as $method => $groups
            ) {
                foreach ($groups as $group => $list) {

                    foreach ($list as $routeData) {

                        $route = Route::toObject($routeData);

                        $this->collections[$collection]['dynamic']
                            [$method][$group][] = $route;

                        $this->registerNamedRoute($route);
                    }
                }
            }
        }
    }

    public function cacheRoutes(): array
    {
        $cached = [];

        foreach (
            $this->collections as $collection => $routeSet
        ) {
            $cached[$collection] = [
                'static' => [],
                'dynamic' => [],
            ];

            // -----------------------------------------
            // Static Routes
            // -----------------------------------------

            foreach (
                $routeSet['static'] ?? [] as $method => $routes
            ) {
                foreach ($routes as $path => $route) {
                    $cached[$collection]['static']
                        [$method][$path] = $route->toArray();
                }
            }

            // -----------------------------------------
            // Dynamic Routes
            // -----------------------------------------

            foreach (
                $routeSet['dynamic'] ?? [] as $method => $groups
            ) {
                foreach ($groups as $group => $routes) {
                    foreach ($routes as $route) {
                        $cached[$collection]['dynamic']
                            [$method][$group][] = $route->toArray();
                    }
                }
            }
        }

        return $cached;
    }

    // =========================================
    // ROUTE GROUPING
    // =========================================

    private function extractGroup(
        string $path
    ): string {

        $segments = explode(
            '/',
            trim($path, '/')
        );

        if (($segments[0] ?? '') === 'api') {
            return isset($segments[1])
                ? "api/{$segments[1]}"
                : 'api/*';
        }

        return $segments[0] ?? '*';
    }

    public function prefix(
        string $prefix
    ): RouteRegistrar {

        return (new RouteRegistrar($this))
            ->prefix($prefix);
    }

    public function middleware(
        string|array $middlewares
    ): RouteRegistrar {

        return (new RouteRegistrar($this))
            ->middleware($middlewares);
    }

    public function name(
        string $namePrefix
    ): RouteRegistrar {

        return (new RouteRegistrar($this))
            ->name($namePrefix);
    }

    public function controller(
        string $controller
    ): RouteRegistrar {

        return (new RouteRegistrar($this))
            ->controller($controller);
    }

    public function group(
        string $prefix,
        callable $callback,
        array $middlewares = [],
        string $namePrefix = '',
        ?string $controller = null
    ): void {

        $previousPrefix = $this->groupPrefix;

        $previousMiddlewares =
            $this->groupMiddlewares;

        $previousNamePrefix =
            $this->groupNamePrefix;

        $previousController =
            $this->groupController;

        $this->groupPrefix = rtrim(
            $previousPrefix
            . '/'
            . trim($prefix, '/'),
            '/'
        );

        $this->groupMiddlewares = array_merge(
            $previousMiddlewares,
            Route::normalizeMiddlewares($middlewares)
        );

        $this->groupNamePrefix =
            $previousNamePrefix . $namePrefix;

        if ($controller !== null) {
            $this->groupController = $controller;
        }

        try {
            $callback($this);
        } finally {
            $this->groupPrefix = $previousPrefix;

            $this->groupMiddlewares =
                $previousMiddlewares;

            $this->groupNamePrefix =
                $previousNamePrefix;

            $this->groupController =
                $previousController;
        }
    }

    // =========================================
    // ROUTE REGISTRATION
    // =========================================

    public function add(
        string $method,
        string $path,
        string $controller,
        string $action,
        array $middlewares = [],
        ?string $name = null
    ): Route {

        $fullPath = rtrim(
            $this->groupPrefix
            . '/'
            . ltrim($path, '/'),
            '/'
        );

        $fullPath = $fullPath ?: '/';

        $middlewares = Route::normalizeMiddlewares(
            array_merge(
                $this->groupMiddlewares,
                $middlewares
            )
        );

        $method = strtoupper($method);

        $this->initializeCollection(
            $this->activeCollection
        );

        if (
            $name !== null
            && $this->groupNamePrefix !== ''
            && !str_starts_with(
                $name,
                $this->groupNamePrefix
            )
        ) {
            $name = $this->groupNamePrefix . $name;
        }

        $route = new Route(
            method: $method,
            path: $fullPath,
            controller: $controller,
            action: $action,
            middlewares: $middlewares,
            name: $name,
            namePrefix: $this->groupNamePrefix
        );

        $route->setNameRegistrar(
            fn (Route $route) =>
                $this->registerNamedRoute($route)
        );

        $this->registerNamedRoute($route);

        // -----------------------------------------
        // Dynamic Route
        // -----------------------------------------

        if (str_contains($fullPath, '{')) {

            $route->compilePattern();

            $group = $this->extractGroup(
                $fullPath
            );

            $dynamicRoutes =
                &$this->collections[
                    $this->activeCollection
                ]['dynamic'][$method][$group];

            foreach ($dynamicRoutes ?? [] as $existingRoute) {
                if ($existingRoute->path() === $fullPath) {
                    throw new DuplicateRouteException(
                        "Duplicate route: "
                        . "{$method} {$fullPath}"
                    );
                }
            }

            $dynamicRoutes[] = $route;

            return $route;
        }

        // -----------------------------------------
        // Static Route
        // -----------------------------------------

        if (
            isset(
                $this->collections[
                    $this->activeCollection
                ]['static'][$method][$fullPath]
            )
        ) {
            throw new DuplicateRouteException(
                "Duplicate route: "
                . "{$method} {$fullPath}"
            );
        }

        $this->collections[
            $this->activeCollection
        ]['static'][$method][$fullPath] = $route;

        return $route;
    }

    // =========================================
    // HTTP VERB HELPERS
    // =========================================

    /**
     * Resolve handler to [controller, action].
     *
     * [AdminController::class, 'dashboard']  -> as-is
     * 'dashboard'                            -> [groupController, 'dashboard']
     */
    private function resolveHandler(
        array|string $handler
    ): array {

        if (is_string($handler)) {
            if ($this->groupController === null) {
                throw new InvalidArgumentException(
                    "Route action [{$handler}] requires a group controller. "
                    . "Use ->controller(YourController::class) or pass "
                    . "[Controller::class, '{$handler}']."
                );
            }

            return [$this->groupController, $handler];
        }

        if (!isset($handler[0], $handler[1])) {
            throw new InvalidArgumentException(
                'Route handler must be [Controller::class, \'method\'] '
                . 'or a method name string inside a controller group.'
            );
        }

        return [$handler[0], $handler[1]];
    }

    public function get(
        string $path,
        array|string $handler,
        array $middlewares = [],
        ?string $name = null
    ): Route {

        [$controller, $action] =
            $this->resolveHandler($handler);

        return $this->add(
            'GET',
            $path,
            $controller,
            $action,
            $middlewares,
            $name
        );
    }

    public function post(
        string $path,
        array|string $handler,
        array $middlewares = [],
        ?string $name = null
    ): Route {

        [$controller, $action] =
            $this->resolveHandler($handler);

        return $this->add(
            'POST',
            $path,
            $controller,
            $action,
            $middlewares,
            $name
        );
    }

    public function put(
        string $path,
        array|string $handler,
        array $middlewares = [],
        ?string $name = null
    ): Route {

        [$controller, $action] =
            $this->resolveHandler($handler);

        return $this->add(
            'PUT',
            $path,
            $controller,
            $action,
            $middlewares,
            $name
        );
    }

    public function patch(
        string $path,
        array|string $handler,
        array $middlewares = [],
        ?string $name = null
    ): Route {

        [$controller, $action] =
            $this->resolveHandler($handler);

        return $this->add(
            'PATCH',
            $path,
            $controller,
            $action,
            $middlewares,
            $name
        );
    }

    public function delete(
        string $path,
        array|string $handler,
        array $middlewares = [],
        ?string $name = null
    ): Route {

        [$controller, $action] =
            $this->resolveHandler($handler);

        return $this->add(
            'DELETE',
            $path,
            $controller,
            $action,
            $middlewares,
            $name
        );
    }

    // =========================================
    // ROUTE EXECUTION
    // =========================================

    private function runRoute(
        Route $route,
        array $params,
        Request $request
    ): Response {

        $controller = $this->app
            ->get( $route->controller() );

        $action = $route->action();

        $request->setRouteParams($params);

        // ------------ Controller Closure (Innermost) ------------ //
        $next = function (
            Request $request
        ) use (
            $controller, 
            $action, 
            $params
        ): Response {

            $request = $this->resolveFormRequest($controller, $action, $request);

            return $this->app
                ->container()
                ->call(
                    [$controller, $action],
                    ['request' => $request, ...$params]
                );
        };

        // ------------ Middleware Closures (Outermost) ------------ //
        foreach (
            array_reverse($route->middlewares())
            as $middlewareDef
        ) {
            $next = function (
                Request $request
            ) use (
                $middlewareDef,
                $next
            ): Response {

                [$class, $method, $config] = array_pad($middlewareDef, 3, []);

                $middleware = $this->app
                    ->get($class);

                return $this->app
                    ->container()
                    ->call(
                        [$middleware, $method],
                        [
                            'request' => $request,
                            'next' => $next,
                            'config' => $config,
                        ]
                    );
            };
        }

        return $next($request);
    }

    // =========================================
    // FORM REQUEST
    // =========================================

    private function resolveFormRequest(
        object $controller,
        string $action,
        Request $request
    ): Request {
        $reflection = new \ReflectionMethod($controller, $action);

        foreach ($reflection->getParameters() as $parameter) {
            $type = $parameter->getType();

            if ($type instanceof \ReflectionNamedType
                && !$type->isBuiltin()
                && is_subclass_of($type->getName(), FormRequest::class)) {

                $class = $type->getName();
                $form = $class::createFrom($request);
                $form->validateResolved(
                    $this->app
                        ->get(Validator::class)
                );

                return $form;
            }
        }

        return $request;
    }

    // =========================================
    // ROUTE DISPATCHING
    // =========================================

    public function dispatch(
        Request $request
    ): Response {

        $uri = $request->uri();

        $method = $request->method();

        $this->logger
            ->channel('router')
            ->info('Dispatching request', [
                'uri' => $uri,
                'method' => $method,
            ]);

        $collection = $this->resolveCollection(
            $uri
        );

        $routes = $this->collections[
            $collection
        ];

        // -----------------------------------------
        // Static Route
        // -----------------------------------------

        if (
            isset(
                $routes['static'][$method][$uri]
            )
        ) {
            return $this->runRoute(
                $routes['static'][$method][$uri],
                [],
                $request
            );
        }

        // -----------------------------------------
        // Dynamic Routes
        // -----------------------------------------

        $group = $this->extractGroup($uri);

        $candidates =
            $routes['dynamic'][$method][$group]
            ?? [];

        // Leading dynamic route fallback
        if ($group !== '*') {
            $candidates = array_merge(
                $candidates,
                $routes['dynamic'][$method]['*']
                ?? []
            );
        }

        // API leading dynamic route fallback
        if (
            str_starts_with($group, 'api/')
            && $group !== 'api/*'
        ) {
            $candidates = array_merge(
                $candidates,
                $routes['dynamic'][$method]['api/*']
                ?? []
            );
        }

        foreach ($candidates as $route) {
            $pattern = $route->pattern();

            if (
                $pattern !== null
                && preg_match(
                    $pattern,
                    $uri,
                    $matches
                ) === 1
            ) {

                $params = [];

                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[$key] = urldecode($value);
                    }
                }

                return $this->runRoute(
                    $route,
                    $params,
                    $request
                );
            }
        }

        // -----------------------------------------
        // Method Not Allowed
        // -----------------------------------------

        $allowed = $this->findAllowedMethods(
            $uri,
            $routes
        );

        if (!empty($allowed)) {
            throw new MethodNotAllowedException(
                "Method {$method} not allowed "
                . "for {$uri}. Allowed: "
                . implode(', ', $allowed),
                405
            );
        }

        // -----------------------------------------
        // Route Not Found
        // -----------------------------------------

        if (
            (env('APP_DEBUG') ?? 'false')
            === 'true'
        ) {

            $this->logger
                ->channel('router')
                ->error('Route not found', [
                    'route' => $uri,
                ]);
        }

        throw new RouteNotFoundException(
            "Route not found: {$uri}",
            404
        );
    }

    // =========================================
    // ALLOWED METHODS
    // =========================================

    private function findAllowedMethods(
        string $uri,
        array $routes
    ): array {

        $methods = [];

        // -----------------------------------------
        // Static Routes
        // -----------------------------------------

        foreach (
            $routes['static'] ?? []
            as $method => $map
        ) {
            if (isset($map[$uri])) {
                $methods[] = $method;
            }
        }

        // -----------------------------------------
        // Dynamic Routes
        // -----------------------------------------

        $group = $this->extractGroup($uri);

        foreach (
            $routes['dynamic'] ?? []
            as $method => $groups
        ) {
            $candidateGroups = [$group];

            if ($group !== '*') {
                $candidateGroups[] = '*';
            }

            if (
                str_starts_with($group, 'api/')
                && $group !== 'api/*'
            ) {
                $candidateGroups[] = 'api/*';
            }

            foreach (
                array_unique($candidateGroups)
                as $candidateGroup
            ) {
                foreach (
                    $groups[$candidateGroup] ?? []
                    as $route
                ) {
                    $pattern = $route->pattern();

                    if (
                        $pattern !== null
                        && preg_match(
                            $pattern,
                            $uri
                        ) === 1
                    ) {
                        $methods[] = $method;
                    }
                }
            }
        }

        return array_values(
            array_unique($methods)
        );
    }
}