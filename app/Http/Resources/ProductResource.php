<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => data_get($this, 'id'),
            'name' => data_get($this, 'name'),
            'slug' => data_get($this, 'slug'),
            'description' => data_get($this, 'description'),
            'short_description' => data_get($this, 'short_description'),
            'price' => data_get($this, 'price'),
            'compare_at_price' => data_get($this, 'compare_at_price'),
            'currency' => data_get($this, 'currency'),
            'badge' => data_get($this, 'badge'),
            'sku' => data_get($this, 'sku'),
            'primary_image_url' => data_get($this, 'primary_image_url'),
            'rating' => data_get($this, 'rating'),
            'reviews_count' => data_get($this, 'reviews_count'),
            'stock' => data_get($this, 'stock'),
            'is_in_stock' => data_get($this, 'is_in_stock'),
            'is_featured' => data_get($this, 'is_featured'),
            'category' => data_get($this, 'category'),
            'brand' => data_get($this, 'brand'),
            'images' => data_get($this, 'images', []),
            'options' => data_get($this, 'options', []),
            'variants' => data_get($this, 'variants', []),
            'reviews' => data_get($this, 'reviews', []),
            'attributes' => data_get($this, 'attributes', []),
        ];
    }
}
