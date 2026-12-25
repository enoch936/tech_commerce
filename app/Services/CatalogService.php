<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Repositories\CatalogRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class CatalogService
{
    public function __construct(private readonly CatalogRepository $catalog) {}

    public function products(array $filters = []): LengthAwarePaginator
    {
        return $this->catalog
            ->products($filters, (int) data_get($filters, 'per_page', 12))
            ->through(fn (Product $product): array => $this->presentProduct($product));
    }

    public function product(string $slug): ?array
    {
        $product = $this->catalog->findProductBySlug($slug);

        return $product ? $this->presentProduct($product) : null;
    }

    public function productById(int $id): ?array
    {
        $product = $this->catalog->findProduct($id);

        return $product ? $this->presentProduct($product) : null;
    }

    public function productVariant(int $id): ?array
    {
        $variant = $this->catalog->findVariant($id);

        if (! $variant) {
            return null;
        }

        return [
            'id' => (int) data_get($variant, 'id', 0),
            'product_id' => (int) data_get($variant, 'product_id', 0),
            'name' => data_get($variant, 'name'),
            'sku' => data_get($variant, 'sku'),
            'price' => data_get($variant, 'price'),
            'stock' => (int) data_get($variant, 'stock_quantity', 0),
            'attributes' => data_get($variant, 'attributes') ?: [],
        ];
    }

    public function featured(int $limit = 8): array
    {
        return $this->catalog->featuredProducts($limit)
            ->map(fn (Product $product): array => $this->presentProduct($product))
            ->all();
    }

    public function categories(): array
    {
        return $this->catalog->categories()->map(fn (Category $category): array => [
            'id' => (int) data_get($category, 'id', 0),
            'name' => (string) data_get($category, 'name', ''),
            'slug' => (string) data_get($category, 'slug', ''),
            'description' => data_get($category, 'description'),
            'image' => data_get($category, 'image_path') ?: data_get($category, 'thumb_path'),
            'group_name' => data_get($category, 'group_name'),
            'type_name' => data_get($category, 'type_name'),
            'icon_key' => data_get($category, 'icon_key'),
        ])->all();
    }

    public function setting(string $key, ?string $default = null): ?string
    {
        return $this->catalog->setting($key, $default);
    }

    public function floatSetting(string $key, float $default = 0.0): float
    {
        return $this->catalog->floatSetting($key, $default);
    }

    public function currency(): string
    {
        return $this->catalog->currency();
    }

    public function presentProduct(Product $product): array
    {
        $id = (int) data_get($product, 'id', 0);
        $category = $product->relationLoaded('category') ? $product->category : (data_get($product, 'category_id') ? $this->catalog->findCategory((int) data_get($product, 'category_id')) : null);
        $brand = $product->relationLoaded('brand') ? $product->brand : (data_get($product, 'brand_id') ? $this->catalog->findBrand((int) data_get($product, 'brand_id')) : null);

        $images = $product->relationLoaded('images') ? $product->images : $this->catalog->images($id);
        $primaryImage = (string) (data_get($product, 'primary_image_url')
            ?: data_get($images->firstWhere('is_primary', true), 'url')
            ?: data_get($images->first(), 'url')
            ?: '');
        $primaryImage = $this->localImageUrl($primaryImage);

        $options = $product->relationLoaded('options') ? $product->options : $this->catalog->options($id);
        $variants = $product->relationLoaded('variants') ? $product->variants : $this->catalog->variants($id);
        $reviews = $product->relationLoaded('verifiedReviews') ? $product->verifiedReviews : $this->catalog->reviews($id);
        $rating = data_get($product, 'verified_reviews_avg');
        $reviewCount = data_get($product, 'verified_reviews_count');
        $attributes = $product->relationLoaded('attributes') ? $product->attributes : collect();

        return [
            'id' => $id,
            'name' => (string) data_get($product, 'name', ''),
            'slug' => (string) data_get($product, 'slug', ''),
            'description' => data_get($product, 'description') ?: data_get($product, 'short_description'),
            'short_description' => data_get($product, 'short_description'),
            'price' => round((float) data_get($product, 'price', 0), 2),
            'compare_at_price' => data_get($product, 'compare_at_price') !== null ? round((float) data_get($product, 'compare_at_price'), 2) : null,
            'currency' => data_get($product, 'currency') ?: $this->currency(),
            'badge' => data_get($product, 'badge'),
            'sku' => data_get($product, 'sku'),
            'primary_image_url' => $primaryImage !== '' ? $primaryImage : null,
            'rating' => round((float) ($rating ?? $reviews->avg('rating') ?? 0), 2),
            'reviews_count' => (int) ($reviewCount ?? $reviews->count()),
            'stock' => (int) data_get($product, 'stock_quantity', 0),
            'is_active' => (bool) data_get($product, 'is_active', true),
            'is_in_stock' => (bool) data_get($product, 'is_in_stock', true),
            'is_featured' => (bool) data_get($product, 'is_featured', false),
            'is_best_seller' => (bool) data_get($product, 'is_best_seller', false),
            'pair_product_id' => data_get($product, 'pair_product_id'),
            'display_order' => (int) data_get($product, 'display_order', 0),
            'icon_key' => data_get($product, 'icon_key'),
            'taxonomy' => data_get($product, 'meta.taxonomy', []),
            'category' => $category ? [
                'id' => (int) data_get($category, 'id', 0),
                'name' => (string) data_get($category, 'name', ''),
                'slug' => (string) data_get($category, 'slug', ''),
            ] : null,
            'brand' => $brand ? [
                'id' => (int) data_get($brand, 'id', 0),
                'name' => (string) data_get($brand, 'name', ''),
                'slug' => (string) data_get($brand, 'slug', ''),
                'logo' => data_get($brand, 'logo_path'),
            ] : null,
            'images' => $images->map(fn ($image): array => [
                'id' => (int) data_get($image, 'id', 0),
                'url' => $this->localImageUrl((string) data_get($image, 'url', '')),
                'alt' => data_get($image, 'alt_text') ?: data_get($product, 'name', ''),
                'position' => (int) data_get($image, 'sort_order', 0),
                'is_primary' => (bool) data_get($image, 'is_primary', false),
                'product_variant_id' => data_get($image, 'product_variant_id'),
                'colour_option_value_id' => data_get($image, 'colour_option_value_id'),
            ])->values()->all(),
            'attributes' => $attributes->map(fn ($attribute): array => [
                'name' => (string) data_get($attribute, 'name', ''),
                'value' => (string) data_get($attribute, 'value', ''),
            ])->filter(fn (array $attribute): bool => $attribute['name'] !== '' && $attribute['value'] !== '')
                ->values()->all(),
            'options' => $options->map(fn ($option): array => [
                'id' => (int) data_get($option, 'id', 0),
                'name' => data_get($option, 'name'),
                'slug' => data_get($option, 'slug'),
                'type' => data_get($option, 'type', 'text'),
                'values' => $option->values->map(fn ($value): array => [
                    'id' => (int) data_get($value, 'id', 0),
                    'value' => data_get($value, 'value'),
                    'slug' => data_get($value, 'slug'),
                    'hex' => data_get($value, 'hex'),
                ])->values()->all(),
            ])->values()->all(),
            'variants' => $variants->map(fn ($variant): array => [
                'id' => (int) data_get($variant, 'id', 0),
                'name' => data_get($variant, 'name'),
                'sku' => data_get($variant, 'sku'),
                'price' => round((float) (data_get($variant, 'price') ?: data_get($product, 'price', 0)), 2),
                'compare_at_price' => data_get($variant, 'compare_at_price') !== null
                    ? round((float) data_get($variant, 'compare_at_price'), 2)
                    : null,
                'stock' => (int) data_get($variant, 'stock_quantity', 0),
                'attributes' => data_get($variant, 'attributes') ?: [],
                'option_values' => $variant->optionValues->map(static fn ($value): array => [
                    'id' => (int) data_get($value, 'id', 0),
                    'value' => data_get($value, 'value'),
                    'hex' => data_get($value, 'hex'),
                ])->values()->all(),
            ])->values()->all(),
            'reviews' => $reviews->map(fn ($review): array => [
                'id' => (int) data_get($review, 'id', 0),
                'user_id' => data_get($review, 'user_id'),
                'rating' => (int) data_get($review, 'rating', 0),
                'title' => data_get($review, 'title'),
                'body' => data_get($review, 'body'),
                'created_at' => data_get($review, 'created_at'),
            ])->values()->all(),
        ];
    }

    private function localImageUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '/assets/img/product-placeholder.svg';
        }

        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return $url;
        }

        $host = parse_url($url, PHP_URL_HOST);
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (is_string($host) && $host !== '' && is_string($appHost) && $host === $appHost) {
            $path = (string) (parse_url($url, PHP_URL_PATH) ?: '/');
            $query = parse_url($url, PHP_URL_QUERY);

            return $path.($query ? '?'.$query : '');
        }

        return '/assets/img/product-placeholder.svg';
    }
}
