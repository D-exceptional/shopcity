<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Core\Config;
use App\Http\Request;
use App\Http\Response;
use Throwable;

class ExceptionRenderer
{
    protected bool $debugEnabled;
    protected bool $expectsJson;

    public function __construct(
        protected Config $config,
        protected Request $request,
        protected Response $response,
        protected string $basePath,
    ) {
        $this->debugEnabled = (bool) $this->config->get('app.debug');

        $this->expectsJson = $this->request->expectsJson();
    }

    /**
     * Render an exception into an HTTP response.
     */
    public function render(
        Throwable $exception
    ): Response {

        /*
         * Middleware may explicitly request
         * a redirect response.
         */
        if (
            $exception instanceof MiddlewareException
            && $exception->action === 'redirect'
        ) {
            $response = $this->response->redirect(
                $exception->headers()['Location'],
                $exception->status
            );

            foreach ($exception->headers() as $name => $value) {
                $response->header($name, (string) $value);
            }

            return $response;
        }

        /*
         * JSON / API response, or Web / HTML response.
         */
        $response = $this->expectsJson
            ? $this->renderJson($exception)
            : $this->renderView($exception);

        /*
        * Headers carried by middleware exceptions,
        * e.g. rate limit quota on 429.
        */
        if ($exception instanceof MiddlewareException) {
            foreach ($exception->headers() as $name => $value) {
                $response->header($name, (string) $value);
            }
        }

        /*
         * 405 must carry Allow header listing
         * permitted methods. Set after response
         * build, reset() in json()/view() would have
         * already run by now.
         */
        if (
            $exception instanceof MethodNotAllowedException
            && $exception->allowedMethods !== []
        ) {
            $response->header(
                'Allow',
                implode(', ', $exception->allowedMethods)
            );
        }

        return $response;
    }

    /**
     * Simpler rendering used when render() itself fails.
     * No views for JSON, no view engine for HTML.
     */
    public function renderFallback(
        Throwable $exception
    ): Response {

        if ($this->expectsJson) {
            return $this->response->json([
                'ok' => false,
                'message' => $this->getMessage($exception),
            ], $this->getStatusCode($exception));
        }

        return $this->renderHtml($exception);
    }

    /**
     * Render JSON exception response.
     */
    protected function renderJson(
        Throwable $exception
    ): Response {

        $status = $this->getStatusCode($exception);

        $data = [
            'ok' => false,
            'message' => $this->getMessage($exception),
        ];

        if ($exception instanceof ValidationException) {
            $data['errors'] = $exception->errors;
        }

        if ($this->debugEnabled) {
            $data['exception'] = [
                'class' => $exception::class,
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTraceAsString(),
            ];
        }

        return $this->response->json($data, $status);
    }

    /**
     * Render error view response.
     */
    protected function renderView(
        Throwable $exception
    ): Response {

        $status = $this->getStatusCode($exception);

        return $this->response->view(
            $this->getErrorView($status),
            [
                'message' => $this->getMessage($exception),
                'exception' => $exception,
                'status' => $status,
                'method' => $this->request->method(),
                'path' => $this->request->uri(),
                'debug' => $this->config->get('app.debug', false),
                'appName' => $this->config->get('app.name', 'Application'),
            ],
            $status
        );
    }

    /**
     * Render a custom error page.
     */
    protected function renderHtml(
        Throwable $exception
    ): Response {

        $status = $this->getStatusCode($exception);
        $message = $this->getMessage($exception);

        $errorFile = $this->buildPath('/resources/views/errors/template.php');

        if (!is_file($errorFile)) {
            return $this->response->html(
                '<h1>' . $status . '</h1><p>'
                . htmlspecialchars($message, ENT_QUOTES, 'UTF-8')
                . '</p>',
                $status
            );
        }

        $data = [
            'message' => $message,
            'exception' => $exception,
            'status' => $status,
            'method' => $this->request->method(),
            'path' => $this->request->uri(),
            'debug' =>  $this->config->get('app.debug', false),
            'appName' => $this->config->get('app.name', 'Application'),
        ];

        ob_start();
        extract($data, EXTR_SKIP);
        require $errorFile;
        $html = ob_get_clean();

        return $this->response->html($html, $status);
    }

    /**
     * Last resort. No Response object, no emitter,
     * nothing can throw again.
     */
    public function emitRaw500(): void
    {
        if (headers_sent()) {
            return;
        }

        http_response_code(500);

        if ($this->expectsJson) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'ok' => false,
                'message' => 'Internal Server Error',
            ]);
            return;
        }

        header('Content-Type: text/html; charset=UTF-8');
        echo '<h1>500</h1><p>Internal Server Error</p>';
    }

    /**
     * Determine the HTTP status code.
     */
    protected function getStatusCode(
        Throwable $exception
    ): int {

        if ($exception instanceof ValidationException) {
            return $exception->status ?? 422;
        }

        if ($exception instanceof MiddlewareException) {
            return $exception->status ?? 500;
        }

        if ($exception instanceof RouteNotFoundException) {
            return 404;
        }

        if ($exception instanceof RouteNameNotFoundException) {
            return 404;
        }

        if ($exception instanceof DuplicateRouteException) {
            return $exception->status ?? 500;
        }

        if ($exception instanceof DuplicateRouteNameException) {
            return $exception->status ?? 500;
        }

        if ($exception instanceof InvalidRoutePatternException) {
            return $exception->status ?? 500;
        }

        if ($exception instanceof MethodNotAllowedException) {
            return $exception->status ?? 405;
        }

        return 500;
    }

    /**
     * Determine the client-facing exception message.
     */
    protected function getMessage(
        Throwable $exception
    ): string {

        if ($this->debugEnabled) {
            return $exception->getMessage();
        }

        if (
            $exception instanceof ValidationException
            || $exception instanceof MiddlewareException
            || $exception instanceof RouteNotFoundException
            || $exception instanceof MethodNotAllowedException
        ) {
            return $exception->getMessage();
        }

        return 'Internal Server Error';
    }

    /**
     * Determine the HTML error view.
     */
    protected function getErrorView(
        int $status
    ): string {

        $views = $this->config->get('errors.views', []);

        $defaultView = $this->config->get('errors.default');

        return $views[$status] ?? $defaultView;
    }

    /**
     * Build paths from the application base path.
     */
    protected function buildPath(
        string $path = ''
    ): string {

        $base = rtrim($this->basePath, '/\\');

        return $path
            ? $base . '/' . ltrim($path, '/\\')
            : $base;
    }
}