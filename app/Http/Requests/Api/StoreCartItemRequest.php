<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\Concerns\RejectsUnknownFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCartItemRequest extends FormRequest
{
    use RejectsUnknownFields;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'product_variant_id' => [
                'nullable',
                'integer',
                Rule::exists('product_variants', 'id')->where(function ($query): void {
                    $query->where('product_id', $this->input('product_id'));
                }),
            ],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'price' => ['prohibited'],
            'unit_price' => ['prohibited'],
            'total' => ['prohibited'],
        ];
    }
}
