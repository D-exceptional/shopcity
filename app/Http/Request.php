<?php

declare(strict_types=1);

namespace App\Http;

class Request
{
    protected array $get = [];
    protected array $post = [];
    protected array $files = [];
    protected array $server = [];
    protected array $headers = [];
    protected array $body = [];
    protected array $routeParams = [];
    protected array $attributes = [];
    protected ?array $user = null;
    protected string $method;
    protected string $uri;

    public function __construct(
        ?array $server = null,
        ?array $get = null,
        ?array $post = null,
        ?array $files = null,
    ) {
        $server = $server ?? $_SERVER;
        $get = $get ?? $_GET;
        $post = $post ?? $_POST;
        $files = $files ?? $_FILES;

        $this->method = strtoupper($server['REQUEST_METHOD'] ?? 'GET');

        // Support _method override: <input name="_method" value="PUT">
        if ($this->method === 'POST' && isset($post['_method'])) {
            $this->method = strtoupper((string) $post['_method']);
        }

        $this->uri = $this->getUri($server);
        $this->get = $get;
        $this->post = $post;
        $this->files = $files;
        $this->server = $server; 
        $this->headers = $this->parseHeaders($server);
        $this->body = $this->parseBody($server, $post);
        $this->user = null; // Set this later based on authentication logic   
    }

    /**
     * Build Request from PHP globals.
     */
    public static function capture(): static
    {
        return new static($_SERVER, $_GET, $_POST, $_FILES);
    }

    // =========================================
    // CORE REQUEST DATA
    // =========================================
    public function method(): string
    {
        return $this->method;
    }

    public function uri(): string
    {
        return $this->uri;
    }

    // =========================================
    // INPUT ACCESS
    // =========================================
    public function input(
        string $key, 
        mixed $default = null
    ): mixed {

        return $this->body[$key]
            ?? $this->post[$key]
            ?? $this->get[$key]
            ?? $default;
    }

    public function query(
        ?string $key = null, 
        $default = null
    ) {
        if ($key === null) {
            return $this->get;
        }

        return $this->get[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->get, $this->post, $this->body);
    }

    public function only(
        array $keys
    ): array {

        $data = $this->all();
        return array_intersect_key($data, array_flip($keys));
    }

    public function except(
        array $keys
    ): array {

        $data = $this->all();
        return array_diff_key($data, array_flip($keys));
    }

    // =========================================
    // HEADERS
    // =========================================
    public function header(
        string $key, 
        mixed $default = null
    ): mixed {

        return $this->headers[strtolower($key)] ?? $default;
    }

    public function headers(): array
    {
        return $this->headers;
    }

    // =========================================
    // FILES
    // =========================================
    public function file(
        string $key
    ): mixed {

        return $this->files[$key] ?? []; // You can also use null for non-existent file instead of empty array
    }

    public function files(): array
    {
        return $this->files;
    }

    // =========================================
    // ROUTE PARAMETERS
    // =========================================
    public function setRouteParams(
        array $params
    ): void {

        $this->routeParams = $params;
    }

    /**
     * Get all route parameters.
     */
    public function params(): array
    {
        return $this->routeParams;
    }

    /**
     * Get a route parameter.
     */
    public function route(
        string $key, 
        mixed $default = null
    ): mixed {

        return $this->routeParams[$key] ?? $default;
    }

    // =========================================
    // ATTRIBUTES 
    // =========================================
    public function setAttribute(
        string $key, 
        mixed $value
    ): void {
        $this->attributes[$key] = $value;
    }

    public function getAttribute(
        string $key, 
        mixed $default = null
    ): mixed {
        return $this->attributes[$key] ?? $default;
    }

    public function attributes(): array
    {
        return $this->attributes;
    }

    // =========================================
    // USER CONTEXT 
    // =========================================
    public function setUser(
        array $user
    ): void {
        $this->user = $user;
        $this->setAttribute('user', $user);
    }

    public function user(): ?array
    {
        return $this->user;
    }

