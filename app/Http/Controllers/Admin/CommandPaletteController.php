<?php

namespace App\Http\Controllers\Admin;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommandPaletteController extends AdminController
{
    public function search(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Product::class);

        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json(['results' => []]);
        }

        $term = '%'.$q.'%';
        $results = [];

        foreach (Product::query()->where('name', 'like', $term)->orWhere('sku', 'like', $term)->limit(5)->get(['id', 'name', 'sku']) as $p) {
            $results[] = ['type' => 'Product', 'label' => $p->name, 'meta' => $p->sku ?: '#'.$p->id, 'url' => route('admin.products.edit', $p)];
        }

        foreach (Order::query()->where('order_number', 'like', $term)->orWhere('customer_email', 'like', $term)->limit(5)->get(['id', 'order_number', 'customer_email']) as $o) {
            $results[] = ['type' => 'Order', 'label' => $o->order_number, 'meta' => $o->customer_email, 'url' => route('admin.orders.show', $o)];
        }

        foreach (User::query()->where('name', 'like', $term)->orWhere('email', 'like', $term)->limit(5)->get(['id', 'name', 'email']) as $u) {
            $results[] = ['type' => 'Customer', 'label' => $u->name, 'meta' => $u->email, 'url' => route('admin.users.show', $u)];
        }

        return response()->json(['results' => $results]);
    }
}
