<?php

namespace App\Repositories;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\HomepageSection;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\StoreSetting;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class CatalogRepository
{
    public function products(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $query = Product::query()->where('is_active', 1);

        $query->when($filters['featured'] ?? null, fn (Builder $q): Builder => $q->where('is_featured', 1));
        $query->when($filters['category_id'] ?? null, fn (Builder $q, mixed $id): Builder => $q->where('category_id', $id));
        $query->when($filters['brand_id'] ?? null, fn (Builder $q, mixed $id): Builder => $q->where('brand_id', $id));
        $query->when($filters['category_slug'] ?? null, function (Builder $q, string $slug): Builder {
            return $q->whereIn('category_id', Category::query()->where('slug', $slug)->select('id'));
        });
        $query->when($filters['search'] ?? null, function (Builder $q, string $search): Builder {
            return $q->where(function (Builder $inner) use ($search): void {
                $inner->where('name', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%');
            });
        });

        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'name' => $query->orderBy('name'),
            'popular' => $query->orderByDesc('rating_count'),
            default => $query->latest(),
        };

        return $query->paginate(min(max((int) $perPage, 1), 100));
    }

    public function featuredProducts(int $limit = 8): Collection
    {
        return Product::query()
            ->where('is_active', 1)
            ->where('is_featured', 1)
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();
    }

    public function findProduct(int $id): ?Product
    {
        return Product::query()->where('id', $id)->first();
    }

    public function findProductBySlug(string $slug): ?Product
    {
        return Product::query()->where('slug', $slug)->first();
    }

    public function findVariant(int $variantId): ?ProductVariant
    {
        return ProductVariant::query()->where('id', $variantId)->where('is_active', 1)->first();
    }

    public function images(int $productId): Collection
    {
        return ProductImage::query()->where('product_id', $productId)->orderBy('sort_order')->get();
    }

    public function variants(int $productId): Collection
    {
        return ProductVariant::query()->where('product_id', $productId)->where('is_active', 1)->orderBy('id')->get();
    }

    public function reviews(int $productId): Collection
    {
        return Review::query()->where('product_id', $productId)->where('is_approved', 1)->orderByDesc('id')->limit(10)->get();
    }

    public function categories(): Collection
    {
        return Category::query()->where('is_active', 1)->orderBy('sort_order')->get();
    }

    public function findCategory(int $id): ?Category
    {
        return Category::query()->where('id', $id)->first();
    }

    public function findCategoryBySlug(string $slug): ?Category
    {
        return Category::query()->where('slug', $slug)->first();
    }

    public function findBrand(int $id): ?Brand
    {
        return Brand::query()->where('id', $id)->first();
    }

    public function banners(): Collection
    {
        return Banner::query()->where('is_active', 1)->orderBy('sort_order')->get();
    }

    public function sections(): Collection
    {
        return HomepageSection::query()->where('is_active', 1)->orderBy('sort_order')->get();
    }

    public function settings(): Collection
    {
        return StoreSetting::query()->where('is_public', 1)->orderBy('id')->get();
    }

    public function setting(string $key, ?string $default = null): ?string
    {
        $setting = StoreSetting::query()->where('key', $key)->first();

        return $setting ? (string) data_get($setting, 'value', $default) : $default;
    }

    public function currency(): string
    {
        return (string) ($this->setting('store.currency', null) ?: $this->setting('currency', 'ETB') ?: 'ETB');
    }

    public function findCoupon(string $code): ?Coupon
    {
        return Coupon::query()->where('code', strtoupper($code))->where('is_active', 1)->first();
    }
}
