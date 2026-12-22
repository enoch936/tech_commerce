<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Exceptions\PaymentGatewayException;
use App\Exceptions\PaymentGatewayNotConfiguredException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Chapa hosted checkout adapter based on official Chapa API v1 documentation:
 * - POST https://api.chapa.co/v1/transaction/initialize
 * - GET  https://api.chapa.co/v1/transaction/verify/{tx_ref}
 * - POST https://api.chapa.co/v1/refund/{tx_ref}
 * - Webhook HMAC-SHA256 hex digest in x-chapa-signature / chapa-signature header
 *   computed over the raw request body using CHAPA_WEBHOOK_SECRET.
 */
final class ChapaGateway extends AbstractPaymentGateway
{
    public function key(): string
    {
        return 'chapa';
    }

    public function label(): string
    {
        return 'Chapa (Telebirr, CBE Birr & Cards)';
    }

    public function isConfigured(): bool
    {
        return $this->secretKey() !== '';
    }

    public function charge(array $payload): array
    {
        $this->requireConfigured('Chapa is not configured. Add CHAPA_SECRET_KEY in your server environment.');

        $txRef = (string) (data_get($payload, 'reference') ?: $this->reference('CHAPA'));
        $fullName = trim((string) data_get($payload, 'customer_name', 'Customer'));
        $nameParts = preg_split('/\s+/', $fullName, 2) ?: [$fullName];
        $firstName = $nameParts[0] !== '' ? $nameParts[0] : 'Customer';
        $lastName = isset($nameParts[1]) && $nameParts[1] !== '' ? $nameParts[1] : 'Customer';

        $body = array_filter([
            'amount' => number_format((float) data_get($payload, 'amount', 0), 2, '.', ''),
            'currency' => strtoupper((string) (data_get($payload, 'currency') ?: 'ETB')),
            'email' => (string) data_get($payload, 'customer_email', ''),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'phone_number' => data_get($payload, 'customer_phone') ?: null,
            'tx_ref' => $txRef,
            'callback_url' => $this->safeRedirectUrl(data_get($payload, 'callback_url') ?: route('api.webhooks.handle', ['gateway' => $this->key()])),
            'return_url' => $this->safeRedirectUrl(data_get($payload, 'return_url') ?: route('orders.track')),
            'customization' => [
                'title' => 'Easy Tech',
                'description' => 'Order '.(string) data_get($payload, 'order_number', $txRef),
            ],
        ], fn ($value): bool => $value !== null && $value !== '');

        $response = Http::baseUrl($this->baseUrl())
            ->withToken($this->secretKey())
            ->acceptJson()
            ->timeout(15)
            ->post('/v1/transaction/initialize', $body);

        if (! $response->successful()) {
            throw new PaymentGatewayException('Unable to initialise Chapa payment.');
        }

        $json = $response->json();
        $checkoutUrl = $this->safeRedirectUrl(data_get($json, 'data.checkout_url'));

        if ($checkoutUrl === null) {
            throw new PaymentGatewayException('Chapa did not return a valid hosted checkout URL.');
        }

        return [
            'success' => true,
            'status' => PaymentStatus::Pending->value,
            'reference' => $txRef,
            'gateway' => $this->key(),
            'amount' => round((float) data_get($payload, 'amount', 0), 2),
            'currency' => strtoupper((string) (data_get($payload, 'currency') ?: 'ETB')),
            'checkout_url' => $checkoutUrl,
            'message' => 'Redirect customer to Chapa hosted checkout. Order stays unpaid until verified server-to-server.',
        ];
    }

    public function verify(string $reference): array
    {
        $this->requireConfigured('Chapa is not configured. Add CHAPA_SECRET_KEY in your server environment.');

        $txRef = trim($reference);
        if ($txRef === '') {
            throw new PaymentGatewayException('Chapa transaction reference is required.');
        }

        $response = Http::baseUrl($this->baseUrl())
            ->withToken($this->secretKey())
            ->acceptJson()
            ->timeout(15)
            ->get('/v1/transaction/verify/'.rawurlencode($txRef));

        if (! $response->successful()) {
            throw new PaymentGatewayException('Unable to verify Chapa transaction.');
        }

        $json = $response->json();
        $remoteStatus = strtolower((string) data_get($json, 'data.status', ''));
        $status = match ($remoteStatus) {
            'success' => PaymentStatus::Captured,
            'failed', 'cancelled', 'canceled' => PaymentStatus::Failed,
            'refunded' => PaymentStatus::Refunded,
            default => PaymentStatus::Pending,
        };

        return [
            'success' => $status === PaymentStatus::Captured,
            'status' => $status->value,
            'reference' => (string) (data_get($json, 'data.tx_ref') ?: $txRef),
            'provider_reference' => data_get($json, 'data.reference'),
            'gateway' => $this->key(),
            'amount' => round((float) data_get($json, 'data.amount', 0), 2),
            'currency' => strtoupper((string) (data_get($json, 'data.currency') ?: 'ETB')),
            'message' => (string) (data_get($json, 'message') ?: 'Verified with Chapa.'),
        ];
    }

