<?php

declare(strict_types=1);

namespace App\Core;

use App\Routing\Router;
use App\Http\Request;
use App\Http\ResponseEmitter;
use Dotenv\Dotenv;

class Application
{
    /**
     * The application instance.
     */
    protected static self $instance;

    /**
     * Configuration repository.
     */
    protected Config $config;

    /**
     * Registered service providers.
     */
    protected array $providers = [];

    /**
     * Base path attribute
     */
    protected string $basePath;

    /**
     * Boot state of the application.
     */
    protected bool $booted = false;

    /**
     * Boot for controller service providers.
     */
    protected bool $bootProviders = true;

    /**
     * Request instance.
     */
    protected ?Request $request = null;

    /**
     * Create the application.
     */
    public function __construct(
        protected string $appRoot, 
        protected Container $container,
        protected LogManager $logger,
        protected bool $bootStatus = true
    ) {
        $this->basePath = rtrim($appRoot, '/');
        $this->bootProviders = $bootStatus;

        /*
        |-----------------------------------------------
        | Application registration
        |-----------------------------------------------
        */
        $this->container->instance(self::class, $this);
        $this->container->instance('app', $this);
        self::$instance = $this;

        /*
        |---------------------------------------------------------------
        | Container Registration
        |--------------------------------------------------------------
        */
        $this->container->instance(Container::class, $this->container);

        /*
        |-------------------------------------------------------------
        | Logger registration
        |-------------------------------------------------------------
        */
        $this->container->instance(LogManager::class, $this->logger);
    }

    /*
    |--------------------------------------------------------------------------
    | Aliases & Getters
    |--------------------------------------------------------------------------
    */

    /**
     * Get the application instance.
     */
    public static function getInstance(): self
    {
        return self::$instance;
    }

    /**
     * Get the container.
     */
    public function container(): Container
    {
        return $this->container;
    }

    /**
     * Get the configuration.
     */
    public function config(): Config
    {
        return $this->config;
    }

    /**
     * Get the logger.
     */
    public function logger(): LogManager
    {
        return $this->logger;
    }

    /*
    |--------------------------------------------------------------------------
    | Container Aliases
    |--------------------------------------------------------------------------
    */

    /**
     * Get resource from the container.
     */
    public function get(
        string $resource
    ): mixed {

        return $this->container
            ->get($resource);
    }

    /**
     * Make resource from the container.
     */
    public function make(
        string|callable $resource,
        array $parameters = []
    ): mixed {

        return $this->container
            ->make($resource, $parameters);
    }

    /**
     * Bind resource from the container.
     */
    public function bind(
        string $resource,
        string|callable|null $concrete = null
    ): mixed {

        return $this->container
            ->bind($resource, $concrete);
    }

    /**
     * Make a singleton from the container.
     */
    public function singleton(
        string $resource,
        string|callable|null $concrete = null
    ): mixed {

        return $this->container
            ->singleton($resource, $concrete);
    }

    /**
     * Call a resource from the container.
     */
    public function call(
        callable|array $callback,
        array $parameters = []
    ): mixed {

        return $this->container
            ->call($callback, $parameters);
    }

    /*
    |--------------------------------------------------------------------------
    | Request Management
    |--------------------------------------------------------------------------
    */

    /**
     * Get the captured instance of the request.
     * This method is the default way to get the request instance in the application. 
     */
    public function captureRequest(): Request
    {
        $this->request = $this->get(Request::class);

        return $this->request;
    }

    /**
     * Allow tests to inject a fake request
     */
    public function setRequest(
        Request $request
    ): void {

        $this->request = $request;
        $this->container->instance(Request::class, $request);
    }

    /**
     * Get the request instance.
     */
    public function request(): Request
    {
        // Lazy-create if not already captured
        if ($this->request === null) {
            $this->captureRequest();
        }

        return $this->request;
    }

    /*
    |--------------------------------------------------------------------------
    | Environment
    |--------------------------------------------------------------------------
    */

