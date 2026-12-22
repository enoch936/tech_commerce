<?php

namespace App\Services;

use App\Models\ContactMessage;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;

class AdminNotificationService
{
    public function orderPlaced(Order $order): void
    {
        $this->notify(
            'order_placed',
            'New order received',
            'Order '.$order->order_number.' was placed.',
            ['order_id' => $order->id],
            route('admin.orders.show', $order)
        );
    }

    public function orderStatusChanged(Order $order): void
    {
        $this->notify(
            'order_status_changed',
            'Order status updated',
            'Order '.$order->order_number.' is now '.$order->status.'.',
            ['order_id' => $order->id, 'status' => $order->status],
            route('admin.orders.show', $order)
        );
    }

    public function contactMessageReceived(ContactMessage $message): void
    {
        $this->notify(
            'contact_message_received',
            'New customer message',
            'A message was received from '.$message->name.'.',
            ['message_id' => $message->id],
            route('admin.messages.index')
        );
    }

    public function inventoryLow(Inventory $inventory): void
    {
        /** @var Product|null $product */
        $product = $inventory->product;
        $productName = $product->name ?? $inventory->sku ?? 'An item';

        $this->notify(
            'inventory_low',
            'Low stock alert',
            $productName.' has '.$inventory->quantity.' units remaining.',
            ['inventory_id' => $inventory->id, 'product_id' => $inventory->product_id],
            route('admin.inventory.index')
        );
    }

    public function reviewReceived(Review $review): void
    {
        $this->notify(
            'review_received',
            'Review awaiting approval',
            'A new '.$review->rating.'-star product review needs attention.',
            ['review_id' => $review->id],
            route('admin.reviews.index')
        );
    }

    private function notify(string $type, string $title, string $message, array $data, string $url): void
    {
        $actorId = auth()->id();
        $recipients = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->whereIn('slug', ['admin', 'staff']))
            ->when($actorId !== null, fn ($query) => $query->where('users.id', '<>', $actorId))
            ->get(['users.id']);

        foreach ($recipients as $recipient) {
            $recipient->notifications()->create([
                'type' => 'admin_'.$type,
                'channel' => 'admin',
                'title' => $title,
                'message' => $message,
                'data' => $data + ['url' => $url],
            ]);
        }
    }
}
