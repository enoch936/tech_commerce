<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use Illuminate\Http\Request;

final class SandboxGateway extends AbstractPaymentGateway
{
    public function charge(array $payload): array
    {
        $failed = (bool) data_get($payload, 'simulate_failure', false);
        $reference = (string) (data_get($payload, 'reference') ?: $this->reference('SANDBOX'));

        return [
            'success' => ! $failed,
            'status' => $failed ? PaymentStatus::Failed->value : PaymentStatus::Captured->value,
            'reference' => $reference,
            'gateway' => 'sandbox',
            'amount' => (float) data_get($payload, 'amount', 0),
            'currency' => (string) (data_get($payload, 'currency') ?: 'ETB'),
            'message' => $failed ? 'Simulated payment failure.' : 'Sandbox payment captured.',
        ];
    }

    public function verifyWebhook(Request $request): array
    {
        return $this->webhookData($this->signedPayload($request, 'sandbox'));
    }

    public function refund(string $reference, float $amount): array
    {
        return [
            'success' => true,
            'status' => PaymentStatus::Refunded->value,
            'reference' => $this->reference('SBRF'),
            'original_reference' => $reference,
            'amount' => $amount,
        ];
    }
}
