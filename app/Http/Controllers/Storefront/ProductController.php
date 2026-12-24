<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\DeliveryZone;
use App\Models\Review;
use App\Services\CatalogService;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View as ViewFacade;

class ProductController extends Controller
{
    public function __construct(
        private readonly CatalogService $catalog,
        private readonly PaymentGatewayManager $payments,
    ) {}

    public function show(string $slug): View
    {
        $product = $this->catalog->product($slug);

        abort_if($product === null || ! ($product['is_active'] ?? true), 404);

        $currency = (string) ($product['currency'] ?: $this->catalog->currency());
        $colourOption = $this->colourOption($product);
        $colours = $this->colours($product, $colourOption);
        $gallery = $this->gallery($product, $colourOption);
        $specs = $this->specs($product);

        $reviews = Review::query()
            ->with('user')
            ->where('product_id', (int) $product['id'])
            ->where('is_approved', true)
            ->where('is_verified_purchase', true)
            ->orderByDesc('id')
            ->limit(12)
            ->get()
            ->map(fn (Review $review): array => [
                'id' => (int) $review->id,
                'rating' => (int) $review->rating,
                'title' => (string) ($review->title ?? ''),
                'body' => (string) ($review->body ?? ''),
                'author' => (string) ($review->user?->name ?? 'Verified customer'),
                'date' => optional($review->created_at)->format('M Y') ?? '',
            ])
            ->all();

        $activeColour = $colours[0] ?? null;
        $price = (float) ($activeColour['price'] ?? $product['price']);
        $compare = $activeColour['compare'] ?? $product['compare_at_price'];
        $inStock = $activeColour !== null
            ? (bool) $activeColour['in_stock']
            : ((bool) $product['is_in_stock'] && (int) $product['stock'] > 0);

        $related = $this->related($product);
        $zones = $this->deliveryZones();
        $settings = $this->storeSettings();

        $pdData = [
            'id' => (int) $product['id'],
            'name' => (string) $product['name'],
            'slug' => (string) $product['slug'],
            'currency' => $currency,
            'price' => $price,
            'compare' => $compare !== null ? (float) $compare : null,
            'stock' => (int) $product['stock'],
            'inStock' => $inStock,
            'hasVariants' => count($product['variants'] ?? []) > 0,
            'images' => $gallery,
            'colours' => $colours,
        ];

        ViewFacade::share('productMeta', [
            'title' => $product['name'].' — Easy Tech',
            'description' => mb_substr(trim(strip_tags((string) ($product['short_description'] ?: $product['description']))), 0, 155),
        ]);

        return view('storefront.product', [
            'product' => $product,
            'currency' => $currency,
            'sandboxUi' => $this->payments->sandboxEnabled(),
            'storeSettings' => $settings,
            'images' => $gallery,
            'colours' => $colours,
            'specs' => $specs,
            'reviews' => $reviews,
            'rating' => round((float) $product['rating'], 2),
            'reviewCount' => (int) $product['reviews_count'],
            'price' => $price,
            'compare' => $compare !== null ? (float) $compare : null,
            'inStock' => $inStock,
            'activeColour' => $activeColour,
            'related' => $related,
            'deliveryZones' => $zones,
            'pdData' => $pdData,
        ]);
    }

