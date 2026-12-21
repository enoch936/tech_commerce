<?php

namespace App\Services;

use App\Models\Storefront\HomeModel;
use App\Repositories\CatalogRepository;

class StorefrontService
{
    public function __construct(
        private readonly CatalogRepository $catalog,
        private readonly CatalogService $catalogService,
    ) {
    }

    public function home(): array
    {
        $settings = [];

        foreach ($this->catalog->settings() as $setting) {
            $settings[(string) data_get($setting, 'key', '')] = data_get($setting, 'value');
        }

        return [
            'settings' => $settings,
            'sections' => $this->catalog->sections()->map(fn ($section): array => [
                'id' => (int) data_get($section, 'id', 0),
                'key' => data_get($section, 'key'),
                'title' => data_get($section, 'title'),
                'body' => data_get($section, 'body'),
                'position' => (int) data_get($section, 'position', 0),
            ])->all(),
            'banners' => $this->catalog->banners()->map(fn ($banner): array => [
                'id' => (int) data_get($banner, 'id', 0),
                'title' => data_get($banner, 'title'),
                'subtitle' => data_get($banner, 'subtitle'),
                'image' => data_get($banner, 'image') ?: data_get($banner, 'path'),
                'link' => data_get($banner, 'link'),
                'position' => (int) data_get($banner, 'position', 0),
            ])->all(),
            'featured_products' => $this->catalog->featuredProducts(8)
                ->map(fn ($product): array => [
                    'id' => (int) data_get($product, 'id', 0),
                    'name' => (string) data_get($product, 'name', ''),
                    'slug' => (string) data_get($product, 'slug', ''),
                    'price' => round((float) data_get($product, 'price', 0), 2),
                    'image' => data_get($product, 'image'),
                ])
                ->all(),
            'categories' => $this->catalogService->categories(),
            'content' => (new HomeModel())->home(),
        ];
    }
}
