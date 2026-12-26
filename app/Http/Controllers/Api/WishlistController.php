<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Request;
use App\Http\Response;
use App\Http\Rules\Wishlist\{ MergeWishlistRequest };
use App\Services\Api\Result;
use App\Services\Api\WishlistService;

class WishlistController extends Controller
{
    public function __construct( 
        protected Response $response,
        protected WishlistService $service
    ) {}

    public function view(Request $request): Response
    { 
        $userId = $request->user()['id'];
        $result = $this->service->view($userId);

        return $this->respond($result);
    }

    public function add(Request $request): Response
    {
        $userId    = $request->user()['id'];
        $productId = (int) $request->route('id');
        $result = $this->service->add($productId, $userId);

        return $this->respond($result);
    }

    public function merge(MergeWishlistRequest $request): Response
    {
        $userId   = $request->user()['id'];
        $wishlist = $request->input('wishlist');
        $result = $this->service->merge($wishlist, $userId);

        return $this->respond($result);
    }

    public function remove(Request $request): Response
    { 
        $userId    = $request->user()['id'];
        $productId = (int) $request->route('id');
        $result = $this->service->remove($productId, $userId);

        return $this->respond($result);
    }

    public function clear(): Response
    { 
        $userId = $request->user()['id'];
        $result = $this->service->clear($userId);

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
