<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInventoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'quantities' => ['required', 'array'],
            'quantities.*' => ['numeric', 'min:0'],
            'reserved' => ['nullable', 'array'],
            'reserved.*' => ['numeric', 'min:0'],
            'product_id' => ['nullable', 'integer'],
            'quantity' => ['nullable', 'numeric', 'min:0'],
            'low_stock_threshold' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
