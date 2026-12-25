<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\ProductResource;
use App\Http\Resources\CategoryResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Models\Inventory;
use App\Models\Product;
use App\Services\CatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class IntegrationProductController extends ApiController
{
    public function index(Request $request, CatalogService $catalog)
    {
        $filters = $request->only([
            'category_id', 'brand_id', 'search', 'sort', 'in_stock', 'min_price', 'max_price', 'per_page',
        ]);
        $filters['include_inactive'] = true;

        return ProductResource::collection($catalog->products($filters));
    }

    public function categories(CatalogService $catalog): AnonymousResourceCollection
    {
        return CategoryResource::collection($catalog->categories());
    }

    public function show(string $product, CatalogService $catalog): ProductResource
    {
        $data = $catalog->product($product);
        abort_if($data === null, 404, 'Product not found.');

        return new ProductResource($data);
    }

    public function store(Request $request, CatalogService $catalog): JsonResponse
    {
        $data = $this->validated($request);
        $product = DB::transaction(function () use ($data, $catalog): Product {
            $quantity = (int) ($data['stock_quantity'] ?? 0);
            $slug = $this->availableSlug((string) ($data['slug'] ?? $data['name']));
            $product = Product::query()->create([
                'category_id' => $data['category_id'],
                'brand_id' => $data['brand_id'] ?? null,
                'name' => trim($data['name']),
                'slug' => $slug,
                'sku' => $data['sku'] ?? null,
                'short_description' => $data['short_description'] ?? null,
                'description' => $data['description'] ?? null,
                'price' => $data['price'],
                'compare_at_price' => $data['compare_at_price'] ?? null,
                'currency' => strtoupper($data['currency'] ?? $catalog->currency()),
                'is_active' => (bool) ($data['is_active'] ?? false),
                'is_featured' => (bool) ($data['is_featured'] ?? false),
                'is_in_stock' => $quantity > 0,
                'stock_quantity' => $quantity,
                'low_stock_threshold' => (int) ($data['low_stock_threshold'] ?? 5),
                'primary_image_url' => $data['primary_image_url'] ?? null,
                'published_at' => ! empty($data['is_active']) ? now() : null,
            ]);

            $this->syncInventory($product, $quantity, (int) ($data['low_stock_threshold'] ?? 5));

            return $product;
        });

        return response()->json(['data' => $catalog->productById((int) $product->id)], 201);
    }

    public function update(Request $request, string $product, CatalogService $catalog): ProductResource
    {
        $model = Product::query()->where('slug', $product)->firstOrFail();
        $data = $this->validated($request, (int) $model->id, true);

        DB::transaction(function () use ($model, $data): void {
            $quantity = array_key_exists('stock_quantity', $data)
                ? (int) $data['stock_quantity']
                : (int) $model->stock_quantity;

            $model->fill(array_intersect_key($data, array_flip([
                'category_id', 'brand_id', 'name', 'sku', 'short_description', 'description',
                'price', 'compare_at_price', 'currency', 'is_active', 'is_featured',
                'low_stock_threshold', 'primary_image_url',
            ])));
            if (array_key_exists('slug', $data) && trim((string) $data['slug']) !== '') {
                $model->slug = $this->availableSlug((string) $data['slug'], (int) $model->id);
            }
            $model->stock_quantity = $quantity;
            $model->is_in_stock = $quantity > 0;
            if (array_key_exists('is_active', $data)) {
                $model->published_at = $data['is_active'] ? ($model->published_at ?: now()) : null;
            }
            $model->save();

            $this->syncInventory($model, $quantity, (int) ($data['low_stock_threshold'] ?? $model->low_stock_threshold ?? 5));
        });

        return new ProductResource($catalog->productById((int) $model->id));
    }

    private function validated(Request $request, ?int $productId = null, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';
        $data = $request->validate([
            'category_id' => [$required, 'integer', 'exists:categories,id'],
            'brand_id' => ['sometimes', 'nullable', 'integer', 'exists:brands,id'],
            'name' => [$required, 'string', 'max:255'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($productId)],
            'sku' => ['sometimes', 'nullable', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($productId)],
            'short_description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'description' => ['sometimes', 'nullable', 'string', 'max:50000'],
            'price' => [$required, 'numeric', 'min:0', 'max:99999999.99'],
            'compare_at_price' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'currency' => ['sometimes', 'nullable', 'string', 'size:3'],
            'stock_quantity' => [$partial ? 'sometimes' : 'nullable', 'integer', 'min:0', 'max:1000000'],
            'low_stock_threshold' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            'primary_image_url' => ['sometimes', 'nullable', 'string', 'max:2048', 'regex:#^/(?:storage|assets)/[A-Za-z0-9._/-]+$#'],
            'is_active' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
        ]);

        if ($partial && $data === []) {
            throw ValidationException::withMessages(['product' => 'Provide at least one product field to update.']);
        }

        return $data;
    }

    private function availableSlug(string $value, ?int $exceptId = null): string
    {
        $base = Str::slug($value) ?: 'product';
        $slug = $base;
        $suffix = 2;
        while (Product::query()->where('slug', $slug)->when($exceptId !== null, fn ($query) => $query->where('id', '!=', $exceptId))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    private function syncInventory(Product $product, int $quantity, int $lowStockThreshold): void
    {
        $inventory = Inventory::query()->firstOrNew([
            'product_id' => $product->id,
            'product_variant_id' => null,
        ]);
        $inventory->sku = $product->sku ?: 'PRODUCT-'.$product->id;
        $inventory->quantity = $quantity;
        $inventory->low_stock_threshold = $lowStockThreshold;
        $inventory->manage_stock = true;
        $inventory->allow_backorder = false;
        $inventory->save();
    }
}
