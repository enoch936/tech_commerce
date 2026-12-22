@extends('layouts.admin')
@section('title','Reports')
@section('heading','Reports')
@section('content')
<div class="mb-4 flex gap-2"><a href="{{ route('admin.reports.export','sales') }}" class="rounded-md border border-zinc-200 px-3 py-2 text-[13px] dark:border-zinc-800">Export sales</a><a href="{{ route('admin.reports.export','low-stock') }}" class="rounded-md border border-zinc-200 px-3 py-2 text-[13px] dark:border-zinc-800">Export low stock</a></div>
<div class="grid gap-6 lg:grid-cols-2">
<x-card title="Best sellers"><div class="divide-y divide-zinc-100 dark:divide-zinc-800">@forelse($bestSellers as $row)<div class="flex justify-between py-3"><p class="text-[13px]">{{ $row->product_name }}</p><p class="text-[13px]">{{ $row->units }} units · {{ number_format((float)$row->revenue,2) }}</p></div>@empty<p class="text-[13px] text-zinc-500">No sales yet.</p>@endforelse</div></x-card>
<x-card title="Low stock"><div class="divide-y divide-zinc-100 dark:divide-zinc-800">@forelse($lowStock as $row)<div class="flex justify-between py-3"><p class="text-[13px]">{{ $row->product?->name ?: 'Unknown product' }}</p><x-badge type="warning">{{ $row->quantity }} left</x-badge></div>@empty<p class="text-[13px] text-zinc-500">No low-stock items.</p>@endforelse</div></x-card>
<x-card title="Top customers"><div class="divide-y divide-zinc-100 dark:divide-zinc-800">@forelse($topCustomers as $customer)<div class="flex justify-between py-3"><p class="text-[13px]">{{ $customer->name ?: $customer->email }}</p><p class="text-[13px]">{{ number_format((float)$customer->total_spend,2) }}</p></div>@empty<p class="text-[13px] text-zinc-500">No customers yet.</p>@endforelse</div></x-card>
<x-card title="Sales by day"><div class="divide-y divide-zinc-100 dark:divide-zinc-800">@forelse($byDay as $day=>$row)<div class="flex justify-between py-3"><p class="text-[13px]">{{ $day }}</p><p class="text-[13px]">{{ $row['orders'] }} orders · {{ number_format($row['revenue'],2) }}</p></div>@empty<p class="text-[13px] text-zinc-500">No sales yet.</p>@endforelse</div></x-card>
</div>
@endsection