    protected function loadEnvironment(): void
    {
        $env = $this->buildPath('/.env');

        if (!file_exists($env)) {
            // You can throw an exception here instead because the .env is required for the app to run
            return;
        }

        Dotenv::createImmutable($this->basePath)->load();
    }

    /*
    |--------------------------------------------------------------------------
    | Configuration
    |--------------------------------------------------------------------------
    */

    protected function loadConfiguration(): void
    {
        $this->config = new Config();

        $this->config
            ->load(
                $this->buildPath('/config')
            );

        $this->container->instance(Config::class, $this->config);
    }

    /*
    |--------------------------------------------------------------------------
    | Service Providers
    |--------------------------------------------------------------------------
    */

    /**
     * Register a service provider.
     */
    public function registerProvider(
        string $provider
    ): void {

        foreach ($this->providers as $existing) {
            if ($existing::class === $provider) {
                return;
            }
        }

        $instance = $this->get($provider);

        $instance->register();

        $this->providers[] = $instance;
    }

    /**
     * Register multiple service providers.
     */
    public function registerProviders(
        array $providers
    ): void {

        if (empty($providers)) {

            $this->logger
                ->channel('provider')
                ->error('No service provider available to register');

            return;
        }

        foreach ($providers as $provider) {
            $this->registerProvider($provider);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Boot & Startup
    |--------------------------------------------------------------------------
    */

    /**
     * Boot all registered service providers.
     */
    public function bootProviders(): void
    {
        // $start = microtime(true);

        /*
        $this->logger
            ->channel('provider')
            ->info('Booting providers...');
        */

        foreach ($this->providers as $provider) {
            $provider->boot();
        }

        /*
        $this->logger
            ->channel('provider')
            ->info('Providers booted', [
                'elapsed_ms' => round((microtime(true) - $start) * 1000, 2),
            ]);
        */
    }

    /**
     * Boot the application.
     */
    public function boot(): void 
    {
        if ($this->booted) {
            return;
        }

        // $start = microtime(true);

        /*
        $this->logger
            ->channel('application')
            ->info('Application booting...');
        */

        $this->loadEnvironment();

        $this->loadConfiguration();

        $providers = $this->config
            ->get('providers.providers');

        $this->registerProviders($providers);

        if ($this->bootProviders) {
            $this->bootProviders();
        }

        /*
        $this->logger
            ->channel('application')
            ->info('Application booted', [
                'elapsed_ms' => round((microtime(true) - $start) * 1000, 2),
            ]);
        */

        $this->booted = true;
    }

    /*
    |--------------------------------------------------------------------------
    | Request Handling
    |--------------------------------------------------------------------------
    */

    /**
     * Run the application (with response processing).
     * 
     * This handles everything and sends the response
     * to the client.
     */
    public function handle(): mixed
    {
        $request = $this->request();

        $router = $this->get(Router::class);

        $emitter = $this->get(ResponseEmitter::class);

        $response = $router->dispatch($request);

        $emitter->emit($response);
    }

    /**
     * Run the application (with response processing).
     * 
     * This method should ideally be used in the kernel because it runs the application
     * and sends the response to the kernel to process further or send to the client.
     * This is useful for testing purposes or when you want to handle the response manually.
     */
    public function run(): mixed
    {
        $request = $this->request();

        $router = $this->get(Router::class);

        $response = $router->dispatch($request);

        return $response;
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Helper method:- Build base paths for the application resources.
     */
    private function buildPath(
        string $path = ''
    ): string {

        $base = rtrim($this->basePath, '/\\');

        return $path
            ? $base . '/' . ltrim($path, '/\\')
            : $base;
    }

    /**
     * Helper method:- Normalize controller return values.
     */
    private function normalizeResponse(
        mixed $response
    ): Response {
        /**
         * This is the standard for the framework
         */
        if ($response instanceof Response) {
            return $response;
        }

        throw new \RuntimeException(
            'Controllers must return a Response instance.'
        );
    }
}