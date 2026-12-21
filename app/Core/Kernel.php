<?php

declare(strict_types=1);

namespace App\Core;

use App\Http\Request;
use App\Http\Response;
use App\Http\ResponseEmitter;

class Kernel
{
    public function __construct(
        protected Application $app
    ) {}

    /**
     * Handle an incoming request.
     */
    public function handle(
        ?Request $request = null
    ): mixed {
        if ($request !== null) {
            $this->app->setRequest($request);
        }

        $applicationResponse = $this->app->run();

        $processedResponse = $this->normalizeResponse(
            $applicationResponse
        );

        $emitter = $this->app->get(ResponseEmitter::class);

        $emitter->emit($processedResponse);
    }

    /**
     * Normalize controller return values.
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