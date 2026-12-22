<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\PaymentConfirmed;
use App\Exceptions\PaymentAmountMismatchException;
use App\Exceptions\PaymentException;
use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentService
{
    private const REDACTED_KEYS = [
        'secret',
        'token',
        'password',
        'authorization',
        'card_number',
        'card',
        'cvv',
        'cvc',
        'pan',
        'private_key',
        'api_key',
    ];

    public function __construct(
        private readonly PaymentRepository $payments,
        private readonly OrderRepository $orders,
        private readonly OrderService $orderService,
        private readonly PaymentGatewayManager $gateways,
        private readonly AuditLogger $audit,
    ) {}

    public function confirm(Order $order, string $gatewayKey, array $data = []): array
    {
        $gatewayKey = strtolower($gatewayKey);
        $gateway = $this->gateways->resolve($gatewayKey);
        $clientReference = data_get($data, 'reference') ? (string) data_get($data, 'reference') : null;

        if ($clientReference !== null) {
            $existing = $this->payments->findTransaction($clientReference, $gatewayKey);

            if ($existing) {
                return $this->duplicateResult($existing);
            }
        }

        return DB::transaction(function () use ($order, $gatewayKey, $gateway, $data, $clientReference): array {
            $locked = $this->orders->lock((int) data_get($order, 'id', 0)) ?? $order;
            $orderStatus = OrderStatus::tryFrom((string) data_get($locked, 'status', '')) ?? OrderStatus::Pending;
            $existingPayment = $this->payments->findByOrder((int) data_get($locked, 'id', 0));

            if ($existingPayment && $orderStatus === OrderStatus::Paid) {
                return $this->present($existingPayment);
            }

            if ($existingPayment && data_get($existingPayment, 'status') === PaymentStatus::Pending->value && data_get($existingPayment, 'payment_gateway') === $gatewayKey) {
                $existingCheckoutUrl = data_get($existingPayment, 'payload.checkout_url');

                return array_merge($this->present($existingPayment), [
                    'checkout_url' => is_string($existingCheckoutUrl) ? $existingCheckoutUrl : null,
                    'message' => 'Payment session already initialised. Complete payment on the provider checkout page.',
                ]);
            }

            $payload = $this->chargePayload($locked, $gatewayKey, $data);
            $result = $gateway->charge($payload);
            $reference = (string) (data_get($result, 'reference') ?: $clientReference ?: '');

            if ($reference === '') {
                throw new PaymentGatewayException('The gateway did not return a payment reference.');
            }

            $duplicate = $this->payments->lockTransaction($reference, $gatewayKey);

            if ($duplicate) {
                return $this->duplicateResult($duplicate);
            }

            $status = PaymentStatus::tryFrom((string) data_get($result, 'status', '')) ?? PaymentStatus::Failed;

            if ($status !== PaymentStatus::Pending && ! $this->toBool(data_get($result, 'success', $status->isSuccessful()))) {
                $status = PaymentStatus::Failed;
            }

            if ($status === PaymentStatus::Captured) {
                $this->assertAmountAndCurrencyMatch($locked, $result, $gatewayKey, $reference, 'charge');
            }

            $checkoutUrl = data_get($result, 'checkout_url');
            $storedPayload = $this->redact($payload);
            if (is_string($checkoutUrl) && $checkoutUrl !== '') {
                $storedPayload['checkout_url'] = $checkoutUrl;
            }

            $attributes = [
                'status' => $status->value,
                'amount' => round((float) data_get($locked, 'grand_total', 0), 2),
                'currency' => strtoupper((string) (data_get($locked, 'currency') ?: 'ETB')),
                'gateway_reference' => $reference,
                'idempotency_key' => PaymentRepository::key($gatewayKey, $reference),
                'payload' => $storedPayload,
                'paid_at' => $status === PaymentStatus::Captured ? now() : null,
                'failed_at' => $status === PaymentStatus::Failed ? now() : null,
            ];

            $payment = $existingPayment
                ? $this->payments->updatePayment($existingPayment, $attributes)
                : $this->payments->createPayment(array_merge($attributes, [
                    'order_id' => data_get($locked, 'id'),
                    'user_id' => data_get($locked, 'user_id'),
                    'payment_number' => $this->paymentNumber(),
                    'provider' => $gatewayKey,
                    'payment_gateway' => $gatewayKey,
                    'method' => $gatewayKey === 'card' ? 'card' : 'mobile_money',
                    'webhook_payload' => null,
                ]));

            $this->recordTransaction($payment, $gatewayKey, $reference, 'charge', $status, $result, $payload);

            if ($status === PaymentStatus::Failed) {
                $this->orderService->markStatus($locked, OrderStatus::Failed, 'Payment failed.');
                $this->orderService->releaseStock($locked, $reference);
                $this->audit->record('payment_failed', $locked, null, [
                    'gateway' => $gatewayKey,
                    'reference' => $reference,
                ]);
            } elseif ($status === PaymentStatus::Captured) {
                $this->orderService->markStatus($locked, OrderStatus::Paid, 'Payment verified.');
                $this->orderService->captureStock($locked, $reference);
                event(new PaymentConfirmed($locked, $payment));
                $this->audit->record('payment_confirmed', $locked, null, [
                    'gateway' => $gatewayKey,
                    'reference' => $reference,
                    'amount' => round((float) data_get($locked, 'grand_total', 0), 2),
                ]);
            }
            // Pending / Authorized never mark an order paid or capture stock.

            return array_merge($this->present($payment), [
                'checkout_url' => is_string($checkoutUrl) ? $checkoutUrl : null,
                'message' => data_get($result, 'message'),
            ]);
        });
    }

    /**
     * Server-to-server verification after hosted redirect return or manual reconciliation.
     */
    public function verifyOrderPayment(Order $order, ?string $gatewayKey = null, ?string $reference = null): array
    {
        $existingPayment = $this->payments->findByOrder((int) data_get($order, 'id', 0));

        if (! $existingPayment) {
            throw new PaymentException('No payment attempt found for this order.', 404);
        }

        $resolvedGatewayKey = strtolower((string) ($gatewayKey ?: data_get($existingPayment, 'payment_gateway') ?: ''));
        $resolvedReference = (string) ($reference ?: data_get($existingPayment, 'gateway_reference') ?: '');

        if ($resolvedGatewayKey === '' || $resolvedReference === '') {
            throw new PaymentException('Payment gateway and reference are required for verification.');
        }

        $gateway = $this->gateways->resolve($resolvedGatewayKey);
        $verification = $gateway->verify($resolvedReference);

        return DB::transaction(function () use ($order, $existingPayment, $resolvedGatewayKey, $resolvedReference, $verification): array {
            $lockedOrder = $this->orders->lock((int) data_get($order, 'id', 0)) ?? $order;
            $lockedPayment = $this->payments->lock((int) data_get($existingPayment, 'id', 0)) ?? $existingPayment;
            $orderStatus = OrderStatus::tryFrom((string) data_get($lockedOrder, 'status', '')) ?? OrderStatus::Pending;

            if ($orderStatus === OrderStatus::Paid || $orderStatus === OrderStatus::Refunded || $orderStatus === OrderStatus::Delivered) {
                return array_merge($this->present($lockedPayment), [
                    'duplicate' => true,
                    'message' => 'Order payment is already finalised.',
                ]);
            }

            $status = PaymentStatus::tryFrom((string) data_get($verification, 'status', '')) ?? PaymentStatus::Pending;

            if ($status === PaymentStatus::Captured) {
                $this->assertAmountAndCurrencyMatch($lockedOrder, $verification, $resolvedGatewayKey, $resolvedReference, 'verify');
            }

            $verifyRef = $resolvedReference.':verify:'.$status->value;
            if (! $this->payments->findTransaction($verifyRef, $resolvedGatewayKey)) {
                $this->recordTransaction(
                    $lockedPayment,
                    $resolvedGatewayKey,
                    $verifyRef,
                    'verify',
                    $status,
                    $verification,
                    ['reference' => $resolvedReference],
                );
            }

            if ($status === PaymentStatus::Captured) {
                $updated = $this->payments->updatePayment($lockedPayment, [
                    'status' => PaymentStatus::Captured->value,
                    'paid_at' => now(),
                ]);
                $this->orderService->markStatus($lockedOrder, OrderStatus::Paid, 'Payment verified server-to-server.');
                $this->orderService->captureStock($lockedOrder, $resolvedReference);
                event(new PaymentConfirmed($lockedOrder, $updated));

                return array_merge($this->present($updated), ['message' => data_get($verification, 'message')]);
            }

            if ($status === PaymentStatus::Failed) {
                $updated = $this->payments->updatePayment($lockedPayment, [
                    'status' => PaymentStatus::Failed->value,
                    'failed_at' => now(),
                ]);
                $this->orderService->markStatus($lockedOrder, OrderStatus::Failed, 'Payment failed during verification.');
                $this->orderService->releaseStock($lockedOrder, $resolvedReference);

                return array_merge($this->present($updated), ['message' => data_get($verification, 'message')]);
            }

            return array_merge($this->present($lockedPayment), ['message' => data_get($verification, 'message')]);
        });
    }

    public function handleWebhook(string $gatewayKey, Request $request, ?array $preVerifiedPayload = null): array
    {
        $gatewayKey = strtolower($gatewayKey);
        $gateway = $this->gateways->resolve($gatewayKey);
        $payload = $preVerifiedPayload ?? $gateway->verifyWebhook($request);
        $reference = (string) data_get($payload, 'reference', '');

        if ($reference === '') {
            throw new PaymentException('The webhook did not include a payment reference.');
        }

        $existing = $this->payments->findTransaction($reference, $gatewayKey, 'webhook')
            ?? $this->payments->findTransaction($reference, $gatewayKey);

        if ($existing && ($existing->type === 'webhook' || $existing->status !== PaymentStatus::Pending->value)) {
            $this->audit->record('webhook_replay_rejected', null, null, [
                'gateway' => $gatewayKey,
                'reference' => $reference,
            ]);

            return $this->duplicateResult($existing);
        }

        // For live hosted providers, confirm payment state server-to-server before trusting webhook claims.
        $verifiedRemote = null;
        if ($gatewayKey !== 'sandbox' && $gateway->isConfigured()) {
            $verifiedRemote = $gateway->verify($reference);
        }

        return DB::transaction(function () use ($payload, $verifiedRemote, $reference, $gatewayKey): array {
            $duplicate = $this->payments->lockTransaction($reference, $gatewayKey, 'webhook')
                ?? $this->payments->lockTransaction($reference, $gatewayKey);

            if ($duplicate && ($duplicate->type === 'webhook' || $duplicate->status !== PaymentStatus::Pending->value)) {
                return $this->duplicateResult($duplicate);
            }

            $payment = $this->payments->findByReference($reference);
            $order = null;

            if ($payment) {
                $order = $this->orders->lock((int) data_get($payment, 'order_id', 0));
            } elseif (data_get($payload, 'order_id')) {
                $order = $this->orders->lock((int) data_get($payload, 'order_id'));
            }

            if (! $order) {
                throw new PaymentException('No order matches this webhook.', 404);
            }

            $authoritative = $verifiedRemote ?? $payload;
            $status = $this->statusFromWebhook($authoritative);

            if (in_array($status, [PaymentStatus::Captured, PaymentStatus::Authorized], true)) {
                $this->assertAmountAndCurrencyMatch($order, $authoritative, $gatewayKey, $reference, 'webhook');
            }

            $amount = round((float) (data_get($authoritative, 'amount') ?: data_get($order, 'grand_total', 0)), 2);
            $currency = strtoupper((string) (data_get($authoritative, 'currency') ?: data_get($order, 'currency') ?: 'ETB'));

            $attributes = [
                'status' => $status->value,
                'amount' => $amount,
                'currency' => $currency,
                'gateway_reference' => $reference,
                'idempotency_key' => PaymentRepository::key($gatewayKey, $reference),
                'webhook_payload' => $this->redact($payload),
                'paid_at' => $status === PaymentStatus::Captured ? now() : null,
                'failed_at' => $status === PaymentStatus::Failed ? now() : null,
            ];

            if ($payment) {
                $payment = $this->payments->updatePayment($payment, $attributes);
            } else {
                $payment = $this->payments->createPayment(array_merge($attributes, [
                    'order_id' => data_get($order, 'id'),
                    'user_id' => data_get($order, 'user_id'),
                    'payment_number' => $this->paymentNumber(),
                    'provider' => $gatewayKey,
                    'payment_gateway' => $gatewayKey,
                    'method' => $gatewayKey === 'card' ? 'card' : 'mobile_money',
                    'payload' => $this->redact($payload),
                ]));
            }

            $this->recordTransaction($payment, $gatewayKey, $reference, 'webhook', $status, $authoritative, $payload);

            $orderStatus = OrderStatus::tryFrom((string) data_get($order, 'status', ''));

            if (! in_array($orderStatus, [OrderStatus::Paid, OrderStatus::Refunded, OrderStatus::Delivered], true)) {
                if ($status === PaymentStatus::Failed) {
                    $this->orderService->markStatus($order, OrderStatus::Failed, 'Payment failed via webhook.');
                    $this->orderService->releaseStock($order, $reference);
                } elseif ($status === PaymentStatus::Captured) {
                    $this->orderService->markStatus($order, OrderStatus::Paid, 'Payment verified via webhook.');
                    $this->orderService->captureStock($order, $reference);
                    event(new PaymentConfirmed($order, $payment));
                }
            }

            return [
                'duplicate' => false,
                'reference' => $reference,
                'payment' => $this->present($payment),
            ];
        });
    }

    public function refund(Payment $payment, float $amount, string $reason = ''): array
    {
        $amount = round($amount, 2);

        if ($amount <= 0.0) {
            throw new PaymentException('Refund amount must be greater than zero.', 422);
        }

        $paymentId = (int) data_get($payment, 'id', 0);
        $lockedPayment = DB::transaction(function () use ($paymentId, $amount): Payment {
            $locked = $this->payments->lock($paymentId);
            if (! $locked) {
                throw new PaymentException('Payment record not found.', 404);
            }

            $status = PaymentStatus::tryFrom((string) $locked->status);
            if (! in_array($status, [PaymentStatus::Captured, PaymentStatus::Refunded], true)) {
                throw new PaymentException('Only captured payments can be refunded.', 422);
            }

            $alreadyRefunded = $this->payments->refundedTotal($paymentId);
            $remaining = round((float) $locked->amount - $alreadyRefunded, 2);
            if ($amount > $remaining + 0.009) {
                throw new PaymentException('Refund amount exceeds the remaining refundable balance.', 422);
            }

            return $locked;
        });

        $gatewayKey = strtolower((string) (data_get($lockedPayment, 'payment_gateway') ?: 'sandbox'));
        $gateway = $this->gateways->resolve($gatewayKey);
        $result = $gateway->refund((string) data_get($lockedPayment, 'gateway_reference', ''), $amount, $reason);
        $reference = (string) (data_get($result, 'reference') ?: 'RF-'.strtoupper(Str::random(12)));

        $existing = $this->payments->findTransaction($reference, $gatewayKey);

        if ($existing) {
            return $this->duplicateResult($existing);
        }

        return DB::transaction(function () use ($lockedPayment, $gatewayKey, $reference, $amount, $reason, $result): array {
            $fresh = $this->payments->lock((int) $lockedPayment->id) ?? $lockedPayment;
            $alreadyRefunded = $this->payments->refundedTotal((int) $fresh->id);
            $remaining = round((float) $fresh->amount - $alreadyRefunded, 2);

            if ($amount > $remaining + 0.009) {
                throw new PaymentException('Refund amount exceeds the remaining refundable balance.', 422);
            }

            $refund = $this->payments->createRefund([
                'order_id' => data_get($fresh, 'order_id'),
                'payment_id' => data_get($fresh, 'id'),
                'amount' => $amount,
                'currency' => data_get($fresh, 'currency') ?: 'ETB',
                'status' => 'completed',
                'reason' => $reason,
                'gateway_reference' => $reference,
                'idempotency_key' => PaymentRepository::key($gatewayKey, $reference),
                'payload' => $this->redact($result),
                'refunded_at' => now(),
            ]);

            $this->recordTransaction($fresh, $gatewayKey, $reference, 'refund', PaymentStatus::Refunded, $result, ['reason' => $reason]);
            $updated = $this->payments->updatePayment($fresh, ['status' => PaymentStatus::Refunded->value]);

            $order = $this->orders->find((int) data_get($fresh, 'order_id', 0));

            if ($order) {
                $this->orderService->markStatus($order, OrderStatus::Refunded, $reason ?: 'Payment refunded.');
            }

            return [
                'duplicate' => false,
                'refund' => [
                    'id' => (int) data_get($refund, 'id', 0),
                    'reference' => $reference,
                    'amount' => $amount,
                    'status' => 'completed',
                ],
                'payment' => $this->present($updated),
            ];
        });
    }

    public function present(Payment $payment): array
    {
        $status = PaymentStatus::tryFrom((string) data_get($payment, 'status', '')) ?? PaymentStatus::Pending;

        return [
            'id' => (int) data_get($payment, 'id', 0),
            'order_id' => (int) data_get($payment, 'order_id', 0),
            'gateway' => data_get($payment, 'payment_gateway') ?: data_get($payment, 'provider'),
            'reference' => data_get($payment, 'gateway_reference'),
            'status' => $status->value,
            'status_label' => $status->label(),
            'status_color' => $status->color(),
            'amount' => round((float) data_get($payment, 'amount', 0), 2),
            'currency' => data_get($payment, 'currency') ?: 'ETB',
            'paid_at' => data_get($payment, 'paid_at'),
            'created_at' => data_get($payment, 'created_at'),
            'transactions' => $this->payments->transactions((int) data_get($payment, 'id', 0))->map(fn ($transaction): array => [
                'id' => (int) data_get($transaction, 'id', 0),
                'reference' => data_get($transaction, 'gateway_reference'),
                'type' => data_get($transaction, 'type'),
                'status' => data_get($transaction, 'status'),
                'amount' => round((float) data_get($transaction, 'amount', 0), 2),
                'created_at' => data_get($transaction, 'created_at'),
            ])->all(),
            'refunds' => $this->payments->refunds((int) data_get($payment, 'id', 0))->map(fn ($refund): array => [
                'id' => (int) data_get($refund, 'id', 0),
                'reference' => data_get($refund, 'gateway_reference'),
                'amount' => round((float) data_get($refund, 'amount', 0), 2),
                'reason' => data_get($refund, 'reason'),
                'status' => data_get($refund, 'status'),
            ])->all(),
        ];
    }

    public function findForOrder(int $orderId): ?array
    {
        $payment = $this->payments->findByOrder($orderId);

        return $payment ? $this->present($payment) : null;
    }

    private function assertAmountAndCurrencyMatch(Order $order, array $result, string $gateway, string $reference, string $source): void
    {
        $expectedAmount = round((float) data_get($order, 'grand_total', 0), 2);
        $paidAmount = round((float) data_get($result, 'amount', 0), 2);
        $expectedCurrency = strtoupper((string) (data_get($order, 'currency') ?: 'ETB'));
        $paidCurrency = strtoupper((string) (data_get($result, 'currency') ?: $expectedCurrency));

        if (abs($expectedAmount - $paidAmount) > 0.009 || $expectedCurrency !== $paidCurrency) {
            Log::warning('Payment amount or currency mismatch detected.', [
                'gateway' => $gateway,
                'source' => $source,
                'order_id' => (int) data_get($order, 'id', 0),
                'reference' => $reference,
                'expected_amount' => $expectedAmount,
                'received_amount' => $paidAmount,
                'expected_currency' => $expectedCurrency,
                'received_currency' => $paidCurrency,
            ]);
            $this->audit->record('payment_amount_mismatch', $order, null, [
                'gateway' => $gateway,
                'source' => $source,
                'reference' => $reference,
                'expected_amount' => $expectedAmount,
                'received_amount' => $paidAmount,
                'expected_currency' => $expectedCurrency,
                'received_currency' => $paidCurrency,
            ]);

            throw new PaymentAmountMismatchException('Payment amount or currency does not match the order total.');
        }
    }

    private function redact(array $data): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::REDACTED_KEYS, true)) {
                $clean[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $clean[$key] = $this->redact($value);
            } else {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }

    private function duplicateResult(PaymentTransaction $transaction): array
    {
        $payment = $this->payments->find((int) data_get($transaction, 'payment_id', 0));

        if (! $payment) {
            throw new PaymentException('The payment for this reference no longer exists.');
        }

        return array_merge([
            'duplicate' => true,
            'reference' => data_get($transaction, 'gateway_reference'),
        ], $this->present($payment));
    }

    private function recordTransaction(
        Payment $payment,
        string $gateway,
        string $reference,
        string $type,
        PaymentStatus $status,
        array $response,
        array $request,
    ): PaymentTransaction {
        $idempotencyKey = $type === 'webhook'
            ? PaymentRepository::key($gateway, 'webhook:'.$reference)
            : PaymentRepository::key($gateway, $reference);

        return $this->payments->createTransaction([
            'payment_id' => data_get($payment, 'id'),
            'type' => $type,
            'status' => $status->value,
            'amount' => data_get($payment, 'amount'),
            'currency' => data_get($payment, 'currency'),
            'gateway_reference' => $reference,
            'idempotency_key' => $idempotencyKey,
            'request_payload' => $this->redact($request),
            'response_payload' => $this->redact($response),
            'webhook_payload' => $type === 'webhook' ? $this->redact($response) : null,
            'processed_at' => now(),
        ]);
    }

    private function chargePayload(Order $order, string $gatewayKey, array $data): array
    {
        return [
            'gateway' => $gatewayKey,
            'order_id' => (int) data_get($order, 'id', 0),
            'order_number' => data_get($order, 'order_number'),
            'amount' => round((float) data_get($order, 'grand_total', 0), 2),
            'currency' => strtoupper((string) (data_get($order, 'currency') ?: 'ETB')),
            'customer_name' => data_get($order, 'customer_name'),
            'customer_email' => data_get($order, 'customer_email'),
            'customer_phone' => data_get($order, 'customer_phone'),
            'reference' => data_get($data, 'reference'),
            'token' => data_get($data, 'token'),
            'return_url' => data_get($data, 'return_url'),
            'simulate_failure' => (bool) data_get($data, 'simulate_failure', false),
        ];
    }

    private function paymentNumber(): string
    {
        return 'PAY-'.date('Ymd').'-'.strtoupper(Str::random(8));
    }

    private function statusFromWebhook(array $payload): PaymentStatus
    {
        $status = strtolower((string) data_get($payload, 'status', ''));

        return match (true) {
            in_array($status, ['captured', 'paid', 'success', 'succeeded', 'completed'], true) => PaymentStatus::Captured,
            $status === 'authorized' => PaymentStatus::Authorized,
            $status === 'refunded' => PaymentStatus::Refunded,
            in_array($status, ['failed', 'failure', 'declined', 'cancelled', 'canceled', 'expired'], true) => PaymentStatus::Failed,
            default => PaymentStatus::Pending,
        };
    }

    private function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'ok', 'success'], true);
    }
}
