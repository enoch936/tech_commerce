<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\UpdateInventoryRequest;
use App\Models\Inventory;
use App\Models\Product;
use Illuminate\Http\Request;

class InventoryController extends AdminController
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Product::class);

        $query = Inventory::query();

        if (method_exists(Inventory::class, 'product')) {
            $query->with('product');
        }

        if ($request->filled('q') && $this->hasColumn('inventories', 'product_id')) {
            $term = '%'.$request->string('q')->toString().'%';
            $productIds = Product::where('name', 'like', $term)->pluck('id');
            $query->whereIn('product_id', $productIds);
        }

        $inventories = $query
            ->when($this->hasColumn('inventories', 'created_at'), fn ($query) => $query->latest())
            ->paginate(20)
            ->withQueryString();

        return view('admin.inventory.index', compact('inventories'));
    }

    public function update(UpdateInventoryRequest $request, Inventory $inventory)
    {
        $this->authorize('update', new Product());

        $data = [];

        if ($request->has('quantity')) {
            $data['quantity'] = (int) $request->input('quantity');
        }

        if ($request->has('low_stock_threshold') && $this->hasColumn('inventories', 'low_stock_threshold')) {
            $data['low_stock_threshold'] = (int) $request->input('low_stock_threshold');
        }

        if ($data !== []) {
            $inventory->update($data);
        }

        return redirect()->route('admin.inventory.index')->with('success', 'Inventory updated successfully.');
    }
}