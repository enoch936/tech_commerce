<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => data_get($this, 'id'),
            'guest_token' => data_get($this, 'guest_token'),
            'item_count' => data_get($this, 'item_count'),
            'subtotal' => data_get($this, 'subtotal'),
            'discount' => data_get($this, 'discount'),
            'tax' => data_get($this, 'tax'),
            'shipping' => data_get($this, 'shipping'),
            'total' => data_get($this, 'total'),
            'currency' => data_get($this, 'currency'),
            'items' => collect(data_get($this, 'items', []))->map(fn ($item): array => [
                'id' => data_get($item, 'id'),
                'product_id' => data_get($item, 'product_id'),
                'product_name' => data_get($item, 'product_name'),
                'product_slug' => data_get($item, 'product_slug'),
                'image' => data_get($item, 'image'),
                'product_variant_id' => data_get($item, 'product_variant_id'),
                'variant_name' => data_get($item, 'variant_name'),
                'sku' => data_get($item, 'sku'),
                'quantity' => data_get($item, 'quantity'),
                'unit_price' => data_get($item, 'unit_price'),
                'line_total' => data_get($item, 'line_total'),
                'available' => data_get($item, 'available'),
            ])->values()->all(),
        ];
    }
}
