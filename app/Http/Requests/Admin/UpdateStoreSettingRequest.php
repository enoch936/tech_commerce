<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStoreSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'settings' => ['sometimes', 'array'],
            'settings.*' => ['nullable', 'string'],
            'is_public' => ['nullable', 'array'],
            'is_public.*' => ['boolean'],
        ];
    }
}
