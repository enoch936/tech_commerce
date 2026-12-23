<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\CategoryResource;
use App\Http\Resources\HomeResource;
use App\Http\Resources\ProductResource;
use App\Services\CatalogService;
use App\Services\StorefrontService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CatalogController extends ApiController
{
    public function home(StorefrontService $storefront): JsonResponse
    {
        return response()->json(new HomeResource($storefront->home()));
    }

    public function products(Request $request, CatalogService $catalog): AnonymousResourceCollection
    {
        return ProductResource::collection($catalog->products($request->only([
            'category',
            'category_id',
            'category_slug',
            'brand_id',
            'search',
            'sort',
            'featured',
            'in_stock',
            'min_price',
            'max_price',
            'min_rating',
            'min_discount',
            'on_sale',
            'per_page',
        ])));
    }

    public function show(string $product, CatalogService $catalog): ProductResource
    {
        $data = $catalog->product($product);

        abort_if($data === null, 404, 'Product not found.');

        return new ProductResource($data);
    }

    public function categories(CatalogService $catalog): AnonymousResourceCollection
    {
        return CategoryResource::collection($catalog->categories());
    }
}
