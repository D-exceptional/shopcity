<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Request;
use App\Http\Response;
use App\Http\Rules\Cart\{ MergeCartRequest };
use App\Services\Api\Result;
use App\Services\Api\CartService;

class CartController extends Controller
{
    public function __construct( 
        protected Response $response,
        protected CartService $service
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
        $quantity  = (int) $request->route('quantity');
        $result = $this->service->add($productId, $quantity, $userId);

        return $this->respond($result);
    }

    public function update(Request $request): Response
    { 
        $userId    = $request->user()['id'];
        $productId = (int) $request->route('id');
        $quantity  = (int) $request->route('quantity');
        $result = $this->service->update($productId, $quantity, $userId);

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

    public function merge(MergeCartRequest $request): Response
    {
        $userId = $request->user()['id'];
        $cart   = $request->input('cart');
        $result = $this->service->merge($cart, $userId);

        return $this->respond($result);
    }

    public function countUser(): Response
    {
        $userId = $request->user()['id'];
        $result = $this->service->countUser($userId);

        return $this->respond($result);
    }

    public function countAll(): Response
    { 
        $result = $this->service->countAll();

        return $this->respond($result);
    }

    public function getCartUsers(): Response
    {
        $result = $this->service->getCartUsers();
        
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
