<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Request;
use App\Http\Response;
use App\Http\Rules\Order\{ GetSalesSummaryRequest };
use App\Services\Api\Result;
use App\Services\Api\OrderService;

class OrderController extends Controller
{
    public function __construct(
        protected Response $response,
        protected OrderService $service
    ) {}

    public function trackOrder(Request $request): Response
    {  
        $userId = $request->user()['id'];
        $code   = $request->route('code');
        $result = $this->service->trackOrder($userId, $code);

        return $this->respond($result);
    }

    public function getOrder(Request $request): Response
    {
        $orderId = (int) $request->route('id');
        $result = $this->service->getOrder($orderId);

        return $this->respond($result);
    }

    public function getAllOrders(Request $request): Response
    { 
        $page = (int) $request->route('page');
        $result = $this->service->getAllOrders($page);

        return $this->respond($result);
    }

    public function getOrdersByStatus(Request $request): Response
    {
        $status = $request->route('status');
        $page   = (int) $request->route('page');
        $result = $this->service->getOrdersByStatus($status, $page);

        return $this->respond($result);
    }

    public function getUserOrders(Request $request): Response
    {
        $userId = $request->user()['id'];
        $page   = (int) $request->route('page');
        $result = $this->service->getUserOrders($userId, $page);

        return $this->respond($result);
    }

    public function getStoreOrders(Request $request): Response
    {
        $storeId = (int) $request->route('id');
        $page    = (int) $request->route('page');
        $result = $this->service->getStoreOrders($storeId, $page);

        return $this->respond($result);
    }

    public function getStoreOrdersByStatus(Request $request): Response
    { 
        $storeId = (int) $request->route('id');
        $status  = $request->route('status');
        $page    = (int) $request->route('page');
        $result = $this->service->getStoreOrdersByStatus($storeId, $status, $page);

        return $this->respond($result);
    }

    public function updateItemStatus(Request $request): Response
    {
        $itemId = (int) $request->route('id');
        $status = $request->route('status');
        $result = $this->service->updateItemStatus($itemId, $status);

        return $this->respond($result);
    }

    public function completeOrder(Request $request): Response
    {
        $orderId = (int) $request->route('id');
        $result = $this->service->completeOrder($orderId);

        return $this->respond($result);
    }

    public function cancelOrder(Request $request): Response
    {
        $user    = $request->user();
        $orderId = (int) $request->route('id');
        $result = $this->service->cancelOrder($user, $orderId);

        return $this->respond($result);
    }

    public function getSalesSummary(GetSalesSummaryRequest $request): Response
    {  
        $userId     = $request->user()['id'];
        $view       = $request->input('view') ?? 'vendor';
        $storeId    = (int) $request->input('storeId') ?? null;
        $period     = $request->input('period') ?? 'today';
        $startDate  = $request->input('start') ?? null;
        $endDate    = $request->input('end') ?? null;

        $result = $this->service->getSalesSummary(
            $view, 
            $userId, 
            $storeId, 
            $period, 
            $startDate, 
            $endDate
        );
        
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
