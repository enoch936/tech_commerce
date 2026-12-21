<?php

namespace App\Http\Requests\Api;

use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConfirmPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'gateway' => ['required', 'string', Rule::in(app(PaymentGatewayManager::class)->keys())],
            'reference' => ['nullable', 'string', 'max:191'],
            'token' => ['nullable', 'string', 'max:255'],
            'return_url' => ['nullable', 'url', 'max:500'],
            'simulate_failure' => ['nullable', 'boolean'],
            'card_number' => ['prohibited'],
            'card' => ['prohibited'],
            'cvv' => ['prohibited'],
            'cvc' => ['prohibited'],
            'pan' => ['prohibited'],
            'expiry' => ['prohibited'],
            'expiration' => ['prohibited'],
        ];
    }
}
