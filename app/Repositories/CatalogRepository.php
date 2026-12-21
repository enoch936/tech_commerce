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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class CatalogRepository
{
    /** @return LengthAwarePaginator<int, Product> */
    public function products(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $query = Product::query()->where('is_active', 1);

        $query->when($filters['featured'] ?? null, fn (Builder $q): Builder => $q->where('is_featured', 1));
        $query->when($filters['category_id'] ?? null, fn (Builder $q, mixed $id): Builder => $q->where('category_id', (int) $id));
        $query->when($filters['brand_id'] ?? null, fn (Builder $q, mixed $id): Builder => $q->where('brand_id', (int) $id));
        $query->when($filters['category_slug'] ?? null, function (Builder $q, string $slug): Builder {
            return $q->whereIn('category_id', Category::query()->where('slug', $slug)->select('id'));
        });
        $query->when($filters['category'] ?? null, function (Builder $q, string $category): Builder {
            $trimmed = trim($category);
            if ($trimmed === '' || strcasecmp($trimmed, 'All') === 0) {
                return $q;
            }

            return $q->whereIn('category_id', Category::query()
                ->where(function (Builder $catQuery) use ($trimmed): void {
                    $catQuery->where('slug', $trimmed)
                        ->orWhere('name', $trimmed);
                })
                ->select('id'));
        });
        $query->when(isset($filters['in_stock']) && filter_var($filters['in_stock'], FILTER_VALIDATE_BOOLEAN), function (Builder $q): Builder {
            return $q->where('is_in_stock', 1);
        });
        $query->when(isset($filters['min_price']) && is_numeric($filters['min_price']), function (Builder $q) use ($filters): Builder {
            return $q->where('price', '>=', max(0.0, (float) $filters['min_price']));
        });
        $query->when(isset($filters['max_price']) && is_numeric($filters['max_price']), function (Builder $q) use ($filters): Builder {
            return $q->where('price', '<=', max(0.0, (float) $filters['max_price']));
        });
        $query->when(isset($filters['min_rating']) && is_numeric($filters['min_rating']), function (Builder $q) use ($filters): Builder {
            return $q->where('rating_average', '>=', max(0.0, min(5.0, (float) $filters['min_rating'])));
        });
        $query->when($filters['search'] ?? null, function (Builder $q, string $search): Builder {
            $term = trim($search);
            if ($term === '') {
                return $q;
            }

            return $q->where(function (Builder $inner) use ($term): void {
                $inner->where('name', 'like', '%'.$term.'%')
                    ->orWhere('short_description', 'like', '%'.$term.'%')
                    ->orWhere('description', 'like', '%'.$term.'%');
            });
        });

        match ($filters['sort'] ?? 'featured') {
            'price_asc' => $query->orderBy('price')->orderBy('id'),
            'price_desc' => $query->orderByDesc('price')->orderBy('id'),
            'name' => $query->orderBy('name')->orderBy('id'),
            'rating' => $query->orderByDesc('rating_average')->orderByDesc('rating_count')->orderBy('id'),
            'popular' => $query->orderByDesc('rating_count')->orderBy('id'),
            'newest' => $query->latest()->orderBy('id'),
            default => $query->orderByDesc('is_featured')->orderBy('id'),
        };

        return $query->paginate(min(max((int) $perPage, 1), 100));
    }

    /** @return Collection<int, Product> */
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

    /** @return Collection<int, Category> */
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

    public function floatSetting(string $key, float $default = 0.0): float
    {
        $value = $this->setting($key);

        return ($value !== null && is_numeric($value)) ? (float) $value : $default;
    }

    public function currency(): string
    {
        return $this->setting('store.currency', 'ETB') ?: 'ETB';
    }

    public function findCoupon(string $code): ?Coupon
    {
        return Coupon::query()->where('code', strtoupper($code))->where('is_active', 1)->first();
    }
}
