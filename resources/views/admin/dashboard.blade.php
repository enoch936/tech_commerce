@extends('layouts.admin')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('content')
    <div class="mb-6 flex items-end justify-between gap-4">
        <div>
            <p class="text-[13px] text-zinc-500 dark:text-zinc-400">Store overview and recent activity.</p>
        </div>
        <a href="{{ route('home') }}" class="hidden text-[13px] text-zinc-500 hover:text-zinc-950 sm:inline dark:text-zinc-400 dark:hover:text-zinc-50">View storefront</a>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-card>
            <p class="text-[12px] font-medium text-zinc-500 dark:text-zinc-400">Products</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight text-zinc-950 dark:text-zinc-50">{{ number_format($counts['products']) }}</p>
            <a href="{{ route('admin.products.index') }}" class="mt-3 inline-flex text-[12px] font-medium text-zinc-950 hover:underline dark:text-zinc-50">Manage</a>
        </x-card>
        <x-card>
            <p class="text-[12px] font-medium text-zinc-500 dark:text-zinc-400">Categories</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight text-zinc-950 dark:text-zinc-50">{{ number_format($counts['categories']) }}</p>
            <a href="{{ route('admin.categories.index') }}" class="mt-3 inline-flex text-[12px] font-medium text-zinc-950 hover:underline dark:text-zinc-50">Manage</a>
        </x-card>
        <x-card>
            <p class="text-[12px] font-medium text-zinc-500 dark:text-zinc-400">Orders</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight text-zinc-950 dark:text-zinc-50">{{ number_format($counts['orders']) }}</p>
            <a href="{{ route('admin.orders.index') }}" class="mt-3 inline-flex text-[12px] font-medium text-zinc-950 hover:underline dark:text-zinc-50">View all</a>
        </x-card>
        <x-card>
            <p class="text-[12px] font-medium text-zinc-500 dark:text-zinc-400">Revenue</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight text-zinc-950 dark:text-zinc-50">{{ number_format($revenue, 2) }}</p>
            <p class="mt-3 text-[12px] text-zinc-500 dark:text-zinc-400">Paid and fulfilled orders</p>
        </x-card>
    </div>

    <div class="mt-6 grid gap-4 xl:grid-cols-2">
        <x-card title="Recent orders" description="Latest orders from the store.">
            @if ($recentOrders->isEmpty())
                <p class="text-[13px] text-zinc-500 dark:text-zinc-400">No orders yet.</p>
            @else
                <div class="-mx-5 -mb-5 overflow-x-auto">
                    <table class="min-w-full text-left">
                        <x-table-head :columns="['Order', 'Customer', 'Status', 'Total']" />
                        <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                            @foreach ($recentOrders as $order)
                                <tr class="hover:bg-zinc-50/70 dark:hover:bg-zinc-900/40">
                                    <td class="px-4 py-3 text-[13px] font-medium text-zinc-950 dark:text-zinc-50">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="hover:underline">{{ data_get($order, 'order_number') ?: '#'.$order->getKey() }}</a>
                                    </td>
                                    <td class="px-4 py-3 text-[13px] text-zinc-600 dark:text-zinc-400">{{ data_get($order, 'customer.name') ?? data_get($order, 'email') ?? '-' }}</td>
                                    <td class="px-4 py-3 text-[13px]"><x-badge :type="in_array(data_get($order, 'status'), ['delivered','paid','completed']) ? 'success' : 'neutral'">{{ data_get($order, 'status', 'pending') }}</x-badge></td>
                                    <td class="px-4 py-3 text-[13px] tabular-nums text-zinc-600 dark:text-zinc-400">{{ number_format((float) data_get($order, 'total', 0), 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        <x-card title="Low stock" description="Products that need attention.">
            @if ($lowStock->isEmpty())
                <p class="text-[13px] text-zinc-500 dark:text-zinc-400">All products have healthy stock levels.</p>
            @else
                <ul class="-mx-5 -mb-5 divide-y divide-zinc-100 dark:divide-zinc-800/80">
                    @foreach ($lowStock as $item)
                        <li class="flex items-center justify-between gap-4 px-5 py-3">
                            <span class="text-[13px] font-medium text-zinc-900 dark:text-zinc-100">{{ $item['name'] }}</span>
                            <x-badge type="warning">{{ $item['quantity'] }} left</x-badge>
                        </li>
                    @endforeach
                </ul>
            @endif

            <x-slot:footer>
                <a href="{{ route('admin.inventory.index') }}" class="text-[12px] font-medium text-zinc-950 hover:underline dark:text-zinc-50">Adjust inventory</a>
            </x-slot:footer>
        </x-card>
    </div>
@endsection