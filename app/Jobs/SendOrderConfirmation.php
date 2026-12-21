<?php

namespace App\Jobs;

use App\Models\Notification;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendOrderConfirmation implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly Order $order)
    {
    }

    public function handle(OrderService $orders): void
    {
        $data = $orders->present($this->order);

        Notification::query()->create([
            'user_id' => data_get($this->order, 'user_id'),
            'type' => 'order_confirmation',
            'title' => 'Order confirmed',
            'message' => 'Your order '.$data['order_number'].' has been confirmed.',
            'data' => json_encode([
                'order_id' => $data['id'],
                'order_number' => $data['order_number'],
                'total' => $data['total'],
                'currency' => $data['currency'],
            ]),
            'is_read' => false,
        ]);
    }
}
