<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Exceptions\PaymentGatewayException;
use App\Exceptions\PaymentGatewayNotConfiguredException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Hosted card checkout adapter via Stripe Checkout Sessions API.
 * Never collects, stores, or logs raw card numbers, expiry, or CVV on Easy Tech.
 * - POST https://api.stripe.com/v1/checkout/sessions
 * - GET  https://api.stripe.com/v1/checkout/sessions/{id}
 * - POST https://api.stripe.com/v1/refunds
 * - Webhook header: Stripe-Signature (t=<unix>,v1=<hmac_sha256(t + "." + rawBody, webhookSecret)>)
 */
final class CardGateway extends AbstractPaymentGateway
{
    public function key(): string
    {
        return 'card';
    }

    public function label(): string
    {
        return 'Card (Hosted Checkout)';
    }

    public function isConfigured(): bool
    {
        return $this->secretKey() !== '';
    }

    public function charge(array $payload): array
    {
        $this->requireConfigured('Hosted card payments are not configured. Set STRIPE_SECRET_KEY (or use Chapa for local cards).');

        $amountCents = (int) round(((float) data_get($payload, 'amount', 0)) * 100);
        if ($amountCents <= 0) {
            throw new PaymentGatewayException('Payment amount must be greater than zero.');
        }

        $currency = strtolower((string) (data_get($payload, 'currency') ?: 'ETB'));
        $orderNumber = (string) data_get($payload, 'order_number', 'order');
        $returnUrl = $this->safeRedirectUrl(data_get($payload, 'return_url') ?: route('orders.track'));

        $response = Http::baseUrl('https://api.stripe.com')
            ->withToken($this->secretKey())
            ->asForm()
            ->acceptJson()
            ->timeout(15)
            ->post('/v1/checkout/sessions', [
                'mode' => 'payment',
                'payment_method_types[0]' => 'card',
                'customer_email' => (string) data_get($payload, 'customer_email', ''),
                'client_reference_id' => (string) data_get($payload, 'order_id', ''),
                'line_items[0][price_data][currency]' => $currency,
                'line_items[0][price_data][unit_amount]' => $amountCents,
                'line_items[0][price_data][product_data][name]' => 'Easy Tech Order '.$orderNumber,
                'line_items[0][quantity]' => 1,
                'metadata[order_id]' => (string) data_get($payload, 'order_id', ''),
                'metadata[order_number]' => $orderNumber,
                'success_url' => $returnUrl,
                'cancel_url' => $returnUrl,
            ]);

        if (! $response->successful()) {
            throw new PaymentGatewayException('Unable to initialise hosted card checkout.');
        }

        $json = $response->json();
        $sessionId = (string) data_get($json, 'id', '');
        $checkoutUrl = $this->safeRedirectUrl(data_get($json, 'url'));

        if ($sessionId === '' || $checkoutUrl === null) {
            throw new PaymentGatewayException('Card provider did not return a valid hosted checkout session.');
        }

        return [
            'success' => true,
            'status' => PaymentStatus::Pending->value,
            'reference' => $sessionId,
            'gateway' => $this->key(),
            'amount' => round((float) data_get($payload, 'amount', 0), 2),
            'currency' => strtoupper($currency),
            'checkout_url' => $checkoutUrl,
            'message' => 'Redirect customer to hosted card checkout. Order stays unpaid until verified server-to-server.',
        ];
    }

    public function verify(string $reference): array
    {
        $this->requireConfigured('Hosted card payments are not configured.');

        $sessionId = trim($reference);
        if ($sessionId === '') {
            throw new PaymentGatewayException('Checkout session reference is required.');
        }

        $response = Http::baseUrl('https://api.stripe.com')
            ->withToken($this->secretKey())
            ->acceptJson()
            ->timeout(15)
            ->get('/v1/checkout/sessions/'.rawurlencode($sessionId));

        if (! $response->successful()) {
            throw new PaymentGatewayException('Unable to verify card checkout session.');
        }

        $json = $response->json();
        $paymentStatus = strtolower((string) data_get($json, 'payment_status', ''));
        $sessionStatus = strtolower((string) data_get($json, 'status', ''));
        $status = match (true) {
            $paymentStatus === 'paid' => PaymentStatus::Captured,
            $sessionStatus === 'expired' => PaymentStatus::Failed,
            default => PaymentStatus::Pending,
        };

        return [
            'success' => $status === PaymentStatus::Captured,
            'status' => $status->value,
            'reference' => (string) (data_get($json, 'id') ?: $sessionId),
            'provider_reference' => data_get($json, 'payment_intent'),
            'gateway' => $this->key(),
            'amount' => round(((int) data_get($json, 'amount_total', 0)) / 100, 2),
            'currency' => strtoupper((string) (data_get($json, 'currency') ?: 'ETB')),
            'message' => 'Verified with Stripe Checkout.',
        ];
    }

