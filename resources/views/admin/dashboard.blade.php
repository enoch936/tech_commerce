@extends('layouts.admin')
@section('title','Dashboard')
@section('heading','Dashboard')
@section('content')
@php
    $maxRevenue = max([1.0, ...array_map('floatval', $stats['daily_values'])]);
    $statusTotal = max(1, array_sum($stats['orders_by_status']));
    $chartCount = count($stats['daily_labels']);
    $chartTicks = array_unique([0, (int) floor(($chartCount - 1) / 3), (int) floor(($chartCount - 1) * 2 / 3), $chartCount - 1]);
    $categoryMax = max([1.0, ...array_map(fn ($category) => (float) $category->total, $stats['sales_by_category'])]);
@endphp

<div class="mb-6 flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
    <div>
        <p class="text-[13px] text-zinc-500">{{ now()->format('l, F j, Y') }}</p>
        <p class="mt-1 text-[13px] text-zinc-600 dark:text-zinc-400">Store performance and actions for {{ $rangeLabel }}.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.products.create') }}" class="inline-flex h-9 items-center rounded-md bg-zinc-950 px-3 text-[12px] font-semibold text-white transition hover:bg-zinc-700 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200">Add product</a>
        <a href="{{ route('admin.orders.create') }}" class="inline-flex h-9 items-center rounded-md border border-zinc-200 bg-white px-3 text-[12px] font-medium text-zinc-700 transition hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300 dark:hover:bg-zinc-900">Create order</a>
        <a href="{{ route('home') }}" class="inline-flex h-9 items-center rounded-md border border-zinc-200 bg-white px-3 text-[12px] font-medium text-zinc-700 transition hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300 dark:hover:bg-zinc-900">View store</a>
    </div>
</div>

<form method="GET" action="{{ route('admin.dashboard') }}" x-data="{ range: @js($range) }" class="mb-6 flex flex-wrap items-end gap-3 rounded-xl border border-zinc-200/80 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-950">
    <label for="dashboard-range" class="flex flex-col gap-1 text-[11px] font-medium text-zinc-500">
        Reporting period
        <select id="dashboard-range" name="range" x-model="range" class="h-9 min-w-36 rounded-md border border-zinc-200 bg-white px-3 text-[13px] text-zinc-900 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-100">
            <option value="today">Today</option>
            <option value="7d">Last 7 days</option>
            <option value="30d">Last 30 days</option>
            <option value="month">This month</option>
            <option value="custom">Custom range</option>
        </select>
    </label>
    <div x-cloak x-show="range === 'custom'" class="flex flex-wrap items-end gap-3">
        <label for="dashboard-from" class="flex flex-col gap-1 text-[11px] font-medium text-zinc-500">
            From
            <input id="dashboard-from" type="date" name="from" value="{{ $start }}" :disabled="range !== 'custom'" class="h-9 rounded-md border border-zinc-200 bg-white px-3 text-[13px] text-zinc-900 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-100">
        </label>
        <label for="dashboard-to" class="flex flex-col gap-1 text-[11px] font-medium text-zinc-500">
            To
            <input id="dashboard-to" type="date" name="to" value="{{ $end }}" :disabled="range !== 'custom'" class="h-9 rounded-md border border-zinc-200 bg-white px-3 text-[13px] text-zinc-900 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-100">
        </label>
    </div>
    <button type="submit" class="h-9 rounded-md border border-zinc-200 bg-zinc-50 px-3 text-[12px] font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800">Apply</button>
