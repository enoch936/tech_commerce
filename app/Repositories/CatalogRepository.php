<?php

namespace App\Repositories;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\HomepageSection;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductOption;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\StoreSetting;
use App\Support\CatalogCache;
use App\Support\DatabaseCompat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CatalogRepository
{
    /** @return LengthAwarePaginator<int, Product> */
    public function products(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $query = Product::query()
            ->withCount('verifiedReviews')
            ->withAvg('verifiedReviews', 'rating')
            ->with(['attributes' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])
            ->when(! filter_var($filters['include_inactive'] ?? false, FILTER_VALIDATE_BOOLEAN), fn (Builder $q): Builder => $q->where('is_active', 1));

        $query->when($filters['featured'] ?? null, fn (Builder $q): Builder => $q->where('is_featured', 1));
        $query->when($filters['category_id'] ?? null, fn (Builder $q, mixed $id): Builder => $q->where('category_id', (int) $id));
        $query->when($filters['brand_id'] ?? null, fn (Builder $q, mixed $id): Builder => $q->where('brand_id', (int) $id));
        $query->when($filters['category_slug'] ?? null, function (Builder $q, string $slug): Builder {
            $categoryIds = $this->categoryAndDescendantIds($slug);

            return $q->whereIn('category_id', $categoryIds);
        });
        $query->when($filters['category'] ?? null, function (Builder $q, string $category): Builder {
            $trimmed = trim($category);
            if ($trimmed === '' || strcasecmp($trimmed, 'All') === 0) {
                return $q;
            }
            $categoryIds = $this->categoryAndDescendantIds($trimmed);

            return $categoryIds === [] ? $q->whereRaw('1 = 0') : $q->whereIn('category_id', $categoryIds);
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
            $minimumRating = max(0.0, min(5.0, (float) $filters['min_rating']));

            return $q->whereIn('products.id', function ($sub) use ($minimumRating): void {
                $sub->from('reviews')
                    ->select('reviews.product_id')
                    ->where('reviews.is_approved', 1)
                    ->where('reviews.is_verified_purchase', 1)
                    ->whereNull('reviews.deleted_at')
                    ->groupBy('reviews.product_id')
                    ->havingRaw('AVG(reviews.rating) >= CAST(? AS REAL)', [$minimumRating]);
            });
        });
        $query->when(isset($filters['min_discount']) && is_numeric($filters['min_discount']), function (Builder $q) use ($filters): Builder {
            $minimumDiscount = max(0.0, min(100.0, (float) $filters['min_discount']));

            return $q->whereNotNull('compare_at_price')
                ->where('compare_at_price', '>', 0)
                ->whereColumn('compare_at_price', '>', 'price')
                ->whereRaw('((compare_at_price - price) * 100.0) >= (compare_at_price * ?)', [$minimumDiscount]);
        });
        $query->when(isset($filters['on_sale']) && filter_var($filters['on_sale'], FILTER_VALIDATE_BOOLEAN), function (Builder $q): Builder {
            return $q->whereNotNull('compare_at_price')->whereColumn('compare_at_price', '>', 'price');
        });
        $query->when($filters['search'] ?? null, function (Builder $q, string $search): Builder {
            $term = trim($search);
            if ($term === '') {
                return $q;
            }
            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true) && ! DatabaseCompat::isTiDB()) {
                return $q->whereRaw(
                    'MATCH(name, short_description, description) AGAINST (? IN NATURAL LANGUAGE MODE)',
                    [$term],
                );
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
            'rating' => $query->orderByDesc('verified_reviews_avg')->orderByDesc('verified_reviews_count')->orderBy('id'),
            'popular' => $query->orderByDesc('verified_reviews_count')->orderBy('id'),
            'newest' => $query->latest()->orderBy('id'),
            default => $query->orderByDesc('is_featured')->orderBy('id'),
        };

        return $query->paginate(min(max((int) $perPage, 1), 100));
    }

    /** @return Collection<int, Product> */
    public function featuredProducts(int $limit = 8): Collection
    {
        return CatalogCache::remember("featured:{$limit}", static fn (): Collection => Product::query()
            ->withCount('verifiedReviews')
            ->withAvg('verifiedReviews', 'rating')
            ->with(['category', 'brand', 'images' => fn ($q) => $q->orderBy('sort_order'), 'options.values', 'variants.optionValues', 'attributes', 'verifiedReviews' => fn ($q) => $q->orderByDesc('id')->limit(10)])
            ->where('is_active', 1)
            ->where('is_featured', 1)
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get());
    }

    public function findProduct(int $id): ?Product
    {
        return Product::query()
            ->withCount('verifiedReviews')
            ->withAvg('verifiedReviews', 'rating')
            ->with(['category', 'brand', 'images' => fn ($q) => $q->orderBy('sort_order'), 'attributes'])
            ->where('id', $id)
            ->first();
    }

    public function findProductBySlug(string $slug): ?Product
    {
        return Product::query()
            ->withCount('verifiedReviews')
            ->withAvg('verifiedReviews', 'rating')
            ->with(['category', 'brand', 'images' => fn ($q) => $q->orderBy('sort_order'), 'options.values', 'variants.optionValues', 'attributes', 'verifiedReviews' => fn ($q) => $q->orderByDesc('id')->limit(10)])
            ->where('slug', $slug)
            ->first();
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
        return ProductVariant::query()->with('optionValues')->where('product_id', $productId)->where('is_active', 1)->orderBy('id')->get();
    }

    /** @return Collection<int, ProductOption> */
    public function options(int $productId): Collection
    {
        return ProductOption::query()
            ->with('values')
            ->where('product_id', $productId)
            ->orderBy('sort_order')
            ->get();
    }

    public function reviews(int $productId): Collection
    {
        return Review::query()->where('product_id', $productId)->where('is_approved', 1)->where('is_verified_purchase', 1)->orderByDesc('id')->limit(10)->get();
    }

    /** @return Collection<int, Category> */
    private function categoryAndDescendantIds(string $slugOrName): array
    {
        $root = Category::query()
            ->where('slug', $slugOrName)
            ->orWhere('name', $slugOrName)
            ->first();
        if (! $root) {
            return [];
        }

        $ids = [(int) $root->id];
        $pending = $ids;
        while ($pending !== []) {
            $children = Category::query()
                ->whereIn('parent_id', $pending)
                ->where('is_active', 1)
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->all();
            $newIds = array_values(array_diff($children, $ids));
            if ($newIds === []) {
                break;
            }
            $ids = array_values(array_unique(array_merge($ids, $newIds)));
            $pending = $newIds;
        }

        return $ids;
    }

    public function categories(): Collection
    {
        return CatalogCache::remember('categories', static fn (): Collection => Category::query()->where('is_active', 1)->orderBy('sort_order')->get());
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
        return CatalogCache::remember('banners', static fn (): Collection => Banner::query()->where('is_active', 1)->orderBy('sort_order')->get());
    }

    public function sections(): Collection
    {
        return CatalogCache::remember('sections', static fn (): Collection => HomepageSection::query()->where('is_active', 1)->orderBy('sort_order')->get());
    }

    public function settings(): Collection
    {
        return CatalogCache::remember('public_settings', static fn (): Collection => StoreSetting::query()->where('is_public', 1)->orderBy('id')->get());
    }

    public function setting(string $key, ?string $default = null): ?string
    {
        $sentinel = '__ET_MISSING__';
        $cached = CatalogCache::remember('setting:'.md5($key), static function () use ($key, $sentinel): string {
            $setting = StoreSetting::query()->where('key', $key)->first();

            return $setting ? (string) data_get($setting, 'value', $sentinel) : $sentinel;
        });

        return $cached === $sentinel ? $default : $cached;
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
