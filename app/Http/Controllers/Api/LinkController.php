<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Request;
use App\Http\Response;
use App\Validations\Rules\Link\{ CreateLinkRequest, UpdateAllLinkRequest, UpdateOneLinkRequest };
use App\Services\Api\Result;
use App\Services\Api\LinkService;

class LinkController extends Controller
{
    public function __construct(
        protected Response $response,
        protected LinkService $service
    ) {}

    public function create(CreateLinkRequest $request): Response
    {
        $productId = (int) $request->input('productId'); 
        $userId    = (int) $request->input('userId'); 
        $short     = $request->input('short'); 
        $long      = $request->input('long'); 
        $code      = $request->input('code'); 
        $status    = $request->input('status'); 
        $result = $this->service->create($productId, $userId, $short, $long, $code, $status);

        return $this->respond($result);
    }

    public function findAll(Request $request): Response
    {
        $productId = (int) $request->route('id'); 
        $result = $this->service->findAll($productId);

        return $this->respond($result);
    }

    public function findOne(Request $request): Response
    {
        $linkId = (int) $request->route('id'); 
        $result = $this->service->findOne($linkId);

        return $this->respond($result);
    }

    public function updateAll(UpdateAllLinkRequest $request): Response
    {
        $productId = (int) $request->route('id'); 
        $status    = $request->input('status'); 
        $result = $this->service->updateAll($productId, $status);

        return $this->respond($result);
    }

    public function updateOne(UpdateOneLinkRequest $request): Response
    {
        $linkId = (int) $request->route('id'); 
        $status = $request->input('status'); 
        $result = $this->service->updateOne($linkId, $status);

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
        $linkId = (int) $request->route('id'); 
        $result = $this->service->deleteOne($linkId);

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
