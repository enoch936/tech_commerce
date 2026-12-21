<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\Concerns\RejectsUnknownFields;
use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    use RejectsUnknownFields;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'shipping_method' => ['nullable', 'string', 'in:standard,express,pickup'],
            'payment_method' => ['nullable', 'string', 'in:sandbox,chapa,telebirr,cbebirr,card,cod'],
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
            'paid_at' => ['prohibited'],
            'user_id' => ['prohibited'],
            'role' => ['prohibited'],
            'is_admin' => ['prohibited'],
        ];
    }
}
