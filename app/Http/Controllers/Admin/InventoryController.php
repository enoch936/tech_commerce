<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\UpdateInventoryRequest;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InventoryController extends AdminController
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Inventory::class);

        $query = Inventory::query()->with(['product', 'variant']);

        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->toString().'%';
            $query->where(function ($inner) use ($term): void {
                $inner->where('sku', 'like', $term)
                    ->orWhereHas('product', fn ($p) => $p->where('name', 'like', $term));
            });
        }

        $tab = $request->string('tab')->toString();
        if ($tab === 'low') {
            $query->whereColumn('quantity', '<=', 'low_stock_threshold');
        }

        match ($request->string('sort')->toString()) {
            'quantity_desc' => $query->orderByDesc('quantity')->orderByDesc('id'),
            'name' => $query->orderBy(
                Product::query()->select('name')->whereColumn('products.id', 'inventories.product_id')
            ),
            'updated' => $query->latest(),
            default => $query->orderBy('quantity')->orderBy('id'),
        };

        $inventories = $query->paginate(20)->withQueryString();
        $movements = InventoryMovement::query()->with(['inventory.product', 'user'])->latest()->limit(25)->get();

        return view('admin.inventory.index', compact('inventories', 'movements', 'tab'));
    }

    public function update(UpdateInventoryRequest $request, Inventory $inventory): RedirectResponse
    {
        $this->authorize('update', $inventory);

        $data = $request->validated();

        DB::transaction(function () use ($inventory, $data): void {
            $locked = Inventory::query()->lockForUpdate()->findOrFail($inventory->id);
            $before = (int) $locked->quantity;
            $after = (int) $data['quantity'];
            $threshold = isset($data['low_stock_threshold']) ? (int) $data['low_stock_threshold'] : (int) $locked->low_stock_threshold;

            $locked->update([
                'quantity' => $after,
                'low_stock_threshold' => $threshold,
            ]);

            if ($locked->product_variant_id === null && $locked->product) {
                $locked->product->update([
                    'stock_quantity' => $after,
                    'low_stock_threshold' => $threshold,
                    'is_in_stock' => $after > 0,
                ]);
            }

            InventoryMovement::query()->create([
                'inventory_id' => $locked->id,
                'user_id' => Auth::id(),
                'type' => 'adjustment',
                'quantity' => abs($after - $before),
                'quantity_before' => $before,
                'quantity_after' => $after,
                'reference_type' => 'admin',
                'reference_id' => Auth::id(),
                'note' => trim((string) ($data['reason'] ?? 'Manual stock adjustment')),
            ]);

            $this->audit('inventory_adjusted', $locked, ['quantity' => $before], ['quantity' => $after, 'reason' => $data['reason'] ?? null]);
        });

        return redirect()->route('admin.inventory.index')->with('success', 'Inventory adjusted and logged.');
    }
}
