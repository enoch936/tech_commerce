@extends('layouts.admin')
@section('title','Finance')
@section('heading','Finance')
@section('content')
<div class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-card><p class="text-[12px] text-zinc-500">Gross sales</p><p class="mt-2 text-xl font-semibold">{{ number_format($grossSales,2) }}</p></x-card>
    <x-card><p class="text-[12px] text-zinc-500">Discounts</p><p class="mt-2 text-xl font-semibold">{{ number_format($discounts,2) }}</p></x-card>
    <x-card><p class="text-[12px] text-zinc-500">Refunds</p><p class="mt-2 text-xl font-semibold">{{ number_format($refundTotal,2) }}</p></x-card>
    <x-card><p class="text-[12px] text-zinc-500">Net revenue</p><p class="mt-2 text-xl font-semibold">{{ number_format($netRevenue,2) }}</p></x-card>
</div>
<div class="mb-4 flex justify-end"><a href="{{ route('admin.finance.export') }}" class="rounded-md border border-zinc-200 px-3 py-2 text-[13px] font-medium dark:border-zinc-800">Export CSV</a></div>
<x-card title="Transactions">
<form method="GET" action="{{ route('admin.finance.index') }}" role="search" class="mb-4 flex flex-wrap items-center gap-2">
    <label for="q" class="sr-only">Search transactions</label>
    <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Payment or order number" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800 dark:text-zinc-50">
    <select name="status" aria-label="Filter payment status" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800"><option value="">All statuses</option>@foreach(\App\Enums\PaymentStatus::values() as $paymentStatus)<option value="{{ $paymentStatus }}" @selected($status === $paymentStatus)>{{ ucfirst($paymentStatus) }}</option>@endforeach</select>
    <label for="from" class="sr-only">From date</label><input id="from" name="from" type="date" value="{{ request('from') }}" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800 dark:text-zinc-50">
    <label for="to" class="sr-only">To date</label><input id="to" name="to" type="date" value="{{ request('to') }}" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800 dark:text-zinc-50">
    <select name="sort" aria-label="Sort transactions" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800"><option value="">Newest</option><option value="oldest" @selected(request('sort') === 'oldest')>Oldest</option><option value="amount_asc" @selected(request('sort') === 'amount_asc')>Amount low–high</option><option value="amount_desc" @selected(request('sort') === 'amount_desc')>Amount high–low</option></select>
    <x-button type="submit" variant="secondary">Filter</x-button>
</form>
<div class="overflow-x-auto"><table class="min-w-full text-left"><x-table-head :columns="['Payment','Order','Gateway','Amount','Status','Date']"/><tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
@forelse($transactions as $payment)<tr><td class="px-4 py-3 text-[13px]">{{ $payment->payment_number }}</td><td class="px-4 py-3 text-[13px]">{{ $payment->order?->order_number }}</td><td class="px-4 py-3 text-[13px]">{{ $payment->payment_gateway }}</td><td class="px-4 py-3 text-[13px]">{{ number_format((float)$payment->amount,2) }} {{ $payment->currency }}</td><td class="px-4 py-3"><x-badge :type="$payment->status==='paid'?'success':($payment->status==='failed'?'warning':'neutral')">{{ $payment->status }}</x-badge></td><td class="px-4 py-3 text-[13px]">{{ optional($payment->created_at)->format('Y-m-d H:i') }}</td></tr>@empty<tr><td colspan="6" class="px-4 py-8 text-center text-[13px] text-zinc-500">No transactions found.</td></tr>@endforelse
</tbody></table></div><x-pagination :paginator="$transactions"/>
</x-card>
@endsection
