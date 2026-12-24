<?php

namespace App\Presenters\Storefront;

use App\Models\Storefront\HomeModel;
use App\Services\CatalogService;

class HomePresenter
{
    public function __construct(
        private readonly HomeModel $model,
        private readonly CatalogService $catalog,
    ) {}

    public function present(): array
    {
        $data = $this->model->home();
        $currency = $this->catalog->currency();
        $sandboxUi = (bool) (config('services.payments.sandbox_ui') && ! app()->isProduction());

        return [
            'data' => $data,
            'currency' => $currency,
            'sandboxUi' => $sandboxUi,
            'storeSettings' => [
                'email' => $this->catalog->setting('store.email', ''),
                'phone' => $this->catalog->setting('store.phone', ''),
                'address' => $this->catalog->setting('store.address', ''),
                'announcement' => $this->catalog->setting('store.announcement', ''),
            ],
            'hero' => $data['content']['hero'],
            'fleet' => $data['content']['fleet'],
            'fleetItems' => $data['fleet'],
            'story' => $data['content']['story'],
            'shop' => $data['content']['shop'],
            'services' => $data['content']['services'],
            'cta' => $data['content']['cta'],
            'categories' => $data['categories'],
            'products' => $data['products'],
        ];
    }
}
