@extends('layouts.admin')

@section('title', 'Inventory')
@section('heading', 'Inventory')

@section('content')
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[13px] text-zinc-500 dark:text-zinc-400">Track stock levels and update quantities.</p>
        </div>
        <form method="GET" action="{{ route('admin.inventory.index') }}" class="flex flex-wrap items-center gap-2" role="search">
            <label for="q" class="sr-only">Search inventory by product name</label>
            <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Search product..." class="h-9 w-full rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] text-zinc-950 shadow-sm outline-none placeholder:text-zinc-400 focus-visible:ring-1 focus-visible:ring-zinc-950 sm:w-64 dark:border-zinc-800 dark:text-zinc-50 dark:focus-visible:ring-zinc-300">
            <select name="tab" aria-label="Filter inventory" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800">
                <option value="" @selected($tab !== 'low')>All stock</option>
                <option value="low" @selected($tab === 'low')>Low stock</option>
            </select>
            <select name="sort" aria-label="Sort inventory" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800">
                <option value="">Quantity low–high</option>
                <option value="quantity_desc" @selected(request('sort') === 'quantity_desc')>Quantity high–low</option>
                <option value="name" @selected(request('sort') === 'name')>Product name</option>
                <option value="updated" @selected(request('sort') === 'updated')>Recently updated</option>
            </select>
            <x-button type="submit" variant="secondary">Search</x-button>
        </form>
    </div>

    <x-card>
        @if ($inventories->isEmpty())
            <div class="p-8 text-center">
                <p class="text-[13px] text-zinc-500 dark:text-zinc-400">No inventory records found.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-left">
                    <x-table-head :columns="['Product', 'SKU', 'Quantity', 'Threshold', 'Updated', 'Status']" />
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                        @foreach ($inventories as $inventory)
                            @php
                                $quantity = (float) data_get($inventory, 'quantity', 0);
                                $threshold = (float) (data_get($inventory, 'low_stock_threshold') ?? 5);
                            @endphp
                            <tr class="hover:bg-zinc-50/70 dark:hover:bg-zinc-900/40">
                                <td class="px-4 py-3 text-[13px] font-medium text-zinc-950 dark:text-zinc-50">{{ data_get($inventory, 'product.name') ?: 'Product #'.data_get($inventory, 'product_id', '') }}</td>
                                <td class="px-4 py-3 text-[13px] font-mono text-[12px] text-zinc-500 dark:text-zinc-400">{{ data_get($inventory, 'product.sku', '-') }}</td>
                                <td class="px-4 py-3">
                                    <form method="POST" action="{{ route('admin.inventory.update', $inventory) }}" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <label for="quantity-{{ $inventory->getKey() }}" class="sr-only">Quantity for {{ data_get($inventory, 'product.name') ?: 'product '.$inventory->getKey() }}</label>
                                        <input id="quantity-{{ $inventory->getKey() }}" name="quantity" type="number" min="0" step="1" value="{{ $quantity }}" class="h-8 w-24 rounded-md border border-zinc-200 bg-transparent px-2 text-[13px] tabular-nums text-zinc-950 shadow-sm outline-none focus-visible:ring-1 focus-visible:ring-zinc-950 dark:border-zinc-800 dark:text-zinc-50 dark:focus-visible:ring-zinc-300">
                                        <x-button type="submit" variant="secondary">Save</x-button>
                                    </form>
                                </td>
                                <td class="px-4 py-3 text-[13px] tabular-nums text-zinc-500 dark:text-zinc-400">{{ $threshold }}</td>
                                <td class="px-4 py-3 text-[13px] text-zinc-500 dark:text-zinc-400">{{ optional(data_get($inventory, 'updated_at'))->format('Y-m-d') }}</td>
                                <td class="px-4 py-3 text-[13px]">
                                    <x-badge :type="$quantity <= $threshold ? 'warning' : 'success'">{{ $quantity <= $threshold ? 'Low stock' : 'In stock' }}</x-badge>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-5 pb-4">
                <x-pagination :paginator="$inventories" />
            </div>
        @endif
    </x-card>
@endsection