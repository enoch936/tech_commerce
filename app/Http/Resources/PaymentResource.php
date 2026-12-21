<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => data_get($this, 'id'),
            'order_id' => data_get($this, 'order_id'),
            'gateway' => data_get($this, 'gateway'),
            'reference' => data_get($this, 'reference'),
            'status' => data_get($this, 'status'),
            'status_label' => data_get($this, 'status_label'),
            'status_color' => data_get($this, 'status_color'),
            'amount' => data_get($this, 'amount'),
            'currency' => data_get($this, 'currency'),
            'checkout_url' => data_get($this, 'checkout_url'),
            'message' => data_get($this, 'message'),
            'paid_at' => data_get($this, 'paid_at'),
            'created_at' => data_get($this, 'created_at'),
            'duplicate' => data_get($this, 'duplicate', false),
            'transactions' => data_get($this, 'transactions', []),
            'refunds' => data_get($this, 'refunds', []),
        ];
    }
}