</form>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach([
        ['label' => 'Paid order value', 'value' => number_format((float) $stats['gross_sales'], 2), 'suffix' => 'ETB', 'delta' => $stats['gross_delta'], 'hint' => 'Compared with prior period'],
        ['label' => 'Net revenue', 'value' => number_format((float) $stats['net_revenue'], 2), 'suffix' => 'ETB', 'delta' => null, 'hint' => number_format((float) $stats['refunds'], 2).' ETB refunded'],
        ['label' => 'Orders', 'value' => number_format((int) $stats['orders_count']), 'suffix' => '', 'delta' => $stats['orders_delta'], 'hint' => 'Compared with prior period'],
        ['label' => 'Average paid order', 'value' => number_format((float) $stats['aov'], 2), 'suffix' => 'ETB', 'delta' => null, 'hint' => number_format((int) $stats['new_customers']).' new accounts'],
    ] as $metric)
        <x-card>
            <p class="text-[12px] font-medium text-zinc-500 dark:text-zinc-400">{{ $metric['label'] }}</p>
            <div class="mt-2 flex items-baseline gap-1.5">
                <p class="text-2xl font-semibold tracking-tight text-zinc-950 dark:text-zinc-50">{{ $metric['value'] }}</p>
                @if($metric['suffix'] !== '')
                    <span class="text-[11px] font-medium text-zinc-400">{{ $metric['suffix'] }}</span>
                @endif
            </div>
            <p class="mt-2 text-[11px] text-zinc-500 dark:text-zinc-400">
                @if($metric['delta'] !== null)
                    <span class="font-semibold {{ $metric['delta'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                        {{ $metric['delta'] > 0 ? '+' : '' }}{{ number_format((float) $metric['delta'], 1) }}%
                    </span>
                    <span>{{ $metric['hint'] }}</span>
                @else
                    {{ $metric['hint'] }}
                @endif
            </p>
        </x-card>
    @endforeach
</div>

<div class="mt-6 grid gap-4 xl:grid-cols-3">
    <x-card title="Revenue trend" description="Paid order value by day · {{ $rangeLabel }}" class="xl:col-span-2">
        <div class="mb-4 flex items-center justify-between">
            <p class="text-xl font-semibold tracking-tight">{{ number_format((float) $stats['gross_sales'], 2) }} <span class="text-[11px] font-medium text-zinc-400">ETB</span></p>
            <a href="{{ route('admin.reports.index') }}" class="text-[12px] font-medium text-zinc-600 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-zinc-100">View reports <span aria-hidden="true">→</span></a>
        </div>
        <div role="img" aria-label="Revenue chart for {{ $rangeLabel }}" class="flex h-48 items-end gap-1 border-b border-zinc-100 pt-3 dark:border-zinc-800 sm:h-56">
            @foreach($stats['daily_values'] as $index => $value)
                <div class="flex h-full min-w-1 flex-1 items-end" title="{{ $stats['daily_labels'][$index] }}: {{ number_format((float) $value, 2) }} ETB">
                    <div class="w-full rounded-t-sm bg-emerald-600 transition hover:bg-emerald-500 dark:bg-emerald-500 dark:hover:bg-emerald-400" style="height: {{ max(2, ((float) $value / $maxRevenue) * 100) }}%"></div>
                </div>
            @endforeach
        </div>
        <div class="mt-2 flex justify-between text-[10px] text-zinc-400">
            @foreach($stats['daily_labels'] as $index => $label)
                @if(in_array($index, $chartTicks, true))
                    <span>{{ \Illuminate\Support\Carbon::parse($label)->format('M j') }}</span>
                @endif
            @endforeach
        </div>
    </x-card>

    <x-card title="Orders by status" description="{{ number_format(array_sum($stats['orders_by_status'])) }} orders in this period">
        @if(count($stats['orders_by_status']))
            <div class="space-y-4">
                @foreach($stats['orders_by_status'] as $status => $count)
                    @php
                        $statusTone = match ($status) {
                            'paid', 'delivered' => 'success',
                            'pending', 'processing', 'shipped' => 'warning',
                            'cancelled', 'failed' => 'danger',
                            default => 'neutral',
                        };
                    @endphp
                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-3 text-[12px]">
                            <x-badge :type="$statusTone">{{ ucfirst($status) }}</x-badge>
                            <span class="font-medium tabular-nums text-zinc-700 dark:text-zinc-300">{{ number_format($count) }} <span class="text-zinc-400">({{ number_format(($count / $statusTotal) * 100, 0) }}%)</span></span>
                        </div>
                        <div class="h-1.5 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-900">
                            <div class="h-full rounded-full bg-zinc-800 dark:bg-zinc-300" style="width: {{ max(2, ($count / $statusTotal) * 100) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="py-8 text-center text-[13px] text-zinc-500">No orders in this period.</p>
        @endif
    </x-card>
