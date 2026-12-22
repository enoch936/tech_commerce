<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\RejectsUnknownFields;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStoreSettingRequest extends FormRequest
{
    use RejectsUnknownFields;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'settings' => ['sometimes', 'array'],
            'settings.*' => ['nullable', 'string', 'max:5000'],
            'is_public' => ['nullable', 'array'],
            'is_public.*' => ['boolean'],
        ];
    }
}
