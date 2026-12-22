@extends('layouts.admin')

@section('title', 'Order details')
@section('heading', 'Order details')

@section('content')
    <div class="mb-5 flex items-center justify-between gap-3">
        <a href="{{ route('admin.orders.index') }}" class="text-[13px] font-medium text-zinc-950 underline-offset-4 hover:underline dark:text-zinc-50">Back to orders</a>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.orders.invoice',$order) }}" target="_blank" class="rounded-md border border-zinc-200 px-3 py-1.5 text-[12px] font-medium dark:border-zinc-800">Invoice</a>
            <a href="{{ route('admin.orders.packingSlip',$order) }}" target="_blank" class="rounded-md border border-zinc-200 px-3 py-1.5 text-[12px] font-medium dark:border-zinc-800">Packing slip</a>
            <x-badge :type="data_get($order, 'status') === 'delivered' ? 'success' : 'warning'">{{ data_get($order, 'status', 'pending') }}</x-badge>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="xl:col-span-2 space-y-6">
            <x-card title="Order summary">
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Order number</dt>
                        <dd class="mt-1 text-[13px] text-zinc-950 dark:text-zinc-50">{{ data_get($order, 'order_number') ?: '#'.$order->getKey() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Placed</dt>
                        <dd class="mt-1 text-[13px] text-zinc-950 dark:text-zinc-50">{{ optional(data_get($order, 'created_at'))->format('Y-m-d H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Customer</dt>
                        <dd class="mt-1 text-[13px] text-zinc-950 dark:text-zinc-50">{{ $order->customer_name ?: $order->customer_email ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Payment</dt>
                        <dd class="mt-1 text-[13px] text-zinc-950 dark:text-zinc-50">{{ data_get($order, 'payment_status', '-') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Subtotal</dt>
                        <dd class="mt-1 text-[13px] text-zinc-950 dark:text-zinc-50">{{ number_format((float) data_get($order, 'subtotal', 0), 2) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Total</dt>
                        <dd class="mt-1 text-lg font-semibold text-zinc-950 dark:text-zinc-50">{{ number_format((float) $order->grand_total, 2) }} {{ $order->currency }}</dd>
                    </div>
                </dl>
            </x-card>

            <x-card title="Items">
                @if ($items->isEmpty())
                    <p class="text-[13px] text-zinc-500 dark:text-zinc-400">No line items recorded for this order.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-left">
                            <x-table-head :columns="['Product', 'Quantity', 'Unit price', 'Line total']" />
                            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                                @foreach ($items as $item)
                                    <tr>
                                        <td class="px-4 py-3 text-[13px] font-medium text-zinc-950 dark:text-zinc-50">{{ $item->product_name ?: 'Product #'.$item->product_id }}</td>
                                        <td class="px-4 py-3 text-[13px] text-zinc-600 dark:text-zinc-400">{{ data_get($item, 'quantity', 1) }}</td>
                                        <td class="px-4 py-3 text-[13px] text-zinc-600 dark:text-zinc-400">{{ number_format((float) $item->unit_price, 2) }}</td>
                                        <td class="px-4 py-3 text-[13px] text-zinc-600 dark:text-zinc-400">{{ number_format((float) $item->line_total, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>

        <x-card title="Update status">
            <form method="POST" action="{{ route('admin.orders.updateStatus', $order) }}" class="space-y-5">
                @csrf
                @method('PATCH')

                <select name="status" required class="mt-1 h-9 w-full rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800">
                    @foreach ($allowedNext as $status)
                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                    @endforeach
                </select>
                <x-input name="note" label="Status note" :value="null" />

                <x-button type="submit">Save status</x-button>
            </form>
        </x-card>
    </div>
@endsection
