<?php

namespace App\Services\Payments;

use App\Exceptions\PaymentGatewayException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

abstract class AbstractPaymentGateway implements PaymentGateway
{
    protected function signedPayload(Request $request, string $key): array
    {
        $secret = $this->secret($key);

        if ($secret === '') {
            throw new PaymentGatewayException('Webhook secret is not configured.');
        }

        $signature = $this->signature($request, $key);

        if ($signature === '') {
            throw new PaymentGatewayException('Webhook signature is missing.');
        }

        $timestamp = (string) ($request->header('X-Payment-Timestamp') ?? '');
        $body = $request->getContent();
        $expected = hash_hmac('sha256', $timestamp.'.'.$body, $secret);

        if (! hash_equals($expected, $signature)) {
            throw new PaymentGatewayException('Webhook signature is invalid.');
        }

        $data = json_decode($body, true);

        return is_array($data) ? $data : $request->all();
    }

    protected function webhookData(array $payload): array
    {
        return [
            'reference' => (string) data_get($payload, 'reference', ''),
            'order_id' => data_get($payload, 'order_id'),
            'status' => (string) (data_get($payload, 'status') ?: data_get($payload, 'result', '')),
            'amount' => (float) data_get($payload, 'amount', 0),
            'currency' => (string) (data_get($payload, 'currency') ?: 'ETB'),
            'event' => data_get($payload, 'event'),
        ];
    }

    protected function reference(string $prefix): string
    {
        return strtoupper($prefix).'-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(6)));
    }

    private function secret(string $key): string
    {
        $secret = config("services.payments.gateways.{$key}.webhook_secret")
            ?? env(strtoupper($key).'_WEBHOOK_SECRET')
            ?? env('PAYMENT_WEBHOOK_SECRET', '');

        return is_string($secret) ? $secret : '';
    }

    private function signature(Request $request, string $key): string
    {
        $headers = [
            'X-Payment-Signature',
            'X-Signature',
            'X-'.Str::studly($key).'-Signature',
            'X-'.strtoupper($key).'-SIGNATURE',
        ];

        foreach ($headers as $header) {
            $value = $request->header($header);

            if (is_string($value) && $value !== '') {
                return str_starts_with($value, 'sha256=') ? substr($value, 7) : $value;
            }
        }

        return '';
    }
}
