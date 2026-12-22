<?php

namespace App\Repositories;

use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\Refund;
use Illuminate\Database\Eloquent\Collection;

class PaymentRepository
{
    public static function key(string $gateway, string $reference): string
    {
        return $gateway.':'.$reference;
    }

    public function find(int $id): ?Payment
    {
        return Payment::query()->where('id', $id)->first();
    }

    public function lock(int $id): ?Payment
    {
        return Payment::query()->where('id', $id)->lockForUpdate()->first();
    }

    public function findByReference(string $reference): ?Payment
    {
        return Payment::query()->where('gateway_reference', $reference)->latest()->first();
    }

    public function findByOrder(int $orderId): ?Payment
    {
        return Payment::query()->where('order_id', $orderId)->latest()->first();
    }

    public function findTransaction(string $reference, ?string $gateway = null, ?string $type = null): ?PaymentTransaction
    {
        return $this->transactionQuery($reference, $gateway, $type)->first();
    }

    public function lockTransaction(string $reference, ?string $gateway = null, ?string $type = null): ?PaymentTransaction
    {
        return $this->transactionQuery($reference, $gateway, $type)->lockForUpdate()->first();
    }

    public function createPayment(array $data): Payment
    {
        return Payment::query()->create($data);
    }

    public function updatePayment(Payment $payment, array $data): Payment
    {
        $payment->update($data);

        return $payment;
    }

    public function createTransaction(array $data): PaymentTransaction
    {
        return PaymentTransaction::query()->create($data);
    }

    public function transactions(int $paymentId): Collection
    {
        return PaymentTransaction::query()->where('payment_id', $paymentId)->latest()->get();
    }

    public function createRefund(array $data): Refund
    {
        return Refund::query()->create($data);
    }

    public function refunds(int $paymentId): Collection
    {
        return Refund::query()->where('payment_id', $paymentId)->latest()->get();
    }

    public function refundedTotal(int $paymentId): float
    {
        return round((float) Refund::query()->where('payment_id', $paymentId)->sum('amount'), 2);
    }

    private function transactionQuery(string $reference, ?string $gateway, ?string $type = null)
    {
        $query = PaymentTransaction::query();

        if ($gateway !== null) {
            $key = $type !== null ? self::key($gateway, $type.':'.$reference) : self::key($gateway, $reference);

            return $query->where('idempotency_key', $key);
        }

        $query->where('gateway_reference', $reference);

        if ($type !== null) {
            $query->where('type', $type);
        }

        return $query;
    }
}
