<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class DashboardController extends AdminController
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Product::class);

        $counts = [
            'products' => Product::count(),
            'categories' => Category::count(),
            'orders' => Order::count(),
            'users' => User::count(),
        ];

        $revenue = $this->revenue();
        $recentOrders = Order::query()
            ->when($this->hasColumn('orders', 'created_at'), fn ($query) => $query->latest())
            ->limit(5)
            ->get();
        $lowStock = $this->lowStock();

        return view('admin.dashboard', compact('counts', 'revenue', 'recentOrders', 'lowStock'));
    }

    private function revenue(): float
    {
        if (! $this->hasColumn('orders', 'total')) {
            return 0;
        }

        $query = Order::query();

        if ($this->hasColumn('orders', 'status')) {
            $query->whereIn('status', ['paid', 'processing', 'shipped', 'completed', 'delivered']);
        } elseif ($this->hasColumn('orders', 'payment_status')) {
            $query->where('payment_status', 'paid');
        }

        return (float) $query->sum('total');
    }

    private function lowStock()
    {
        $items = collect();

        if (Schema::hasTable('inventories')) {
            $query = Inventory::query();

            if (method_exists(Inventory::class, 'product')) {
                $query->with('product');
            }

            foreach ($query->get() as $inventory) {
                $quantity = (float) data_get($inventory, 'quantity', 0);
                $threshold = (float) (data_get($inventory, 'low_stock_threshold') ?? 5);

                if ($quantity <= $threshold) {
                    $items->push([
                        'name' => data_get($inventory, 'product.name') ?: ('Product #'.data_get($inventory, 'product_id', '')),
                        'quantity' => $quantity,
                    ]);
                }
            }
        }

        if ($items->isEmpty() && $this->hasColumn('products', 'stock')) {
            foreach (Product::where('stock', '<=', 5)->limit(5)->get() as $product) {
                $items->push([
                    'name' => data_get($product, 'name') ?: ('Product #'.data_get($product, 'id', '')),
                    'quantity' => (float) data_get($product, 'stock', 0),
                ]);
            }
        }

        return $items->take(5)->values();
    }
}
