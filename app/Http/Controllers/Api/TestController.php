<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Response;
use App\Services\Api\Result;
use App\Services\Api\TestService;

class TestController extends Controller
{
    public function __construct(
        protected Response $response,
        protected TestService $service
    ) {}

    // =========================================
    // CHECK API WORKING STATUS
    // =========================================
    public function ping(): Response
    {
        $result = $this->service->ping();

        return $this->respond($result);
    }

    // =========================================
    // TEST REDIS CONNECTION
    // =========================================
    public function redis(): Response
    {
        $result = $this->service->redis();

        return $this->respond($result);
    }

    // =========================================
    // TEST EVENT DISPATCHER
    // =========================================
    public function event(): Response
    {
        $result = $this->service->event();

        return $this->respond($result);
    }

    /**
     * Helper method to respond with a JSON response based on the Result object.
     */
    private function respond(
        Result $result
    ): Response {

        return $this->response->json(
            $result->toArray(), 
            $result->status()
        );
    }
}
