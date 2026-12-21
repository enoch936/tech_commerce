<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\CheckoutException;
use App\Models\Order;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Support\OrderStateMachine;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly PaymentRepository $payments,
        private readonly InventoryService $inventory,
        private readonly ?AuditLogger $audit = null,
    ) {}

    public function generateOrderNumber(): string
    {
        return 'ET-'.date('Ymd').'-'.strtoupper(Str::random(6));
    }

    public function forUser(int $userId, int $perPage = 10): LengthAwarePaginator
    {
        return $this->orders->forUser($userId, $perPage)->through(fn (Order $order): array => $this->present($order));
    }

    public function findForUser(int $userId, int $orderId): array
    {
        $order = $this->orders->findForUser($userId, $orderId);

        if (! $order) {
            throw new CheckoutException('Order not found.', 404);
        }

        return $this->present($order);
    }

    public function findModel(int $orderId, ?int $userId = null): Order
    {
        $order = $userId !== null
            ? $this->orders->findForUser($userId, $orderId)
            : $this->orders->find($orderId);

        if (! $order) {
            throw new CheckoutException('Order not found.', 404);
        }

        return $order;
    }

    public function track(string $orderNumber, string $email): array
    {
        $normalizedNumber = strtoupper(trim($orderNumber));
        $normalizedEmail = strtolower(trim($email));
        $order = $this->orders->findByNumber($normalizedNumber);

        if (! $order) {
            throw new CheckoutException('Order not found.', 404);
        }

        $storedEmail = strtolower(trim((string) data_get($order, 'customer_email', '')));

        if ($storedEmail === '' || ! hash_equals($storedEmail, $normalizedEmail)) {
            throw new CheckoutException('Order not found.', 404);
        }

        return $this->present($order);
    }

    public function markStatus(Order $order, OrderStatus $status, ?string $note = null, ?int $actorId = null): Order
    {
        $previous = OrderStatus::tryFrom((string) data_get($order, 'status', '')) ?? OrderStatus::Pending;

        if (! OrderStateMachine::canTransition($previous, $status)) {
            throw new CheckoutException("Cannot transition order from [{$previous->value}] to [{$status->value}].", 422);
        }

        $attributes = ['status' => $status->value];

        if ($status === OrderStatus::Paid) {
            $attributes['payment_status'] = 'paid';
            $attributes['paid_at'] = $order->paid_at ?: now();
        } elseif ($status === OrderStatus::Failed) {
            $attributes['payment_status'] = 'failed';
        } elseif ($status === OrderStatus::Refunded) {
            $attributes['payment_status'] = 'refunded';
        } elseif ($status === OrderStatus::Cancelled) {
            $attributes['cancelled_at'] = now();
        } elseif ($status === OrderStatus::Shipped) {
            $attributes['fulfillment_status'] = 'shipped';
        } elseif ($status === OrderStatus::Delivered) {
            $attributes['fulfillment_status'] = 'delivered';
        } elseif ($status === OrderStatus::Processing) {
            $attributes['fulfillment_status'] = 'processing';
        }

        $order = $this->orders->update($order, $attributes);

        if ($previous !== $status || ($note !== null && $note !== '')) {
            $this->history($order, $previous, $status, $note, $actorId);
        }

        return $order;
    }

    /**
     * Admin-facing state transition strictly governed by OrderStateMachine,
     * transactional stock release/restock, status history, and audit log.
     */
    public function transitionStatus(Order $order, OrderStatus $target, ?string $note = null, ?int $actorId = null): Order
    {
        return DB::transaction(function () use ($order, $target, $note, $actorId): Order {
            $locked = $this->orders->lock((int) data_get($order, 'id', 0)) ?? $order;
            $previous = OrderStatus::tryFrom((string) data_get($locked, 'status', '')) ?? OrderStatus::Pending;

            if ($previous === $target) {
                return $locked;
            }

            if (! OrderStateMachine::canTransition($previous, $target)) {
                throw new CheckoutException("Cannot transition order from [{$previous->value}] to [{$target->value}].", 422);
            }

            $reference = 'ADM-'.strtoupper((string) data_get($locked, 'order_number', (string) $locked->id));

            if ($target === OrderStatus::Cancelled) {
                if (in_array($previous, [OrderStatus::Pending, OrderStatus::Failed], true)) {
                    $this->releaseStock($locked, $reference);
                } elseif (in_array($previous, [OrderStatus::Paid, OrderStatus::Processing], true)) {
                    $this->restockOrder($locked, $reference);
                }
            } elseif ($target === OrderStatus::Paid && in_array($previous, [OrderStatus::Pending, OrderStatus::Failed], true)) {
                $this->captureStock($locked, $reference);
            } elseif ($target === OrderStatus::Refunded && in_array($previous, [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered], true)) {
                $this->restockOrder($locked, $reference);
            }

            $updated = $this->markStatus($locked, $target, $note ?: "Status changed to {$target->label()}.", $actorId);

            $this->audit?->record(
                'order_status_changed',
                $updated,
                ['status' => $previous->value, 'payment_status' => data_get($locked, 'payment_status')],
                ['status' => $target->value, 'payment_status' => data_get($updated, 'payment_status'), 'note' => $note],
                $actorId,
            );

            return $updated;
        });
    }

    public function cancel(int $userId, int $orderId): array
    {
        return DB::transaction(function () use ($userId, $orderId): array {
            $order = $this->orders->lock($orderId);

            if (! $order || (int) data_get($order, 'user_id', 0) !== $userId) {
                throw new CheckoutException('Order not found.', 404);
            }

            $status = OrderStatus::tryFrom((string) data_get($order, 'status', '')) ?? OrderStatus::Pending;

            if ($status->isFinal() || $status === OrderStatus::Paid || $status === OrderStatus::Processing) {
                throw new CheckoutException('This order can no longer be cancelled.');
            }

            $reference = 'CN-'.strtoupper((string) data_get($order, 'order_number', (string) $orderId));
            $this->releaseStock($order, $reference);
            $order = $this->orders->update($order, [
                'status' => OrderStatus::Cancelled->value,
                'cancelled_at' => now(),
            ]);
            $this->history($order, $status, OrderStatus::Cancelled, 'Cancelled by customer.', $userId);

            return $this->present($order);
        });
    }

    public function releaseStock(Order $order, string $reference): void
    {
        foreach ($this->orders->items((int) data_get($order, 'id', 0)) as $item) {
            $this->inventory->release(
                (int) data_get($item, 'product_id', 0),
                data_get($item, 'product_variant_id') ? (int) data_get($item, 'product_variant_id') : null,
                (int) data_get($item, 'quantity', 0),
                $reference,
            );
        }
    }

    public function captureStock(Order $order, string $reference): void
    {
        foreach ($this->orders->items((int) data_get($order, 'id', 0)) as $item) {
            $this->inventory->capture(
                (int) data_get($item, 'product_id', 0),
                data_get($item, 'product_variant_id') ? (int) data_get($item, 'product_variant_id') : null,
                (int) data_get($item, 'quantity', 0),
                $reference,
            );
        }
    }

    public function restockOrder(Order $order, string $reference): void
    {
        foreach ($this->orders->items((int) data_get($order, 'id', 0)) as $item) {
            $this->inventory->restock(
                (int) data_get($item, 'product_id', 0),
                data_get($item, 'product_variant_id') ? (int) data_get($item, 'product_variant_id') : null,
                (int) data_get($item, 'quantity', 0),
                $reference,
            );
        }
    }

    public function present(Order $order): array
    {
        $status = OrderStatus::tryFrom((string) data_get($order, 'status', '')) ?? OrderStatus::Pending;
        $payment = $this->payments->findByOrder((int) data_get($order, 'id', 0));
        $items = $this->orders->items((int) data_get($order, 'id', 0))->map(fn ($item): array => [
            'id' => (int) data_get($item, 'id', 0),
            'product_id' => (int) data_get($item, 'product_id', 0),
            'product_variant_id' => data_get($item, 'product_variant_id'),
            'name' => data_get($item, 'product_name'),
            'sku' => data_get($item, 'sku'),
            'price' => round((float) data_get($item, 'unit_price', 0), 2),
            'quantity' => (int) data_get($item, 'quantity', 0),
            'discount' => round((float) data_get($item, 'discount_amount', 0), 2),
            'total' => round((float) data_get($item, 'line_total', 0), 2),
        ])->all();

        return [
            'id' => (int) data_get($order, 'id', 0),
            'order_number' => data_get($order, 'order_number'),
            'status' => $status->value,
            'status_label' => $status->label(),
            'status_color' => $status->color(),
            'items' => $items,
            'item_count' => (int) array_sum(array_column($items, 'quantity')),
            'payment_status' => data_get($order, 'payment_status'),
            'subtotal' => round((float) data_get($order, 'subtotal', 0), 2),
            'discount' => round((float) data_get($order, 'discount_total', 0), 2),
            'tax' => round((float) data_get($order, 'tax_total', 0), 2),
            'shipping' => round((float) data_get($order, 'shipping_total', 0), 2),
            'total' => round((float) data_get($order, 'grand_total', 0), 2),
            'currency' => data_get($order, 'currency') ?: 'ETB',
            'customer' => [
                'name' => data_get($order, 'customer_name'),
                'email' => data_get($order, 'customer_email'),
                'phone' => data_get($order, 'customer_phone'),
                'address' => data_get($order, 'shipping_address_snapshot'),
            ],
            'notes' => data_get($order, 'notes'),
            'payment' => $payment ? [
                'id' => (int) data_get($payment, 'id', 0),
                'reference' => data_get($payment, 'gateway_reference'),
                'gateway' => data_get($payment, 'payment_gateway'),
                'status' => data_get($payment, 'status'),
                'amount' => round((float) data_get($payment, 'amount', 0), 2),
            ] : null,
            'history' => $this->orders->statusHistory((int) data_get($order, 'id', 0))->map(fn ($entry): array => [
                'id' => (int) data_get($entry, 'id', 0),
                'from_status' => data_get($entry, 'from_status'),
                'to_status' => data_get($entry, 'to_status'),
                'note' => data_get($entry, 'note'),
                'created_at' => data_get($entry, 'created_at'),
            ])->all(),
            'placed_at' => data_get($order, 'placed_at'),
            'created_at' => data_get($order, 'created_at'),
        ];
    }

    private function history(Order $order, OrderStatus $from, OrderStatus $to, ?string $note, ?int $actorId = null): void
    {
        $this->orders->addStatusHistory([
            'order_id' => data_get($order, 'id'),
            'from_status' => $from->value,
            'to_status' => $to->value,
            'note' => $note,
            'changed_by' => $actorId,
        ]);
    }
}
