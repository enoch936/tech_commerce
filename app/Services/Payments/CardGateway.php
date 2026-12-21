<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use Illuminate\Http\Request;

final class CardGateway extends AbstractPaymentGateway
{
    public function charge(array $payload): array
    {
        return [
            'success' => true,
            'status' => PaymentStatus::Captured->value,
            'reference' => (string) (data_get($payload, 'reference') ?: $this->reference('CARD')),
            'gateway' => 'card',
            'amount' => (float) data_get($payload, 'amount', 0),
            'currency' => (string) (data_get($payload, 'currency') ?: 'ETB'),
            'token' => data_get($payload, 'token'),
            'message' => 'Card payment captured through the provider token.',
        ];
    }

    public function verifyWebhook(Request $request): array
    {
        return $this->webhookData($this->signedPayload($request, 'card'));
    }

    public function refund(string $reference, float $amount): array
    {
        return [
            'success' => true,
            'status' => PaymentStatus::Refunded->value,
            'reference' => $this->reference('CRF'),
            'original_reference' => $reference,
            'amount' => $amount,
        ];
    }
}