    public function verifyWebhook(Request $request): array
    {
        $secret = $this->webhookSecret($this->key());
        if ($secret === '') {
            throw new PaymentGatewayNotConfiguredException('Chapa webhook secret is not configured.');
        }

        $signature = trim((string) (
            $request->header('x-chapa-signature')
            ?? $request->header('chapa-signature')
            ?? ''
        ));

        if ($signature === '') {
            throw new PaymentGatewayException('Chapa webhook signature header is missing.');
        }

        // Chapa's live webhook specification sends x-chapa-signature without a timestamp header.
        // Validate timestamp freshness whenever supplied, and rely on server-to-server verify()
        // plus webhook transaction idempotency in PaymentService::handleWebhook() for replay safety.
        $timestamp = trim((string) (
            $request->header('x-chapa-timestamp')
            ?? $request->header('X-Payment-Timestamp')
            ?? ''
        ));
        if ($timestamp !== '') {
            $this->assertFreshTimestamp($timestamp);
        }

        $rawBody = $request->getContent();
        $expected = hash_hmac('sha256', $rawBody, $secret);

        if (! hash_equals($expected, $signature)) {
            throw new PaymentGatewayException('Chapa webhook signature is invalid.');
        }

        $data = json_decode($rawBody, true);
        if (! is_array($data)) {
            throw new PaymentGatewayException('Chapa webhook payload must be valid JSON.');
        }

        return [
            'reference' => (string) (data_get($data, 'tx_ref') ?: data_get($data, 'reference') ?: ''),
            'order_id' => data_get($data, 'order_id'),
            'status' => (string) (data_get($data, 'status') ?: data_get($data, 'event', '')),
            'amount' => (float) data_get($data, 'amount', 0),
            'currency' => strtoupper((string) (data_get($data, 'currency') ?: 'ETB')),
            'event' => data_get($data, 'event'),
        ];
    }

    public function refund(string $reference, float $amount, string $reason = ''): array
    {
        $this->requireConfigured('Chapa is not configured. Add CHAPA_SECRET_KEY in your server environment.');

        $txRef = trim($reference);
        if ($txRef === '') {
            throw new PaymentGatewayException('Chapa transaction reference is required for refund.');
        }

        $refundRef = $this->reference('CHRF');
        $body = array_filter([
            'amount' => $amount > 0 ? number_format($amount, 2, '.', '') : null,
            'reason' => $reason !== '' ? $reason : null,
            'reference' => $refundRef,
        ], fn ($value): bool => $value !== null);

        $response = Http::baseUrl($this->baseUrl())
            ->withToken($this->secretKey())
            ->asForm()
            ->acceptJson()
            ->timeout(15)
            ->post('/v1/refund/'.rawurlencode($txRef), $body);

        if (! $response->successful()) {
            throw new PaymentGatewayException('Chapa refund request failed.');
        }

        $json = $response->json();

        return [
            'success' => strtolower((string) data_get($json, 'status', '')) === 'success',
            'status' => PaymentStatus::Refunded->value,
            'reference' => (string) (data_get($json, 'data.ref_id') ?: $refundRef),
            'original_reference' => $txRef,
            'amount' => round($amount, 2),
        ];
    }

    private function baseUrl(): string
    {
        $url = config('services.payments.gateways.chapa.base_url', 'https://api.chapa.co');

        return is_string($url) && $url !== '' ? rtrim($url, '/') : 'https://api.chapa.co';
    }

    private function secretKey(): string
    {
        $secret = config('services.payments.gateways.chapa.secret');

        return is_string($secret) ? trim($secret) : '';
    }
}
