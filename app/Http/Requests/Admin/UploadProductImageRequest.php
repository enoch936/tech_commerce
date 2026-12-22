<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\RejectsUnknownFields;
use App\Rules\SafeUrl;
use Illuminate\Foundation\Http\FormRequest;

class UploadProductImageRequest extends FormRequest
{
    use RejectsUnknownFields;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'image_url' => ['nullable', 'string', 'max:2048', new SafeUrl(false)],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'product_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'colour_option_value_id' => ['nullable', 'integer', 'exists:product_option_values,id'],
        ];
    }
}