    public function verifyWebhook(Request $request): array
    {
        $secret = $this->webhookSecret($this->key());
        if ($secret === '') {
            throw new PaymentGatewayNotConfiguredException('Card webhook secret is not configured.');
        }

        $header = trim((string) $request->header('Stripe-Signature', ''));
        if ($header === '') {
            throw new PaymentGatewayException('Stripe-Signature header is missing.');
        }

        $timestamp = '';
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            $kv = explode('=', trim($part), 2);
            if (count($kv) !== 2) {
                continue;
            }
            if ($kv[0] === 't') {
                $timestamp = $kv[1];
            } elseif ($kv[0] === 'v1') {
                $signatures[] = $kv[1];
            }
        }

        $this->assertFreshTimestamp($timestamp);

        if ($signatures === []) {
            throw new PaymentGatewayException('Stripe webhook v1 signature is missing.');
        }

        $rawBody = $request->getContent();
        $expected = hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret);
        $matched = false;

        foreach ($signatures as $candidate) {
            if (hash_equals($expected, $candidate)) {
                $matched = true;
                break;
            }
        }

        if (! $matched) {
            throw new PaymentGatewayException('Stripe webhook signature is invalid.');
        }

        $event = json_decode($rawBody, true);
        if (! is_array($event)) {
            throw new PaymentGatewayException('Stripe webhook payload must be valid JSON.');
        }

        $object = (array) data_get($event, 'data.object', []);
        $eventType = (string) data_get($event, 'type', '');
        $status = match ($eventType) {
            'checkout.session.completed' => strtolower((string) data_get($object, 'payment_status', '')) === 'paid' ? 'captured' : 'pending',
            'checkout.session.async_payment_succeeded' => 'captured',
            'checkout.session.expired', 'checkout.session.async_payment_failed' => 'failed',
            'charge.refunded' => 'refunded',
            default => (string) data_get($object, 'payment_status', 'pending'),
        };

        return [
            'reference' => (string) (data_get($object, 'id') ?: ''),
            'order_id' => data_get($object, 'metadata.order_id') ?: data_get($object, 'client_reference_id'),
            'status' => $status,
            'amount' => round(((int) data_get($object, 'amount_total', data_get($object, 'amount_refunded', 0))) / 100, 2),
            'currency' => strtoupper((string) (data_get($object, 'currency') ?: 'ETB')),
            'event' => $eventType,
            'event_id' => (string) data_get($event, 'id', ''),
        ];
    }

    public function refund(string $reference, float $amount, string $reason = ''): array
    {
        $this->requireConfigured('Hosted card refunds are not configured.');

        $verification = $this->verify($reference);
        $paymentIntent = (string) ($verification['provider_reference'] ?? '');

        if ($paymentIntent === '') {
            throw new PaymentGatewayException('Cannot refund card payment without a payment_intent reference.');
        }

        $body = ['payment_intent' => $paymentIntent];
        if ($amount > 0) {
            $body['amount'] = (int) round($amount * 100);
        }

        $response = Http::baseUrl('https://api.stripe.com')
            ->withToken($this->secretKey())
            ->asForm()
            ->acceptJson()
            ->timeout(15)
            ->post('/v1/refunds', $body);

        if (! $response->successful()) {
            throw new PaymentGatewayException('Card provider refund failed.');
        }

        $json = $response->json();

        return [
            'success' => in_array(strtolower((string) data_get($json, 'status', '')), ['succeeded', 'pending'], true),
            'status' => PaymentStatus::Refunded->value,
            'reference' => (string) (data_get($json, 'id') ?: $this->reference('CRF')),
            'original_reference' => $reference,
            'amount' => round($amount, 2),
            'reason' => $reason,
        ];
    }

    private function secretKey(): string
    {
        $secret = config('services.payments.gateways.card.secret');

        return is_string($secret) ? trim($secret) : '';
    }
}