</div>

<div class="mt-6 grid gap-4 xl:grid-cols-3">
    <x-card title="Top products" description="Best-selling items in this period" class="xl:col-span-2">
        @forelse($stats['top_products'] as $product)
            <div class="flex items-center justify-between gap-4 border-b border-zinc-100 py-3 last:border-0 dark:border-zinc-800">
                <div class="min-w-0">
                    <p class="truncate text-[13px] font-medium text-zinc-900 dark:text-zinc-100">{{ $product->product_name }}</p>
                    <p class="mt-0.5 text-[11px] text-zinc-500">{{ number_format((int) $product->units) }} units sold</p>
                </div>
                <p class="shrink-0 text-right text-[13px] font-semibold tabular-nums">{{ number_format((float) $product->revenue, 2) }} <span class="text-[10px] font-medium text-zinc-400">ETB</span></p>
            </div>
        @empty
            <p class="py-8 text-center text-[13px] text-zinc-500">Product sales will appear here when an order is paid.</p>
        @endforelse
    </x-card>

    <x-card title="Sales by category" description="Revenue mix for this period">
        @forelse($stats['sales_by_category'] as $category)
            <div class="mb-4 last:mb-0">
                <div class="mb-1.5 flex justify-between gap-3 text-[12px]">
                    <span class="truncate text-zinc-600 dark:text-zinc-400">{{ $category->category }}</span>
                    <span class="shrink-0 font-medium tabular-nums">{{ number_format((float) $category->total, 2) }} ETB</span>
                </div>
                <div class="h-1.5 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-900">
                    <div class="h-full rounded-full bg-emerald-600 dark:bg-emerald-500" style="width: {{ max(2, ((float) $category->total / $categoryMax) * 100) }}%"></div>
                </div>
            </div>
        @empty
            <p class="py-8 text-center text-[13px] text-zinc-500">Category performance will appear here after sales.</p>
        @endforelse
    </x-card>
</div>

<div class="mt-6 grid gap-4 xl:grid-cols-3">
    <x-card title="Recent orders" description="Latest orders across the store" class="xl:col-span-2">
        <div class="-mx-5 -mb-5 divide-y divide-zinc-100 dark:divide-zinc-800">
            @forelse($recentOrders as $order)
                @php
                    $orderTone = match ($order->status) {
                        'paid', 'delivered' => 'success',
                        'pending', 'processing', 'shipped' => 'warning',
                        'cancelled', 'failed' => 'danger',
                        default => 'neutral',
                    };
                @endphp
                <a href="{{ route('admin.orders.show', $order) }}" class="flex items-center justify-between gap-4 px-5 py-3 transition hover:bg-zinc-50 dark:hover:bg-zinc-900">
                    <div class="min-w-0">
                        <p class="truncate text-[13px] font-medium">{{ $order->order_number }}</p>
                        <p class="mt-0.5 truncate text-[11px] text-zinc-500">{{ $order->customer_name ?: $order->customer_email ?: 'Guest customer' }} · {{ optional($order->created_at)->diffForHumans() }}</p>
                    </div>
                    <div class="shrink-0 text-right">
                        <p class="mb-1 text-[12px] font-semibold tabular-nums">{{ number_format((float) $order->grand_total, 2) }} ETB</p>
                        <x-badge :type="$orderTone">{{ ucfirst($order->status) }}</x-badge>
                    </div>
                </a>
            @empty
                <p class="px-5 py-8 text-center text-[13px] text-zinc-500">No orders have been placed yet.</p>
            @endforelse
        </div>
    </x-card>

    <x-card title="Low stock" description="Products at or below their reorder threshold">
        <div class="-mx-5 -mb-5 divide-y divide-zinc-100 dark:divide-zinc-800">
            @forelse($lowStock as $item)
                <a href="{{ $item->product ? route('admin.products.edit', $item->product) : route('admin.inventory.index') }}" class="flex items-center justify-between gap-3 px-5 py-3 transition hover:bg-zinc-50 dark:hover:bg-zinc-900">
                    <div class="min-w-0">
                        <p class="truncate text-[13px] font-medium">{{ $item->product?->name ?: 'Unknown product' }}</p>
                        <p class="mt-0.5 text-[11px] text-zinc-500">{{ $item->sku ?: 'No SKU' }} · threshold {{ $item->low_stock_threshold }}</p>
                    </div>
                    <x-badge type="warning">{{ $item->quantity }} left</x-badge>
                </a>
            @empty
                <p class="px-5 py-8 text-center text-[13px] text-zinc-500">All tracked stock levels are healthy.</p>
            @endforelse
        </div>
    </x-card>
