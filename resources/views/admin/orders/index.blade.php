@extends('layouts.admin')

@section('title', 'Orders')
@section('heading', 'Orders')

@section('page-actions')
    <x-button href="{{ route('admin.orders.create') }}" icon="plus">Create order</x-button>
@endsection

@section('content')
    <form method="GET" action="{{ route('admin.orders.index') }}" class="mb-5 flex flex-col gap-2 sm:flex-row sm:flex-wrap" role="search">
        <div>
            <label for="q" class="sr-only">Search orders</label>
            <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Order number or email" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] text-zinc-950 shadow-sm outline-none placeholder:text-zinc-400 focus-visible:ring-1 focus-visible:ring-zinc-950 dark:border-zinc-800 dark:text-zinc-50 dark:focus-visible:ring-zinc-300">
        </div>
        <div>
            <label for="status" class="sr-only">Filter by status</label>
            <select id="status" name="status" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] text-zinc-950 shadow-sm outline-none placeholder:text-zinc-400 focus-visible:ring-1 focus-visible:ring-zinc-950 dark:border-zinc-800 dark:text-zinc-50 dark:focus-visible:ring-zinc-300">
                <option value="">All statuses</option>
                @foreach (\App\Enums\OrderStatus::values() as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </div>
        <select name="payment_status" aria-label="Filter by payment status" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800">
            <option value="">Any payment</option>
            @foreach (['unpaid', 'pending', 'paid', 'failed', 'refunded'] as $paymentStatus)
                <option value="{{ $paymentStatus }}" @selected(request('payment_status') === $paymentStatus)>{{ ucfirst($paymentStatus) }}</option>
            @endforeach
        </select>
        <label class="sr-only" for="from">From date</label>
        <input id="from" name="from" type="date" value="{{ request('from') }}" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800 dark:text-zinc-50">
        <label class="sr-only" for="to">To date</label>
        <input id="to" name="to" type="date" value="{{ request('to') }}" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800 dark:text-zinc-50">
        <select name="sort" aria-label="Sort orders" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800">
            <option value="">Newest</option>
            <option value="oldest" @selected(request('sort') === 'oldest')>Oldest</option>
            <option value="total_asc" @selected(request('sort') === 'total_asc')>Total low–high</option>
            <option value="total_desc" @selected(request('sort') === 'total_desc')>Total high–low</option>
        </select>
        <x-button type="submit" class="">Filter</x-button>
    </form>

    <x-card>
        @if ($orders->isEmpty())
            <p class="text-[13px] text-zinc-500 dark:text-zinc-400">No orders found.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-left">
                    <x-table-head :columns="['Order', 'Customer', 'Total', 'Status', 'Payment', 'Placed']">
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Actions</th>
                    </x-table-head>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                        @foreach ($orders as $order)
                            <tr>
                                <td class="px-4 py-3 text-[13px] font-medium text-zinc-950 dark:text-zinc-50">{{ data_get($order, 'order_number') ?: '#'.$order->getKey() }}</td>
                                <td class="px-4 py-3 text-[13px] text-zinc-600 dark:text-zinc-400">{{ $order->customer_name ?: $order->customer_email ?: '-' }}</td>
                                <td class="px-4 py-3 text-[13px] text-zinc-600 dark:text-zinc-400">{{ number_format((float) $order->grand_total, 2) }} {{ $order->currency }}</td>
                                <td class="px-4 py-3 text-[13px]"><x-badge :type="data_get($order, 'status') === 'delivered' ? 'success' : 'warning'">{{ data_get($order, 'status', 'pending') }}</x-badge></td>
                                <td class="px-4 py-3 text-[13px] text-zinc-600 dark:text-zinc-400">{{ data_get($order, 'payment_status', '-') }}</td>
                                <td class="px-4 py-3 text-[13px] text-zinc-600 dark:text-zinc-400">{{ optional(data_get($order, 'created_at'))->format('Y-m-d') }}</td>
                                <td class="px-4 py-3 text-right text-[13px]">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-medium text-zinc-950 underline-offset-4 hover:underline dark:text-zinc-50">View</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <x-pagination :paginator="$orders" />
    </x-card>
@endsection
