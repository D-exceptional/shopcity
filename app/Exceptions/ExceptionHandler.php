<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Core\Config;
use App\Core\LogManager;
use App\Http\ResponseEmitter;

use ErrorException;
use Throwable;

class ExceptionHandler
{
    protected bool $debugEnabled;
    protected string $logFile;

    /**
     * Exceptions that are part of normal flow,
     * not application failures. No trace logging.
     *
     * @var array<int,class-string<Throwable>>
     */
    protected array $dontReport = [
        RouteNotFoundException::class,
        MiddlewareException::class,
        ValidationException::class,
        MethodNotAllowedException::class,
    ];

    public function __construct(
        protected Config $config,
        protected LogManager $logger,
        protected ExceptionRenderer $renderer,
        protected ResponseEmitter $emitter,
        protected string $basePath,
    ) {
        $this->initialize();
    }

    /**
     * Register PHP error, exception and shutdown handlers.
     */
    protected function initialize(): void
    {
        $this->debugEnabled = (bool) $this->config->get('app.debug');

        $this->logFile = $this->buildPath('/storage/logs/application.log');

        $directory = dirname($this->logFile);

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        ini_set('display_errors', $this->debugEnabled ? '1' : '0');
        ini_set('display_startup_errors', $this->debugEnabled ? '1' : '0');
        ini_set('log_errors', '1');
        ini_set('error_log', $this->logFile);

        error_reporting(E_ALL);

        set_error_handler([$this, 'handleError']);
        set_exception_handler([$this, 'handleException']);
        register_shutdown_function([$this, 'handleShutdown']);
    }

    /**
     * Handle PHP errors.
     *
     * Deprecations and notices are logged and execution
     * continues. Everything else becomes an exception
     * so bugs fail loud instead of producing wrong output.
     *
     * @throws ErrorException
     */
    public function handleError(
        int $errno,
        string $errstr,
        string $errfile,
        int $errline
    ): bool {

        if (!(error_reporting() & $errno)) {
            return false;
        }

        $nonFatal = [
            E_DEPRECATED,
            E_USER_DEPRECATED,
            E_NOTICE,
            E_USER_NOTICE,
            E_STRICT,
        ];

        if (in_array($errno, $nonFatal, true)) {
            $this->reportError($errno, $errstr, $errfile, $errline);
            return true;
        }

        throw new ErrorException(
            $errstr,
            0,
            $errno,
            $errfile,
            $errline
        );
    }

    /**
     * Handle uncaught exceptions.
     */
    public function handleException(
        Throwable $exception
    ): void {
        
        try {
            $this->report($exception);
            $this->emitter->emit($this->renderer->render($exception));
        } catch (Throwable $fallback) {
            error_log('ExceptionHandler render failed: ' . $fallback->getMessage());

            try {
                $this->emitter->emit($this->renderer->renderFallback($exception));
            } catch (Throwable $lastResort) {
                error_log('ExceptionHandler fallback failed: ' . $lastResort->getMessage());
                $this->renderer->emitRaw500();
            }
        }
    }

    /**
     * Handle fatal errors during shutdown.
     */
    public function handleShutdown(): void
    {
        $error = error_get_last();

        if (!$error) {
            return;
        }

        $fatalErrors = [
            E_ERROR,
            E_PARSE,
            E_CORE_ERROR,
            E_CORE_WARNING,
            E_COMPILE_ERROR,
            E_COMPILE_WARNING,
        ];

        if (!in_array($error['type'], $fatalErrors, true)) {
            return;
        }

        $this->reportError(
            $error['type'],
            $error['message'],
            $error['file'],
            $error['line']
        );

        $this->renderer->emitRaw500();
    }

    /**
     * Report an exception.
     */
    public function report(
        Throwable $exception
    ): void {

        foreach ($this->dontReport as $type) {
            if ($exception instanceof $type) {
                return;
            }
        }

        $this->logger
            ->channel('application')
            ->error(
                sprintf(
                    "UNCAUGHT EXCEPTION: %s in %s on line %d\n%s",
                    $exception->getMessage(),
                    $exception->getFile(),
                    $exception->getLine(),
                    $exception->getTraceAsString()
                )
            );
    }

    /**
     * Report a PHP error at a level matching its severity.
     */
    protected function reportError(
        int $errno,
        string $message,
        string $file,
        int $line
    ): void {

        $level = match ($errno) {
            E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR,
            E_USER_ERROR, E_RECOVERABLE_ERROR => 'error',

            E_WARNING, E_CORE_WARNING, E_COMPILE_WARNING,
            E_USER_WARNING => 'warning',

            default => 'notice',
        };

        $this->logger
            ->channel('application')
            ->{$level}(
                sprintf(
                    "PHP ERROR [%d]: %s in %s on line %d",
                    $errno,
                    $message,
                    $file,
                    $line
                )
            );
    }

    /**
     * Build paths from the application base path.
     */
    private function buildPath(
        string $path = ''
    ): string {

        $base = rtrim($this->basePath, '/\\');

        return $path
            ? $base . '/' . ltrim($path, '/\\')
            : $base;
    }

}