    // =========================================
    // USEFUL ADDITIONAL METHODS
    // =========================================
    public function ip(): string 
    {
        return $this->server['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    public function bearerToken(): ?string
    {
        $header = $this->header('Authorization');
        if (!$header) {
            return null;
        }

        if (preg_match('/Bearer\s(\S+)/', $header, $matches)) {
            return $matches[1];
        }

        return null;
    }

    public function expectsJson(): bool
    {
        return str_starts_with(
            $this->uri(),
            '/api'
        ) || str_contains(
            $this->header('Accept', ''),
            'application/json'
        );
    }

    public function isMethod(
        string $method
    ): bool {
        
        return strtoupper($this->method()) === strtoupper($method);
    }

    protected function getUri(
        array $server
    ): string {
        $uri = parse_url(
            $server['REQUEST_URI'] ?? '/',
            PHP_URL_PATH
        );

        // Keep your basePath logic, but guard config() if it doesn't exist yet
        $basePath = '';
        if (function_exists('config')) {
            $basePath = rtrim((string) config('app.url', ''), '/');
        }

        if (
            $basePath !== '' &&
            str_starts_with($uri, $basePath)
        ) {
            $uri = substr($uri, strlen($basePath));
        }

        $uri = '/' . trim((string) $uri, '/');

        return $uri === '//' ? '/' : $uri;
    }

    protected function parseBody(
        array $server, 
        array $post
    ): array {
        $method = $this->method();

        // =========================================
        // GET REQUESTS
        // =========================================
        if ($method === 'GET') {

            parse_str(
                $server['QUERY_STRING'] ?? '',
                $query
            );

            return $query;
        }

        // =========================================
        // CONTENT TYPE
        // =========================================
        $contentType = $server['CONTENT_TYPE'] ?? '';

        // Remove charset if present
        $contentType = trim(
            explode(';', $contentType)[0]
        );

        // =========================================
        // JSON REQUESTS
        // =========================================
        if ($contentType === 'application/json') {

            $raw = file_get_contents('php://input');

            if (empty(trim($raw))) {
                return [];
            }

            $decoded = json_decode($raw, true);

            if (json_last_error() !== JSON_ERROR_NONE) {

                throw new \Exception(
                    'Malformed JSON: ' .
                    json_last_error_msg()
                );
            }

            return $decoded ?? [];
        }

        // =========================================
        // URL ENCODED FORMS
        // =========================================
        if (
            $contentType ===
            'application/x-www-form-urlencoded'
        ) {

            return $post ?? [];
        }

        // =========================================
        // MULTIPART FORM DATA
        // =========================================
        if (
            str_contains(
                $contentType,
                'multipart/form-data'
            )
        ) {

            return $post ?? [];
        }

        // =========================================
        // RAW BODY FALLBACK
        // =========================================
        $raw = file_get_contents('php://input');

        if (!empty(trim($raw))) {

            return [
                'raw' => $raw
            ];
        }

        return [];
    }

    // =========================================
    // HEADER PARSER
    // =========================================
    protected function parseHeaders(
        array $server
    ): array {
        $headers = [];

        foreach ($server as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$name] = $value;
            }
        }

        // Nginx / Apache may hide Authorization in REDIRECT_*
        if (!isset($headers['authorization']) && isset($server['REDIRECT_HTTP_AUTHORIZATION'])) {
            $headers['authorization'] = $server['REDIRECT_HTTP_AUTHORIZATION'];
        }

        if (isset($server['CONTENT_TYPE'])) {
            $headers['content-type'] = $server['CONTENT_TYPE'];
        }

        return $headers;
    }

    // =========================================
    // COPY STATE TO FORM REQUEST
    // =========================================
    public function copyStateTo(
        Request $target
    ): void {

        $target->get = $this->get;
        $target->post = $this->post;
        $target->files = $this->files;
        $target->server = $this->server;
        $target->headers = $this->headers;
        $target->body = $this->body;
        $target->routeParams = $this->routeParams;
        $target->attributes = $this->attributes;
        $target->user = $this->user;
        $target->method = $this->method;
        $target->uri = $this->uri;
    }
}