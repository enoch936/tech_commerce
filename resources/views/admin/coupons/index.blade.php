@extends('layouts.admin')
@section('title','Coupons')
@section('heading','Coupons')
@section('page-actions')
    <x-button href="#coupon-create-form">Create coupon</x-button>
@endsection
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <x-card title="Create coupon">
        <form id="coupon-create-form" method="POST" action="{{ route('admin.coupons.store') }}" class="space-y-3">@csrf
            <x-input name="code" label="Code" required/><x-input name="name" label="Name" required/>
            <select name="type" class="h-9 w-full rounded-md border border-zinc-200 text-[13px] dark:border-zinc-800"><option value="percent">Percentage</option><option value="fixed">Fixed amount</option></select>
            <x-input name="value" label="Value" type="number" required/><x-input name="min_order_amount" label="Minimum order" type="number"/>
            <x-input name="usage_limit" label="Usage limit" type="number"/><x-input name="starts_at" label="Starts" type="date"/><x-input name="ends_at" label="Ends" type="date"/>
            <label class="inline-flex items-center gap-2 text-[13px]"><input name="is_active" type="checkbox" value="1" checked> Active</label>
            <x-button type="submit">Create coupon</x-button>
        </form>
    </x-card>
    <x-card title="Coupons" class="lg:col-span-2">
        <form method="GET" action="{{ route('admin.coupons.index') }}" role="search" class="mb-4 flex flex-wrap items-center gap-2">
            <label for="q" class="sr-only">Search coupons</label>
            <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Search code or name" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800 dark:text-zinc-50">
            <select name="status" aria-label="Filter coupon status" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800">
                <option value="">All statuses</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
            <select name="sort" aria-label="Sort coupons" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800">
                <option value="">Newest</option>
                <option value="code" @selected(request('sort') === 'code')>Code A–Z</option>
                <option value="usage" @selected(request('sort') === 'usage')>Most used</option>
            </select>
            <x-button type="submit" variant="secondary">Filter</x-button>
        </form>
        <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
        @forelse($coupons as $coupon)
            <div class="flex items-center justify-between gap-4 py-3"><div><p class="font-mono text-[13px] font-semibold">{{ $coupon->code }}</p><p class="text-[12px] text-zinc-500">{{ $coupon->name }} · {{ $coupon->used_count }} used</p></div><x-badge :type="$coupon->is_active?'success':'neutral'">{{ $coupon->is_active?'Active':'Inactive' }}</x-badge></div>
        @empty <p class="text-[13px] text-zinc-500">No coupons yet.</p>@endforelse
        </div><x-pagination :paginator="$coupons"/>
    </x-card>
</div>
@endsection
