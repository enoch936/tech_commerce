<?php

namespace App\Repositories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class OrderRepository
{
    /** @return LengthAwarePaginator<int, Order> */
    public function forUser(int $userId, int $perPage = 10): LengthAwarePaginator
    {
        return Order::query()->where('user_id', $userId)->latest()->paginate(min(max($perPage, 1), 100));
    }

    public function find(int $id): ?Order
    {
        return Order::query()->where('id', $id)->first();
    }

    public function findForUser(int $userId, int $id): ?Order
    {
        return Order::query()->where('user_id', $userId)->where('id', $id)->first();
    }

    public function findByNumber(string $number): ?Order
    {
        return Order::query()->where('order_number', $number)->first();
    }

    public function lock(int $id): ?Order
    {
        return Order::query()->where('id', $id)->lockForUpdate()->first();
    }

    public function create(array $data): Order
    {
        return Order::query()->create($data);
    }

    public function update(Order $order, array $data): Order
    {
        $order->update($data);

        return $order;
    }

    public function items(int $orderId): Collection
    {
        return OrderItem::query()->where('order_id', $orderId)->orderBy('id')->get();
    }

    public function addItem(array $data): OrderItem
    {
        return OrderItem::query()->create($data);
    }

    public function addStatusHistory(array $data): OrderStatusHistory
    {
        return OrderStatusHistory::query()->create($data);
    }

    public function statusHistory(int $orderId): Collection
    {
        return OrderStatusHistory::query()->where('order_id', $orderId)->latest()->get();
    }
}
