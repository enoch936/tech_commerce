<?php

namespace App\Services\Payments;

use App\Exceptions\PaymentGatewayException;
use App\Exceptions\PaymentGatewayNotConfiguredException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

abstract class AbstractPaymentGateway implements PaymentGateway
{
    public const WEBHOOK_TOLERANCE_SECONDS = 300;

    protected function requireConfigured(string $message): void
    {
        if (! $this->isConfigured()) {
            throw new PaymentGatewayNotConfiguredException($message);
        }
    }

    protected function signedPayload(Request $request, string $key): array
    {
        $secret = $this->webhookSecret($key);

        if ($secret === '') {
            throw new PaymentGatewayNotConfiguredException("Webhook secret for [{$key}] is not configured.");
        }

        $signature = $this->signature($request, $key);

        if ($signature === '') {
            throw new PaymentGatewayException('Webhook signature is missing.');
        }

        $timestamp = $this->timestamp($request, $key);
        $this->assertFreshTimestamp($timestamp);

        $body = $request->getContent();
        $expected = hash_hmac('sha256', $timestamp.'.'.$body, $secret);

        if (! hash_equals($expected, $signature)) {
            throw new PaymentGatewayException('Webhook signature is invalid.');
        }

        $data = json_decode($body, true);

        if (! is_array($data)) {
            throw new PaymentGatewayException('Webhook payload must be valid JSON.');
        }

        return $data;
    }

    protected function assertFreshTimestamp(string $timestamp): void
    {
        if ($timestamp === '' || ! ctype_digit($timestamp)) {
            throw new PaymentGatewayException('Webhook timestamp is missing or invalid.');
        }

        if (abs(time() - (int) $timestamp) > self::WEBHOOK_TOLERANCE_SECONDS) {
            throw new PaymentGatewayException('Webhook timestamp is outside the allowed window.');
        }
    }

    protected function webhookData(array $payload): array
    {
        return [
            'reference' => (string) (data_get($payload, 'reference') ?: data_get($payload, 'tx_ref') ?: ''),
            'order_id' => data_get($payload, 'order_id'),
            'status' => (string) (data_get($payload, 'status') ?: data_get($payload, 'result', '')),
            'amount' => (float) data_get($payload, 'amount', 0),
            'currency' => strtoupper((string) (data_get($payload, 'currency') ?: 'ETB')),
            'event' => data_get($payload, 'event'),
        ];
    }

    protected function reference(string $prefix): string
    {
        return strtoupper($prefix).'-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(6)));
    }

    protected function webhookSecret(string $key): string
    {
        $secret = config("services.payments.gateways.{$key}.webhook_secret")
            ?? config('services.payments.webhook_secret', '');

        return is_string($secret) ? trim($secret) : '';
    }

    protected function safeRedirectUrl(mixed $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '' || ! filter_var($trimmed, FILTER_VALIDATE_URL)) {
            return null;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));

        if ($scheme === 'https') {
            return $trimmed;
        }

        if (! app()->isProduction() && $scheme === 'http') {
            return $trimmed;
        }

        return null;
    }

    private function timestamp(Request $request, string $key): string
    {
        $headers = [
            'X-Payment-Timestamp',
            'X-Gateway-Timestamp',
            'X-Timestamp',
            'X-'.Str::studly($key).'-Timestamp',
        ];

        foreach ($headers as $header) {
            $value = $request->header($header);
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return '';
    }

    private function signature(Request $request, string $key): string
    {
        $headers = [
            'X-Payment-Signature',
            'X-Signature',
            'X-Gateway-Signature',
            'X-'.Str::studly($key).'-Signature',
            'X-'.strtoupper($key).'-SIGNATURE',
        ];

        foreach ($headers as $header) {
            $value = $request->header($header);

            if (is_string($value) && trim($value) !== '') {
                $trimmed = trim($value);

                return str_starts_with($trimmed, 'sha256=') ? substr($trimmed, 7) : $trimmed;
            }
        }

        return '';
    }
}