</div>

<div class="mt-6 grid gap-4 xl:grid-cols-2">
    <x-card title="Pending payments" description="Latest payments that still need confirmation">
        <div class="-mx-5 -mb-5 divide-y divide-zinc-100 dark:divide-zinc-800">
            @forelse($pendingPayments as $payment)
                <div class="flex items-center justify-between gap-4 px-5 py-3">
                    <div class="min-w-0">
                        <p class="truncate text-[13px] font-medium">{{ $payment->order?->order_number ?: $payment->payment_number }}</p>
                        <p class="mt-0.5 text-[11px] text-zinc-500">{{ ucfirst(str_replace('_', ' ', $payment->payment_gateway ?: $payment->method ?: 'payment')) }} · {{ optional($payment->created_at)->diffForHumans() }}</p>
                    </div>
                    <p class="shrink-0 text-[12px] font-semibold tabular-nums">{{ number_format((float) $payment->amount, 2) }} {{ $payment->currency }}</p>
                </div>
            @empty
                <p class="px-5 py-8 text-center text-[13px] text-zinc-500">No pending payments.</p>
            @endforelse
        </div>
    </x-card>

    <x-card title="Failed payments" description="Latest payment attempts that need review">
        <div class="-mx-5 -mb-5 divide-y divide-zinc-100 dark:divide-zinc-800">
            @forelse($failedPayments as $payment)
                <div class="flex items-center justify-between gap-4 px-5 py-3">
                    <div class="min-w-0">
                        <p class="truncate text-[13px] font-medium">{{ $payment->order?->order_number ?: $payment->payment_number }}</p>
                        <p class="mt-0.5 text-[11px] text-zinc-500">{{ ucfirst(str_replace('_', ' ', $payment->payment_gateway ?: $payment->method ?: 'payment')) }} · {{ optional($payment->failed_at ?: $payment->created_at)->diffForHumans() }}</p>
                    </div>
                    <p class="shrink-0 text-[12px] font-semibold tabular-nums">{{ number_format((float) $payment->amount, 2) }} {{ $payment->currency }}</p>
                </div>
            @empty
                <p class="px-5 py-8 text-center text-[13px] text-zinc-500">No failed payments.</p>
            @endforelse
        </div>
    </x-card>
</div>

