<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Events\PaymentConfirmed;
use App\Models\AuditLog;
use App\Models\Order;
use Illuminate\Support\Facades\Request;

class LogAuditEvent
{
    public function handleOrderPlaced(OrderPlaced $event): void
    {
        $this->record('order_placed', $event->order, [
            'order_number' => data_get($event->order, 'order_number'),
            'status' => data_get($event->order, 'status'),
            'total' => data_get($event->order, 'grand_total'),
        ]);
    }

    public function handlePaymentConfirmed(PaymentConfirmed $event): void
    {
        $this->record('payment_confirmed', $event->order, [
            'order_number' => data_get($event->order, 'order_number'),
            'payment_reference' => data_get($event->payment, 'reference'),
            'gateway' => data_get($event->payment, 'gateway'),
            'amount' => data_get($event->payment, 'amount'),
        ]);
    }

    private function record(string $event, Order $order, array $data): void
    {
        AuditLog::query()->create([
            'event' => $event,
            'user_id' => data_get($order, 'user_id'),
            'auditable_type' => Order::class,
            'auditable_id' => (int) data_get($order, 'id', 0),
            'new_values' => $data,
            'ip_address' => Request::ip(),
            'user_agent' => substr((string) Request::userAgent(), 0, 1000),
            'url' => Request::fullUrl(),
        ]);
    }
}
