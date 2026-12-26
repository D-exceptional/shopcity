<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Request;
use App\Http\Response;
use App\Http\Rules\Category\{ CreateCategoryRequest, UpdateCategoryRequest };
use App\Services\Api\Result;
use App\Services\Api\CategoryService;

class CategoryController extends Controller
{
    public function __construct(
        protected Response $response,
        protected CategoryService $service
    ) {}

    public function all(Request $request): Response
    {
        $result = $this->service->all();

        return $this->respond($result);
    }

    public function group(Request $request): Response
    {
        $result = $this->service->group();

        return $this->respond($result);
    }

    public function create(CreateCategoryRequest $request): Response
    {
        $category = $request->input('category');
        $result = $this->service->create($category);

        return $this->respond($result);
    }

    public function update(UpdateCategoryRequest $request): Response
    {
        $categoryId = (int) $request->route('id');
        $name       = $request->input('name');
        $result = $this->service->update($name, $categoryId);

        return $this->respond($result);
    }

    public function delete(Request $request): Response
    { 
        $categoryId = (int) $request->route('id');
        $result = $this->service->delete($categoryId);

        return $this->respond($result);
    }

    public function count(Request $request): Response
    { 
        $result = $this->service->count();

        return $this->respond($result);
    }
    
    public function fetch(Request $request): Response
    { 
        $category = $request->route('category');
        $result = $this->service->fetch($category);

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