<div class="mt-6 grid gap-4 xl:grid-cols-3">
    <x-card title="Recent activity" description="Latest actions recorded in the audit trail" class="xl:col-span-2">
        @forelse($recentActivity as $activity)
            <div class="flex items-start justify-between gap-4 border-b border-zinc-100 py-3 last:border-0 dark:border-zinc-800">
                <div class="min-w-0">
                    <p class="text-[13px] font-medium">{{ ucwords(str_replace(['_', '.'], ' ', $activity->event)) }}</p>
                    <p class="mt-0.5 truncate text-[11px] text-zinc-500">{{ $activity->user?->name ?: 'System' }} · {{ $activity->auditable_type ? class_basename($activity->auditable_type) : 'General' }}</p>
                </div>
                <span class="shrink-0 text-[11px] text-zinc-400">{{ optional($activity->created_at)->diffForHumans() }}</span>
            </div>
        @empty
            <p class="py-8 text-center text-[13px] text-zinc-500">Recorded admin activity will appear here.</p>
        @endforelse
        <x-slot:footer>
            <a href="{{ route('admin.audit.index') }}" class="text-[12px] font-medium text-zinc-600 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-zinc-100">Open audit trail <span aria-hidden="true">→</span></a>
        </x-slot:footer>
    </x-card>

    <x-card title="Store snapshot" description="Current catalog and customer totals">
        <div class="grid grid-cols-2 gap-3">
            <a href="{{ route('admin.products.index') }}" class="rounded-lg border border-zinc-200 p-3 transition hover:border-zinc-400 dark:border-zinc-800 dark:hover:border-zinc-600">
                <p class="text-[11px] text-zinc-500">Products</p><p class="mt-1 text-xl font-semibold">{{ number_format($counts['products']) }}</p>
            </a>
            <a href="{{ route('admin.categories.index') }}" class="rounded-lg border border-zinc-200 p-3 transition hover:border-zinc-400 dark:border-zinc-800 dark:hover:border-zinc-600">
                <p class="text-[11px] text-zinc-500">Categories</p><p class="mt-1 text-xl font-semibold">{{ number_format($counts['categories']) }}</p>
            </a>
            <a href="{{ route('admin.orders.index') }}" class="rounded-lg border border-zinc-200 p-3 transition hover:border-zinc-400 dark:border-zinc-800 dark:hover:border-zinc-600">
                <p class="text-[11px] text-zinc-500">All orders</p><p class="mt-1 text-xl font-semibold">{{ number_format($counts['orders']) }}</p>
            </a>
            <a href="{{ route('admin.users.index') }}" class="rounded-lg border border-zinc-200 p-3 transition hover:border-zinc-400 dark:border-zinc-800 dark:hover:border-zinc-600">
                <p class="text-[11px] text-zinc-500">Accounts</p><p class="mt-1 text-xl font-semibold">{{ number_format($counts['users']) }}</p>
            </a>
        </div>
        <div class="mt-5 border-t border-zinc-100 pt-4 dark:border-zinc-800">
            <p class="text-[11px] font-medium uppercase tracking-wide text-zinc-400">Revenue checkpoints</p>
            <div class="mt-3 space-y-2.5 text-[12px]">
                <div class="flex justify-between gap-3"><span class="text-zinc-500">Today</span><span class="font-semibold tabular-nums">{{ number_format((float) $stats['revenue_today'], 2) }} ETB</span></div>
                <div class="flex justify-between gap-3"><span class="text-zinc-500">This month</span><span class="font-semibold tabular-nums">{{ number_format((float) $stats['revenue_month'], 2) }} ETB</span></div>
                <div class="flex justify-between gap-3"><span class="text-zinc-500">All time</span><span class="font-semibold tabular-nums">{{ number_format((float) $stats['revenue_total'], 2) }} ETB</span></div>
            </div>
        </div>
        <div class="mt-5 border-t border-zinc-100 pt-4 dark:border-zinc-800">
            <p class="text-[11px] font-medium uppercase tracking-wide text-zinc-400">Period adjustments</p>
            <div class="mt-3 space-y-2.5 text-[12px]">
                <div class="flex justify-between gap-3"><span class="text-zinc-500">Discounts</span><span class="font-medium tabular-nums">{{ number_format((float) $stats['discounts'], 2) }} ETB</span></div>
                <div class="flex justify-between gap-3"><span class="text-zinc-500">Shipping collected</span><span class="font-medium tabular-nums">{{ number_format((float) $stats['shipping'], 2) }} ETB</span></div>
                <div class="flex justify-between gap-3"><span class="text-zinc-500">Tax collected</span><span class="font-medium tabular-nums">{{ number_format((float) $stats['tax'], 2) }} ETB</span></div>
            </div>
        </div>
        <div class="mt-5 border-t border-zinc-100 pt-4 dark:border-zinc-800">
            <p class="text-[11px] font-medium uppercase tracking-wide text-zinc-400">Payment mix</p>
            @forelse($stats['payment_split'] as $gateway => $count)
                <div class="mt-2 flex justify-between gap-3 text-[12px]">
                    <span class="truncate text-zinc-500">{{ ucfirst(str_replace('_', ' ', $gateway ?: 'other')) }}</span>
                    <span class="shrink-0 font-medium tabular-nums">{{ number_format($count) }} payments</span>
                </div>
            @empty
                <p class="mt-2 text-[12px] text-zinc-500">No payments in this period.</p>
            @endforelse
        </div>
    </x-card>
</div>
@endsection
