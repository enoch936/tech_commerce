<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use Illuminate\Http\Request;

final class CbeBirrGateway extends AbstractPaymentGateway
{
    public function charge(array $payload): array
    {
        return [
            'success' => true,
            'status' => PaymentStatus::Authorized->value,
            'reference' => (string) (data_get($payload, 'reference') ?: $this->reference('CBE')),
            'gateway' => 'cbebirr',
            'amount' => (float) data_get($payload, 'amount', 0),
            'currency' => (string) (data_get($payload, 'currency') ?: 'ETB'),
            'message' => 'Waiting for CBE Birr approval.',
        ];
    }

    public function verifyWebhook(Request $request): array
    {
        return $this->webhookData($this->signedPayload($request, 'cbebirr'));
    }

    public function refund(string $reference, float $amount): array
    {
        return [
            'success' => true,
            'status' => PaymentStatus::Refunded->value,
            'reference' => $this->reference('CBRF'),
            'original_reference' => $reference,
            'amount' => $amount,
        ];
    }
}
