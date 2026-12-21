<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\PaymentConfirmed;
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
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(
        private readonly PaymentRepository $payments,
        private readonly OrderRepository $orders,
        private readonly OrderService $orderService,
        private readonly PaymentGatewayManager $gateways,
    ) {
    }

    public function confirm(Order $order, string $gatewayKey, array $data = []): array
    {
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

            if ($existingPayment && $orderStatus !== OrderStatus::Failed) {
                return $this->present($existingPayment);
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

            if (! $this->toBool(data_get($result, 'success', $status->isSuccessful()))) {
                $status = PaymentStatus::Failed;
            }

            $attributes = [
                'status' => $status->value,
                'amount' => round((float) data_get($locked, 'grand_total', 0), 2),
                'currency' => data_get($locked, 'currency') ?: 'ETB',
                'gateway_reference' => $reference,
                'idempotency_key' => PaymentRepository::key($gatewayKey, $reference),
                'payload' => $payload,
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
            } else {
                $this->orderService->markStatus($locked, OrderStatus::Paid, 'Payment confirmed.');
                $this->orderService->captureStock($locked, $reference);
                event(new PaymentConfirmed($locked, $payment));
            }

            return $this->present($payment);
        });
    }

    public function handleWebhook(string $gatewayKey, Request $request): array
    {
        $gateway = $this->gateways->resolve($gatewayKey);
        $payload = $gateway->verifyWebhook($request);
        $reference = (string) data_get($payload, 'reference', '');

        if ($reference === '') {
            throw new PaymentException('The webhook did not include a payment reference.');
        }

        $existing = $this->payments->findTransaction($reference, $gatewayKey);

        if ($existing) {
            return $this->duplicateResult($existing);
        }

        return DB::transaction(function () use ($payload, $reference, $gatewayKey): array {
            $duplicate = $this->payments->lockTransaction($reference, $gatewayKey);

            if ($duplicate) {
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
                throw new PaymentException('No order matches this webhook.');
            }

            $status = $this->statusFromWebhook($payload);
            $amount = (float) (data_get($payload, 'amount') ?: data_get($order, 'grand_total', 0));
            $attributes = [
                'status' => $status->value,
                'amount' => round($amount, 2),
                'currency' => data_get($payload, 'currency') ?: data_get($order, 'currency') ?: 'ETB',
                'gateway_reference' => $reference,
                'idempotency_key' => PaymentRepository::key($gatewayKey, $reference),
                'webhook_payload' => $payload,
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
                    'payload' => $payload,
                ]));
            }

            $this->recordTransaction($payment, $gatewayKey, $reference, 'webhook', $status, $payload, $payload);

            $orderStatus = OrderStatus::tryFrom((string) data_get($order, 'status', ''));

            if (! in_array($orderStatus, [OrderStatus::Paid, OrderStatus::Refunded, OrderStatus::Delivered], true)) {
                if ($status === PaymentStatus::Failed) {
                    $this->orderService->markStatus($order, OrderStatus::Failed, 'Payment failed via webhook.');
                    $this->orderService->releaseStock($order, $reference);
                } elseif (in_array($status, [PaymentStatus::Captured, PaymentStatus::Authorized], true)) {
                    $this->orderService->markStatus($order, OrderStatus::Paid, 'Payment confirmed via webhook.');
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
        $gatewayKey = (string) (data_get($payment, 'payment_gateway') ?: 'sandbox');
        $gateway = $this->gateways->resolve($gatewayKey);
        $result = $gateway->refund((string) data_get($payment, 'gateway_reference', ''), $amount);
        $reference = (string) (data_get($result, 'reference') ?: 'RF-'.strtoupper(Str::random(12)));

        $existing = $this->payments->findTransaction($reference, $gatewayKey);

        if ($existing) {
            return $this->duplicateResult($existing);
        }

        return DB::transaction(function () use ($payment, $gatewayKey, $reference, $amount, $reason, $result): array {
            $refund = $this->payments->createRefund([
                'order_id' => data_get($payment, 'order_id'),
                'payment_id' => data_get($payment, 'id'),
                'amount' => round($amount, 2),
                'currency' => data_get($payment, 'currency') ?: 'ETB',
                'status' => 'completed',
                'reason' => $reason,
                'gateway_reference' => $reference,
                'idempotency_key' => PaymentRepository::key($gatewayKey, $reference),
                'payload' => $result,
                'refunded_at' => now(),
            ]);

            $this->recordTransaction($payment, $gatewayKey, $reference, 'refund', PaymentStatus::Refunded, $result, ['reason' => $reason]);
            $updated = $this->payments->updatePayment($payment, ['status' => PaymentStatus::Refunded->value]);

            $order = $this->orders->find((int) data_get($payment, 'order_id', 0));

            if ($order) {
                $this->orderService->markStatus($order, OrderStatus::Refunded, $reason ?: 'Payment refunded.');
            }

            return [
                'duplicate' => false,
                'refund' => [
                    'id' => (int) data_get($refund, 'id', 0),
                    'reference' => $reference,
                    'amount' => round($amount, 2),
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
        return $this->payments->createTransaction([
            'payment_id' => data_get($payment, 'id'),
            'type' => $type,
            'status' => $status->value,
            'amount' => data_get($payment, 'amount'),
            'currency' => data_get($payment, 'currency'),
            'gateway_reference' => $reference,
            'idempotency_key' => PaymentRepository::key($gateway, $reference),
            'request_payload' => $request,
            'response_payload' => $response,
            'webhook_payload' => $type === 'webhook' ? $response : null,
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
            'currency' => data_get($order, 'currency') ?: 'ETB',
            'customer_name' => data_get($order, 'customer_name'),
            'customer_email' => data_get($order, 'customer_email'),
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
            in_array($status, ['failed', 'failure', 'declined', 'cancelled', 'canceled'], true) => PaymentStatus::Failed,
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
