<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\Concerns\RejectsUnknownFields;
use Illuminate\Foundation\Http\FormRequest;

class QuoteCheckoutRequest extends FormRequest
{
    use RejectsUnknownFields;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'items' => ['nullable', 'array', 'max:100'],
            'items.*.product_id' => ['required_with:items', 'integer', 'exists:products,id'],
            'items.*.product_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1', 'max:99'],
            'items.*.price' => ['prohibited'],
            'items.*.unit_price' => ['prohibited'],
            'items.*.total' => ['prohibited'],
            'cart_id' => ['prohibited'],
            'price' => ['prohibited'],
            'unit_price' => ['prohibited'],
            'subtotal' => ['prohibited'],
            'discount_total' => ['prohibited'],
            'tax_total' => ['prohibited'],
            'shipping_total' => ['prohibited'],
            'grand_total' => ['prohibited'],
            'total' => ['prohibited'],
            'currency' => ['prohibited'],
            'status' => ['prohibited'],
            'payment_status' => ['prohibited'],
            'user_id' => ['prohibited'],
        ];
    }
}
