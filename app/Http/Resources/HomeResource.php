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
            'sections' => data_get($this, 'sections', []),
            'banners' => data_get($this, 'banners', []),
            'featured_products' => data_get($this, 'featured_products', []),
            'categories' => data_get($this, 'categories', []),
            'content' => data_get($this, 'content', []),
        ];
    }
}
