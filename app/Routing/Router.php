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
    // PATH NORMALIZATION
    // =========================================

    private function normalizePath(
        string $path
    ): string {

        $path = '/' . trim($path, '/');
        $path = preg_replace('#/+#', '/', $path);

        return $path === '' ? '/' : $path;
    }

    // =========================================
    // COLLECTIONS
    // =========================================

    private function initializeCollection(
        string $name
    ): void {

        $this->collections[$name] ??= ['static' => [], 'dynamic' => []];
    }

    private function resolveCollection(
        string $uri
    ): string {

        $firstSegment = explode('/', trim($uri, '/'))[0] ?? '';

        return isset($this->collections[$firstSegment])
            ? $firstSegment
            : 'web';
    }

    public function loadCollection(
        string $name, 
        string $file
    ): void {

        if (!is_file($file)) {
            throw new InvalidArgumentException(
                "Route file not found: {$file}"
            );
        }

        $this->initializeCollection($name);
        $previous = $this->activeCollection;

        try {
            $this->activeCollection = $name;
            // $router = $this;
            require $file;
        } finally {
            $this->activeCollection = $previous;
        }
    }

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

        // Check duplicate BEFORE touching existing names,
        // so failed rename leave old name intact.
        if (
            isset($this->namedRoutes[$name])
            && $this->namedRoutes[$name] !== $route
        ) {
            throw new DuplicateRouteNameException(
                "Duplicate route name: {$name}"
            );
        }

        foreach ($this->namedRoutes as $existingName => $existingRoute) {
            if ($existingRoute === $route && $existingName !== $name) {
                unset($this->namedRoutes[$existingName]);
            }
        }

        $this->namedRoutes[$name] = $route;
    }

    public function getRouteByName(
        string $name
    ): Route {

        return $this->namedRoutes[$name]
            ?? throw new RouteNameNotFoundException(
                "Route [{$name}] not found."
            );
    }

    // =========================================
    // GROUPING (BUCKETS)
    // =========================================

    /**
     * Bucket = up to 3 leading static segments.
     * Stops at first placeholder segment.
     *
     * /api/product/{id}        -> api/product
     * /api/v1/product/{id}     -> api/v1/product
     * /users/{id}              -> users
     * /{locale}/dashboard      -> *
     * /api/{version}/users     -> api
     */
    private function extractGroup(
        string $path
    ): string {

        $segments = explode('/', trim($path, '/'));
        $static = [];

        foreach ($segments as $segment) {
            if ($segment === '' || str_contains($segment, '{')) {
                break;
            }

            $static[] = $segment;

            if (count($static) === 3) {
                break;
            }
        }

        return $static === [] ? '*' : implode('/', $static);
    }

    /**
     * Every bucket a matching route could live in,
     * longest (most specific) first.
     *
     * /api/product/5 -> [api/product/5, api/product, api, *]
     */
    private function candidateGroups(
        string $uri
    ): array {

        $segments = array_values(array_filter(
            explode('/', trim($uri, '/')),
            fn (string $segment) => $segment !== ''
        ));

        $groups = [];
        $prefix = '';

        foreach (array_slice($segments, 0, 3) as $segment) {
            $prefix = $prefix === '' ? $segment : "{$prefix}/{$segment}";
            $groups[] = $prefix;
        }

        return [...array_reverse($groups), '*'];
    }

    // =========================================
    // CACHE / HYDRATION
    // =========================================

    public function hydrateRoutes(
        array $routes
    ): void {

        $this->collections = [];
        $this->namedRoutes = [];

        foreach ($routes as $collection => $routeSet) {
            $this->initializeCollection($collection);

            // -----------------------------------------
            // Static Routes
            // -----------------------------------------

            foreach ($routeSet['static'] ?? [] as $method => $paths) {
                foreach ($paths as $path => $routeData) {
                    $route = Route::toObject($routeData);

                    $route->setNameRegistrar(
                        fn (Route $route) =>
                            $this->registerNamedRoute($route)
                    );

                    $this->collections[$collection]['static']
                        [$method][$this->normalizePath($path)] = $route;

                    $this->registerNamedRoute($route);
                }
            }

            // -----------------------------------------
            // Dynamic Routes
            // -----------------------------------------

            foreach ($routeSet['dynamic'] ?? [] as $method => $groups) {
                foreach ($groups as $list) {
                    foreach ($list as $routeData) {
                        $route = Route::toObject($routeData);

                        $route->setNameRegistrar(
                            fn (Route $route) =>
                                $this->registerNamedRoute($route)
                        );

                        // Recompute bucket from path.
                        // Never trust cached group key.
                        $group = $this->extractGroup($route->path());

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

        foreach ($this->collections as $collection => $routeSet) {
            $cached[$collection] = ['static' => [], 'dynamic' => []];

            foreach ($routeSet['static'] ?? [] as $method => $routes) {
                foreach ($routes as $path => $route) {
                    $cached[$collection]['static']
                        [$method][$path] = $route->toArray();
                }
            }

            foreach ($routeSet['dynamic'] ?? [] as $method => $groups) {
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
    // GROUPING API
    // =========================================

    public function prefix(
        string $prefix
    ): RouteRegistrar {

        return (new RouteRegistrar($this))->prefix($prefix);
    }

    public function middleware(
        string|array $middlewares
    ): RouteRegistrar {

        return (new RouteRegistrar($this))->middleware($middlewares);
    }

    public function name(
        string $namePrefix
    ): RouteRegistrar {

        return (new RouteRegistrar($this))->name($namePrefix);
    }

    public function controller(
        string $controller
    ): RouteRegistrar {

        return (new RouteRegistrar($this))->controller($controller);
    }

    public function group(
        string $prefix,
        callable $callback,
        array $middlewares = [],
        string $namePrefix = '',
        ?string $controller = null
    ): void {

        $previous = [
            $this->groupPrefix,
            $this->groupMiddlewares,
            $this->groupNamePrefix,
            $this->groupController,
        ];

        $this->groupPrefix = $this->normalizePath(
            $this->groupPrefix . '/' . trim($prefix, '/')
        );

        if ($this->groupPrefix === '/') {
            $this->groupPrefix = '';
        }

        $this->groupMiddlewares = array_merge(
            $this->groupMiddlewares,
            Route::normalizeMiddlewares($middlewares)
        );

        $this->groupNamePrefix .= $namePrefix;

        if ($controller !== null) {
            $this->groupController = $controller;
        }

        try {
            $callback($this);
        } finally {
            [
                $this->groupPrefix,
                $this->groupMiddlewares,
                $this->groupNamePrefix,
                $this->groupController,
            ] = $previous;
        }
    }

    // =========================================
    // REGISTRATION
    // =========================================

    public function add(
        string $method,
        string $path,
        string $controller,
        string $action,
        array $middlewares = [],
        ?string $name = null
    ): Route {

        $method = strtoupper($method);

        $fullPath = $this->normalizePath(
            $this->groupPrefix . '/' . ltrim($path, '/')
        );

        if (preg_match_all('/\{(\w+)/', $fullPath, $matches)) {
            foreach ($matches[1] as $param) {
                if (in_array($param, ['request', 'next', 'config'], true)) {
                    throw new InvalidArgumentException(
                        "Route param [{{$param}}] is reserved: {$fullPath}"
                    );
                }
            }
        }

        $middlewares = Route::normalizeMiddlewares(
            array_merge($this->groupMiddlewares, $middlewares)
        );

        $this->initializeCollection($this->activeCollection);

        if (
            $name !== null
            && $this->groupNamePrefix !== ''
            && !str_starts_with($name, $this->groupNamePrefix)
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
            fn (Route $route) => $this->registerNamedRoute($route)
        );

        $this->registerNamedRoute($route);

        if (str_contains($fullPath, '{')) {
            $route->compilePattern();
            $group = $this->extractGroup($fullPath);

            $bucket = &$this->collections[$this->activeCollection]
                ['dynamic'][$method][$group];

            foreach ($bucket ?? [] as $existing) {
                if ($existing->path() === $fullPath) {
                    throw new DuplicateRouteException(
                        "Duplicate route: {$method} {$fullPath}"
                    );
                }
            }

            $bucket[] = $route;

            return $route;
        }

        if (isset(
            $this->collections[$this->activeCollection]
                ['static'][$method][$fullPath]
        )) {
            throw new DuplicateRouteException(
                "Duplicate route: {$method} {$fullPath}"
            );
        }

        $this->collections[$this->activeCollection]
            ['static'][$method][$fullPath] = $route;

        return $route;
    }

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

        [$c, $a] = $this->resolveHandler($handler);
        return $this->add('GET', $path, $c, $a, $middlewares, $name);
    }

    public function post(
        string $path, 
        array|string $handler, 
        array $middlewares = [], 
        ?string $name = null
    ): Route {

        [$c, $a] = $this->resolveHandler($handler);
        return $this->add('POST', $path, $c, $a, $middlewares, $name);
    }

    public function put(
        string $path, 
        array|string $handler, 
        array $middlewares = [], 
        ?string $name = null
    ): Route {

        [$c, $a] = $this->resolveHandler($handler);
        return $this->add('PUT', $path, $c, $a, $middlewares, $name);
    }

    public function patch(
        string $path, 
        array|string $handler, 
        array $middlewares = [], 
        ?string $name = null
    ): Route {

        [$c, $a] = $this->resolveHandler($handler);
        return $this->add('PATCH', $path, $c, $a, $middlewares, $name);
    }

    public function delete(
        string $path, 
        array|string $handler, 
        array $middlewares = [], 
        ?string $name = null
    ): Route {

        [$c, $a] = $this->resolveHandler($handler);
        return $this->add('DELETE', $path, $c, $a, $middlewares, $name);
    }

    // =========================================
    // EXECUTION
    // =========================================

    private function runRoute(
        Route $route, 
        array $params, 
        Request $request
    ): Response {

        $controller = $this->app->get( $route->controller() );
        $action = $route->action();

        $request->setRouteParams($params);

        $next = function (Request $request) use ($controller, $action, $params): Response {
            $request = $this->resolveFormRequest($controller, $action, $request);

            return $this->app->container()->call(
                [$controller, $action],
                ['request' => $request, ...$params]
            );
        };

        foreach (array_reverse($route->middlewares()) as $middlewareDef) {
            $next = function (Request $request) use ($middlewareDef, $next): Response {
                [$class, $method, $config] = array_pad($middlewareDef, 3, []);
                $middleware = $this->app->get($class);

                return $this->app->container()->call(
                    [$middleware, $method],
                    ['request' => $request, 'next' => $next, 'config' => $config]
                );
            };
        }

        return $next($request);
    }

    private function resolveFormRequest(
        object $controller, 
        string $action, 
        Request $request
    ): Request {

        $reflection = new \ReflectionMethod($controller, $action);

        foreach ($reflection->getParameters() as $parameter) {
            $type = $parameter->getType();

            if (
                $type instanceof \ReflectionNamedType
                && !$type->isBuiltin()
                && is_subclass_of($type->getName(), FormRequest::class)
            ) {
                $class = $type->getName();
                $form = $class::createFrom($request);
                $form->validateResolved( $this->app->get(Validator::class) );

                return $form;
            }
        }

        return $request;
    }

    // =========================================
    // DISPATCH
    // =========================================

    public function dispatch(
        Request $request
    ): Response {

        $uri = $request->uri();

        $method = strtoupper($request->method());

        $this->logger->channel('router')->info('Dispatching request', [
            'uri' => $uri,
            'method' => $method,
        ]);

        $collection = $this->resolveCollection($uri);
        $routes = $this->collections[$collection]
            ?? ['static' => [], 'dynamic' => []];

        // HEAD use GET routes if no explicit HEAD route.
        $methodsToTry = $method === 'HEAD'
            ? ['HEAD', 'GET']
            : [$method];

        foreach ($methodsToTry as $tryMethod) {
            if (isset($routes['static'][$tryMethod][$uri])) {
                return $this->runRoute(
                    $routes['static'][$tryMethod][$uri],
                    [],
                    $request
                );
            }
        }

        foreach ($methodsToTry as $tryMethod) {
            foreach ($this->candidateGroups($uri) as $group) {
                foreach ($routes['dynamic'][$tryMethod][$group] ?? [] as $route) {
                    $pattern = $route->pattern();

                    if (
                        $pattern !== null
                        && preg_match($pattern, $uri, $matches) === 1
                    ) {
                        $params = [];

                        foreach ($matches as $key => $value) {
                            if (is_string($key)) {
                                $params[$key] = urldecode($value);
                            }
                        }

                        return $this->runRoute($route, $params, $request);
                    }
                }
            }
        }

        $allowed = $this->findAllowedMethods($uri, $routes);

        if ($allowed !== []) {
            throw new MethodNotAllowedException(
                "Method {$method} not allowed for {$uri}. Allowed: "
                . implode(', ', $allowed),
                405,
                $allowed
            );
        }

        if ((env('APP_DEBUG') ?? 'false') === 'true') {
            $this->logger->channel('router')
                ->error('Route not found', ['route' => $uri]);
        }

        throw new RouteNotFoundException("Route not found: {$uri}", 404);
    }

    private function findAllowedMethods(
        string $uri, 
        array $routes
    ): array {
        
        $methods = [];

        foreach ($routes['static'] ?? [] as $method => $map) {
            if (isset($map[$uri])) {
                $methods[] = $method;
            }
        }

        $groups = $this->candidateGroups($uri);

        foreach ($routes['dynamic'] ?? [] as $method => $buckets) {
            foreach ($groups as $group) {
                foreach ($buckets[$group] ?? [] as $route) {
                    $pattern = $route->pattern();

                    if (
                        $pattern !== null
                        && preg_match($pattern, $uri) === 1
                    ) {
                        $methods[] = $method;
                        break 2;
                    }
                }
            }
        }

        if (in_array('GET', $methods, true)) {
            $methods[] = 'HEAD';
        }

        return array_values(array_unique($methods));
    }
}