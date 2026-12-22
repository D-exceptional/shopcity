<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Request;
use App\Http\Response;
use App\Services\Api\Result;
use App\Services\Api\ProductMediaService;

class ProductMediaController extends Controller
{
    public function __construct(
        protected Response $response,
        protected ProductMediaService $service
    ) {}

    public function findAll(Request $request): Response
    {
        $productId = (int) $request->route('id');
        $result = $this->service->findAll($productId);

        return $this->respond($result);
    }

    public function findOne(Request $request): Response
    {
        $mediaId = (int) $request->route('id');
        $result = $this->service->findOne($mediaId);

        return $this->respond($result);
    }

    public function update(Request $request): Response
    {
        $mediaId = (int) $request->route('id');
        $newUrl  = $request->input('url');
        $result = $this->service->update($mediaId, $newUrl);

        return $this->respond($result);
    }

    public function deleteAll(Request $request): Response
    {
        $productId = (int) $request->route('id');
        $result = $this->service->deleteAll($productId);

        return $this->respond($result);
    }

    public function deleteOne(Request $request): Response
    {
        $mediaId = (int) $request->route('id');
        $result = $this->service->deleteOne($mediaId);

        return $this->respond($result);
    }

    public function deleteBulk(Request $request): Response
    {
        $mediaUrls = $request->input('urls');
        $result = $this->service->deleteBulk($mediaUrls);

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
