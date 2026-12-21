<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Exceptions\PaymentGatewayException;
use Illuminate\Http\Request;

final class SandboxGateway extends AbstractPaymentGateway
{
    public function key(): string
    {
        return 'sandbox';
    }

    public function label(): string
    {
        return 'Sandbox Test';
    }

    public function isConfigured(): bool
    {
        return ! app()->isProduction() && (bool) config('services.payments.sandbox_ui', false);
    }

    public function charge(array $payload): array
    {
        $this->requireConfigured('Sandbox payments are disabled in production.');

        $failed = (bool) data_get($payload, 'simulate_failure', false);
        $reference = (string) (data_get($payload, 'reference') ?: $this->reference('SANDBOX'));

        return [
            'success' => ! $failed,
            'status' => $failed ? PaymentStatus::Failed->value : PaymentStatus::Captured->value,
            'reference' => $reference,
            'gateway' => $this->key(),
            'amount' => round((float) data_get($payload, 'amount', 0), 2),
            'currency' => strtoupper((string) (data_get($payload, 'currency') ?: 'ETB')),
            'checkout_url' => null,
            'message' => $failed ? 'Simulated payment failure.' : 'Sandbox payment captured.',
        ];
    }

    public function verify(string $reference): array
    {
        $this->requireConfigured('Sandbox payments are disabled in production.');

        if (trim($reference) === '') {
            throw new PaymentGatewayException('Payment reference is required.');
        }

        return [
            'success' => true,
            'status' => PaymentStatus::Captured->value,
            'reference' => $reference,
            'gateway' => $this->key(),
            'message' => 'Sandbox verification is only available outside production.',
        ];
    }

    public function verifyWebhook(Request $request): array
    {
        if (app()->isProduction()) {
            throw new PaymentGatewayException('Sandbox webhooks are disabled in production.');
        }

        return $this->webhookData($this->signedPayload($request, $this->key()));
    }

    public function refund(string $reference, float $amount, string $reason = ''): array
    {
        $this->requireConfigured('Sandbox refunds are disabled in production.');

        return [
            'success' => true,
            'status' => PaymentStatus::Refunded->value,
            'reference' => $this->reference('SBRF'),
            'original_reference' => $reference,
            'amount' => round($amount, 2),
            'reason' => $reason,
        ];
    }
}
