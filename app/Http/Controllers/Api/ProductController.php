<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Request;
use App\Http\Response;
use App\Http\Rules\Product\{
    AddProductReviewRequest, CreateProductRequest, FindAllProductRequest,
    FindCategoryProductRequest, FindColorProductRequest, FindFeaturedProductRequest,
    FindGroupedCategoryProductRequest, FindMaxPriceProductRequest, FindMinPriceProductRequest,
    FindNewArrivalProductRequest, FindPriceRangeProductRequest, FindSearchProductRequest,
    FindStoreCategoryProductRequest, FindStoreProductRequest, FindTopSellingProductRequest,
    UpdateProductRequest, UpdateProductMetadataRequest,
};
use App\Services\Api\Result;
use App\Services\Api\ProductService;

class ProductController extends Controller
{
    public function __construct(
        protected Response $response,
        protected ProductService $service
    ) {}

    // ---------------- PRODUCT CRUD ----------------
    public function create(CreateProductRequest $request): Response
    {
        $storeId     = (int) $request->route('id');  
        $name        = $request->input('name');  
        $description = $request->input('description');  
        $category    = $request->input('category');  
        $subcategory = $request->input('subcategory');      
        $price       = $request->input('price');     
        $slash       = $request->input('slash');  
        $stock       = $request->input('stock');     
        $color       = $request->input('color');   
        $media       = $request->input('media');

        $result = $this->service->create(
            $name, 
            $description, 
            $category, 
            $subcategory, 
            $price, 
            $slash, 
            $stock, 
            $color, 
            $media, 
            $storeId
        );

        return $this->respond($result);
    }

    public function update(UpdateProductRequest $request): Response
    {
        $productId   = (int) $request->route('id');  
        $name        = $request->input('name');  
        $description = $request->input('description');  
        $category    = $request->input('category');  
        $subcategory = $request->input('subcategory');      
        $price       = $request->input('price');     
        $slash       = $request->input('slash');  
        $stock       = $request->input('stock');     
        $color       = $request->input('color');   
        $visibility  = $request->input('visibility'); 
        $reselling   = $request->input('reselling'); 
        $commission  = $request->input('commission'); 

        $result = $this->service->update(
            $name, 
            $description, 
            $category, 
            $subcategory, 
            $price, 
            $slash, 
            $stock, 
            $color, 
            $visibility, 
            $reselling, 
            $commission, 
            $productId
        );

        return $this->respond($result);
    }

    public function metadata(UpdateProductMetadataRequest $request): Response
    {
        $productId   = (int) $request->route('id');     
        $visibility  = $request->input('visibility');  
        $isFeatured  = $request->input('featured'); 

        $result = $this->service->metadata( 
            $visibility,  
            $isFeatured,
            $productId
        );

        return $this->respond($result);
    }

    public function delete(Request $request): Response
    { 
        $productId = (int) $request->route('id');
        $result = $this->service->delete($productId);

        return $this->respond($result);
    }

    // ---------------- FETCH METHODS ----------------
    public function findByAll(FindAllProductRequest $request): Response
    {
        $page  = (int) $request->input('page');
        $total = (int) $request->input('total');
        $view  = $request->input('view');
        $result = $this->service->findByAll($page, $total, $view);

        return $this->respond($result);
    }

    public function findByCategory(FindCategoryProductRequest $request): Response
    {
        $category = $request->route('category');
        $page     = (int) $request->input('page');
        $total    = (int) $request->input('total');
        $view     = $request->input('view');
        $result = $this->service->findByCategory($category, $page, $total, $view);

        return $this->respond($result);
    }

    public function findByStore(FindStoreProductRequest $request): Response
    {
        $storeId = (int) $request->route('id');
        $page    = (int) $request->input('page');
        $total   = (int) $request->input('total');
        $view    = $request->input('view');
        $result = $this->service->findByStore($storeId, $page, $total, $view);

        return $this->respond($result);
    }

    public function findByStoreCategory(FindStoreCategoryProductRequest $request): Response
    {
        $storeId  = (int) $request->route('id');
        $category = $request->route('category');
        $page     = (int) $request->input('page');
        $total    = (int) $request->input('total');
        $view     = $request->input('view');
        $result = $this->service->findByStoreCategory($storeId, $category, $page, $total, $view);

        return $this->respond($result);
    }

    public function findNewArrivals(FindNewArrivalProductRequest $request): Response
    {
        $page  = (int) $request->input('page');
        $total = (int) $request->input('total');
        $view  = $request->input('view');
        $result = $this->service->findNewArrivals($page, $total, $view);

        return $this->respond($result);
    }

    public function findFeatured(FindFeaturedProductRequest $request): Response
    {
        $page  = (int) $request->input('page');
        $total = (int) $request->input('total');
        $view  = $request->input('view');
        $result = $this->service->findFeatured($page, $total, $view);

        return $this->respond($result);
    }

    public function findTopSelling(FindTopSellingProductRequest $request): Response
    {
        $page  = (int) $request->input('page');
        $total = (int) $request->input('total');
        $result = $this->service->findTopSelling($page, $total);

        return $this->respond($result);
    }

    public function findByPriceRange(FindPriceRangeProductRequest $request): Response
    {
        $min   = (float) $request->input('min');
        $max   = (float) $request->input('max');
        $page  = (int) $request->input('page');
        $total = (int) $request->input('total');
        $view  = $request->input('view');
        $result = $this->service->findByPriceRange($min, $max, $page, $total, $view);

        return $this->respond($result);
    }

    public function findByMinPrice(FindMinPriceProductRequest $request): Response
    {
        $min   = (float) $request->input('min');
        $page  = (int) $request->input('page');
        $total = (int) $request->input('total');
        $view  = $request->input('view');
        $result = $this->service->findByMinPrice($min, $page, $total, $view);

        return $this->respond($result);
    }

    public function findByMaxPrice(FindMaxPriceProductRequest $request): Response
    {
        $max   = (float) $request->input('max');
        $page  = (int) $request->input('page');
        $total = (int) $request->input('total');
        $view  = $request->input('view');
        $result = $this->service->findByMaxPrice($max, $page, $total, $view);

        return $this->respond($result);
    }

    public function findByGroupedCategory(FindGroupedCategoryProductRequest $request): Response
    {
        $page  = (int) $request->input('page');
        $total = (int) $request->input('total');
        $result = $this->service->findByGroupedCategory($page, $total);

        return $this->respond($result);
    }

    public function findOne(Request $request): Response
    {
        $productId = (int) $request->route('id');
        $result = $this->service->findOne($productId);

        return $this->respond($result);
    }

    public function findBySearch(FindSearchProductRequest $request): Response
    {
        $query = $request->route('query');
        $page  = (int) $request->input('page');
        $total = (int) $request->input('total');
        $view  = $request->input('view');
        $result = $this->service->findBySearch($query, $page, $total, $view);

        return $this->respond($result);
    }

    public function findByColor(FindColorProductRequest $request): Response
    {
        $color = $request->route('color');
        $page  = (int) $request->input('page');
        $total = (int) $request->input('total');
        $view  = $request->input('view');
        $result = $this->service->findByColor($color, $page, $total, $view);

        return $this->respond($result);
    }

    public function addReview(AddProductReviewRequest $request): Response
    {
        $userId    = $request->user()['id'];
        $productId = (int) $request->route('id');
        $review    = $request->input('review');
        $rating    = (float) $request->input('rating');
        $result = $this->service->addReview($userId, $productId, $review, $rating);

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