    /** @param array<string, mixed> $product */
    private function colourOption(array $product): ?array
    {
        foreach (($product['options'] ?? []) as $option) {
            $slug = strtolower((string) ($option['slug'] ?? ''));
            $name = strtolower((string) ($option['name'] ?? ''));
            $type = strtolower((string) ($option['type'] ?? ''));

            if (in_array($slug, ['color', 'colour'], true) || in_array($name, ['color', 'colour'], true) || $type === 'color') {
                return $option;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $product
     * @param  array<string, mixed>|null  $colourOption
     * @return list<array<string, mixed>>
     */
    private function colours(array $product, ?array $colourOption): array
    {
        if (! $colourOption || empty($colourOption['values'])) {
            return [];
        }

        $variants = $product['variants'] ?? [];
        $colours = [];

        foreach ($colourOption['values'] as $value) {
            $variant = null;
            foreach ($variants as $candidate) {
                foreach (($candidate['option_values'] ?? []) as $optionValue) {
                    if ((int) ($optionValue['id'] ?? 0) === (int) ($value['id'] ?? 0)) {
                        $variant = $candidate;
                        break 2;
                    }
                }
            }

            $hex = (string) ($value['hex'] ?? '');
            $compare = $variant['compare_at_price'] ?? $product['compare_at_price'];
            $variantStock = $variant !== null ? (int) ($variant['stock'] ?? 0) : null;

            $colours[] = [
                'id' => (int) ($value['id'] ?? 0),
                'name' => (string) ($value['value'] ?? ''),
                'hex' => preg_match('/^#[0-9a-fA-F]{3,8}$/', $hex) ? $hex : '#2a2a2f',
                'variantId' => $variant !== null ? (int) ($variant['id'] ?? 0) : null,
                'price' => round((float) ($variant['price'] ?? $product['price']), 2),
                'compare' => $compare !== null ? round((float) $compare, 2) : null,
                'in_stock' => $variantStock !== null ? $variantStock > 0 : ((bool) $product['is_in_stock'] && (int) $product['stock'] > 0),
            ];
        }

        return $colours;
    }

    /**
     * @param  array<string, mixed>  $product
     * @param  array<string, mixed>|null  $colourOption
     * @return list<array{url: string, alt: string, colour: string}>
     */
    private function gallery(array $product, ?array $colourOption): array
    {
        $valueToColour = [];
        foreach (($colourOption['values'] ?? []) as $value) {
            $valueToColour[(int) ($value['id'] ?? 0)] = (string) ($value['value'] ?? '');
        }

        $variantToColour = [];
        foreach (($product['variants'] ?? []) as $variant) {
            foreach (($variant['option_values'] ?? []) as $optionValue) {
                $name = $valueToColour[(int) ($optionValue['id'] ?? 0)] ?? null;
                if ($name !== null) {
                    $variantToColour[(int) ($variant['id'] ?? 0)] = $name;
                    break;
                }
            }
        }

        $images = [];
        foreach (($product['images'] ?? []) as $image) {
            $url = (string) ($image['url'] ?? '');
            if ($url === '') {
                continue;
            }
            $colour = $valueToColour[(int) ($image['colour_option_value_id'] ?? 0)]
                ?? $variantToColour[(int) ($image['product_variant_id'] ?? 0)]
                ?? '';

            $images[] = [
                'url' => $url,
                'alt' => (string) ($image['alt'] ?: $product['name']),
                'colour' => $colour,
            ];
        }

        if ($images === []) {
            $images[] = [
                'url' => (string) ($product['primary_image_url'] ?: '/assets/img/product-placeholder.svg'),
                'alt' => (string) $product['name'],
                'colour' => '',
            ];
        }

        return $images;
    }

    /**
     * @param  array<string, mixed>  $product
     * @return list<array{name: string, value: string}>
     */
    private function specs(array $product): array
    {
        return array_values(array_filter(
            $product['attributes'] ?? [],
            static fn (array $attribute): bool => trim((string) ($attribute['name'] ?? '')) !== '' && trim((string) ($attribute['value'] ?? '')) !== '',
        ));
    }

    /**
     * @param  array<string, mixed>  $product
     * @return list<array<string, mixed>>
     */
    private function related(array $product): array
    {
        $related = [];
        $seen = [(int) $product['id'] => true];

        $categoryId = (int) ($product['category']['id'] ?? 0);
        if ($categoryId > 0) {
            $rows = $this->catalog->products(['category_id' => $categoryId, 'per_page' => 6])->items();
            foreach ($rows as $row) {
                $id = (int) ($row['id'] ?? 0);
                if ($id > 0 && ! isset($seen[$id])) {
                    $related[] = $row;
                    $seen[$id] = true;
                }
                if (count($related) >= 4) {
                    break;
                }
            }
        }

        if (count($related) < 4) {
            $rows = $this->catalog->products(['sort' => 'featured', 'per_page' => 12])->items();
            foreach ($rows as $row) {
                $id = (int) ($row['id'] ?? 0);
                if ($id > 0 && ! isset($seen[$id])) {
                    $related[] = $row;
                    $seen[$id] = true;
                }
                if (count($related) >= 4) {
                    break;
                }
            }
        }

        return $related;
    }

    /** @return Collection<int, DeliveryZone> */
    private function deliveryZones(): Collection
    {
        if (! Schema::hasTable('delivery_zones')) {
            return collect();
        }

        return DeliveryZone::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /** @return array<string, string> */
    private function storeSettings(): array
    {
        return [
            'email' => (string) $this->catalog->setting('store.email', ''),
            'phone' => (string) $this->catalog->setting('store.phone', ''),
            'address' => (string) $this->catalog->setting('store.address', ''),
            'announcement' => (string) $this->catalog->setting('store.announcement', ''),
        ];
    }
}
