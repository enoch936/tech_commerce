@extends('layouts.admin')
@section('title','Promotions')
@section('heading','Promotions')
@section('page-actions')
    <x-button href="#promotion-create-form">Create promotion</x-button>
@endsection
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
<x-card title="Create promotion">
<form id="promotion-create-form" method="POST" action="{{ route('admin.promotions.store') }}" class="space-y-3">@csrf
<x-input name="name" label="Name" required/>
<select name="type" class="h-9 w-full rounded-md border border-zinc-200 text-[13px] dark:border-zinc-800"><option value="percent">Percentage</option><option value="fixed">Fixed</option><option value="bundle">Bundle</option></select>
<x-input name="discount_value" label="Discount value" type="number" required/><x-input name="starts_at" label="Starts" type="date"/><x-input name="ends_at" label="Ends" type="date"/>
<textarea name="description" maxlength="1000" rows="3" class="w-full rounded-md border border-zinc-200 text-[13px] dark:border-zinc-800" placeholder="Description"></textarea>
<label class="inline-flex items-center gap-2 text-[13px]"><input name="is_active" type="checkbox" value="1" checked> Active</label><x-button type="submit">Create promotion</x-button>
</form></x-card>
<x-card title="Promotions" class="lg:col-span-2">
<form method="GET" action="{{ route('admin.promotions.index') }}" role="search" class="mb-4 flex flex-wrap items-center gap-2">
<label for="q" class="sr-only">Search promotions</label><input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Search promotions" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800 dark:text-zinc-50">
<select name="status" aria-label="Filter promotion status" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800"><option value="">All statuses</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select>
<select name="sort" aria-label="Sort promotions" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800"><option value="">Newest</option><option value="name" @selected(request('sort') === 'name')>Name A–Z</option><option value="discount" @selected(request('sort') === 'discount')>Largest discount</option></select><x-button type="submit" variant="secondary">Filter</x-button>
</form>
<div class="divide-y divide-zinc-100 dark:divide-zinc-800">@forelse($promotions as $promotion)<div class="flex justify-between py-3"><div><p class="text-[13px] font-medium">{{ $promotion->name }}</p><p class="text-[12px] text-zinc-500">{{ ucfirst($promotion->type) }} · {{ $promotion->discount_value }}</p></div><x-badge :type="$promotion->is_active?'success':'neutral'">{{ $promotion->is_active?'Active':'Inactive' }}</x-badge></div>@empty<p class="py-3 text-[13px] text-zinc-500">No promotions found.</p>@endforelse</div><x-pagination :paginator="$promotions"/></x-card>
</div>
@endsection
