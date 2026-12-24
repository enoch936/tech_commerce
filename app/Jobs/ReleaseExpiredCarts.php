<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ReleaseExpiredCarts implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly int $minutes = 60) {}

    public function handle(OrderService $orders): void
    {
        $expired = Order::query()
            ->where('status', OrderStatus::Pending->value)
            ->where('payment_status', 'unpaid')
            ->where('placed_at', '<=', now()->subMinutes($this->minutes))
            ->get();

        foreach ($expired as $order) {
            $orders->transitionStatus($order, OrderStatus::Cancelled, 'Abandoned payment expired.');
        }
    }
}
