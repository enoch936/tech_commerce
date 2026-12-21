<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HomeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'settings' => data_get($this, 'settings', []),
            'currency' => data_get($this, 'currency', 'ETB'),
            'sandbox_ui' => (bool) data_get($this, 'sandbox_ui', false),
            'sections' => data_get($this, 'sections', []),
            'banners' => data_get($this, 'banners', []),
            'featured_products' => data_get($this, 'featured_products', []),
            'products' => data_get($this, 'products', []),
            'fleet' => data_get($this, 'fleet', []),
            'categories' => data_get($this, 'categories', []),
            'content' => data_get($this, 'content', []),
        ];
    }
}
