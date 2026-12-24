<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Storefront\HomeModel;
use App\Repositories\CatalogRepository;
use App\Support\CatalogCache;

class StorefrontService
{
    public function __construct(
        private readonly CatalogRepository $catalog,
        private readonly CatalogService $catalogService,
    ) {}

    public function home(): array
    {
        $payload = CatalogCache::remember('storefront_home_v2', function (): array {
            $settings = [];

            foreach ($this->catalog->settings() as $setting) {
                $settings[(string) data_get($setting, 'key', '')] = data_get($setting, 'value');
            }

            $homeModel = (new HomeModel)->home();
            $homepageSections = $this->catalog->sections();
            $heroSection = $homepageSections->firstWhere('key', 'hero');
            if ($heroSection) {
                $heroContent = data_get($heroSection, 'content');
                if (is_array($heroContent)) {
                    $homeModel['content']['hero'] = array_merge(
                        $homeModel['content']['hero'] ?? [],
                        $heroContent,
                    );
                }
            }
            $products = $this->catalog->products(['sort' => 'featured'], 100)
                ->getCollection()
                ->map(fn (Product $product): array => $this->catalogService->presentProduct($product))
                ->values()
                ->all();

            $homeIdMap = [];
            foreach (Product::query()->where('is_active', 1)->get(['id', 'meta']) as $row) {
                $meta = data_get($row, 'meta');
                if (is_array($meta) && isset($meta['home_id'])) {
                    $homeIdMap[(int) $meta['home_id']] = (int) data_get($row, 'id', 0);
                }
            }

            $productsById = collect($products)->keyBy('id');
            $fleet = collect($homeModel['fleet'] ?? [])->map(function (array $item) use ($homeIdMap, $products, $productsById): array {
                $homePid = (int) ($item['pid'] ?? 0);
                $realId = $homeIdMap[$homePid] ?? ($products[0]['id'] ?? $homePid);
                $product = $productsById->get($realId);
                $merged = array_merge($item, ['pid' => $realId]);

                if (is_array($product)) {
                    $merged['img'] = data_get($product, 'primary_image_url') ?: '/assets/img/product-placeholder.svg';
                    $merged['slug'] = (string) data_get($product, 'slug', '');
                    $merged['name'] = (string) data_get($product, 'name', '');
                    $merged['specs'] = array_slice((array) data_get($product, 'attributes', []), 0, 4);
                }

                return $merged;
            })->values()->all();

            return [
                'settings' => $settings,
                'currency' => $this->catalogService->currency(),
                'sections' => $this->catalog->sections()->map(fn ($section): array => [
                    'id' => (int) data_get($section, 'id', 0),
                    'key' => data_get($section, 'key'),
                    'title' => data_get($section, 'title'),
                    'subtitle' => data_get($section, 'subtitle'),
                    'content' => data_get($section, 'content'),
                    'sort_order' => (int) data_get($section, 'sort_order', 0),
                ])->all(),
                'banners' => $this->catalog->banners()->map(fn ($banner): array => [
                    'id' => (int) data_get($banner, 'id', 0),
                    'title' => data_get($banner, 'title'),
                    'subtitle' => data_get($banner, 'subtitle'),
                    'image_url' => data_get($banner, 'image_url'),
                    'mobile_image_url' => data_get($banner, 'mobile_image_url'),
                    'link_url' => data_get($banner, 'link_url'),
                    'button_text' => data_get($banner, 'button_text'),
                    'sort_order' => (int) data_get($banner, 'sort_order', 0),
                ])->all(),
                'featured_products' => $this->catalog->featuredProducts(8)
                    ->map(fn (Product $product): array => $this->catalogService->presentProduct($product))
                    ->all(),
                'products' => $products,
                'fleet' => $fleet,
                'categories' => $this->catalogService->categories(),
                'content' => $homeModel['content'] ?? [],
            ];
        });

        $payload['sandbox_ui'] = app(\App\Services\Payments\PaymentGatewayManager::class)->sandboxEnabled();

        return $payload;
    }
}
