<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => data_get($this, 'id'),
            'order_number' => data_get($this, 'order_number'),
            'status' => data_get($this, 'status'),
            'status_label' => data_get($this, 'status_label'),
            'status_color' => data_get($this, 'status_color'),
            'item_count' => data_get($this, 'item_count'),
            'subtotal' => data_get($this, 'subtotal'),
            'discount' => data_get($this, 'discount'),
            'tax' => data_get($this, 'tax'),
            'shipping' => data_get($this, 'shipping'),
            'total' => data_get($this, 'total'),
            'currency' => data_get($this, 'currency'),
            'customer' => data_get($this, 'customer'),
            'notes' => data_get($this, 'notes'),
            'created_at' => data_get($this, 'created_at'),
            'items' => data_get($this, 'items', []),
            'payment' => data_get($this, 'payment'),
            'history' => data_get($this, 'history', []),
        ];
    }
}
