<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends AdminController
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Order::class);

        $query = Order::query();

        if ($request->filled('status') && $this->hasColumn('orders', 'status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->toString().'%';

            $query->where(function ($query) use ($term) {
                if ($this->hasColumn('orders', 'order_number')) {
                    $query->orWhere('order_number', 'like', $term);
                }

                if ($this->hasColumn('orders', 'email')) {
                    $query->orWhere('email', 'like', $term);
                }
            });
        }

        $orders = $query
            ->when($this->hasColumn('orders', 'created_at'), fn ($query) => $query->latest())
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show(mixed $order)
    {
        $order = $this->resolve(Order::class, $order);
        $this->authorize('view', $order);

        $items = method_exists($order, 'items') ? $order->items()->get() : collect();

        return view('admin.orders.show', compact('order', 'items'));
    }

    public function updateStatus(UpdateOrderStatusRequest $request, mixed $order)
    {
        $order = $this->resolve(Order::class, $order);
        $this->authorize('updateStatus', $order);

        $order->update($this->attributes($request, 'orders', ['status', 'payment_status', 'tracking_number']));

        return redirect()->route('admin.orders.show', $order)->with('success', 'Order status updated successfully.');
    }
}
