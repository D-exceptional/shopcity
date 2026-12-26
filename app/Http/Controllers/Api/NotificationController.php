<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Request;
use App\Http\Response;
use App\Http\Rules\Notification\{ CreateNotificationRequest, FetchByIdRequest, GetUnreadRequest };
use App\Services\Api\Result;
use App\Services\Api\NotificationService;

class NotificationController extends Controller
{
    public function __construct(
        protected Response $response,
        protected NotificationService $service
    ) {}

    public function create(CreateNotificationRequest $request): Response
    {
        $details  = $request->input('details');
        $type     = $request->input('type');
        $receiver = (int) $request->input('receiver');
        $result = $this->service->create($details, $type, $receiver);

        return $this->respond($result);
    }

    public function countAll(): Response
    {
        $result = $this->service->countAll();

        return $this->respond($result);
    }

    public function countAllById(Request $request): Response
    {
        $userId = $request->user()['id'];
        $result = $this->service->countAllById($userId);

        return $this->respond($result);
    }

    public function countUnreadById(Request $request): Response
    {
        $userId = $request->user()['id'];
        $result = $this->service->countUnreadById($userId);

        return $this->respond($result);
    }

    public function getUnread(GetUnreadRequest $request): Response
    {
        $userId = $request->user()['id'];
        $page   = (int) $request->input('page')  ?? 0;
        $limit  = (int) $request->input('limit') ?? 20;
        $result = $this->service->getUnreadById($userId, $page, $limit);

        return $this->respond($result);
    }

    public function fetchById(FetchByIdRequest $request): Response
    {
        $userId = $request->user()['id'];
        $page   = (int) $request->input('page')  ?? 1;
        $limit  = (int) $request->input('limit') ?? 20;
        $result = $this->service->fetchById($userId, $page, $limit);

        return $this->respond($result);
    }

    public function markAsRead(Request $request): Response
    {
        $userId = $request->user()['id'];
        $result = $this->service->markAsRead($userId);
        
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
