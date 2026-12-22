@extends('layouts.admin')
@section('title','Delivery zones')
@section('heading','Delivery zones')
@section('page-actions')
    <x-button href="#delivery-zone-create-form">Add delivery zone</x-button>
@endsection
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
<x-card title="Add zone"><form id="delivery-zone-create-form" method="POST" action="{{ route('admin.delivery-zones.store') }}" class="space-y-3">@csrf<x-input name="name" label="Name" required/><x-input name="city" label="City" required/><x-input name="fee" label="Delivery fee" type="number" required/><x-input name="free_shipping_threshold" label="Free shipping threshold" type="number"/><x-input name="estimated_days" label="Estimated days"/><label class="inline-flex items-center gap-2 text-[13px]"><input name="is_active" type="checkbox" value="1" checked> Active</label><x-button type="submit">Create zone</x-button></form></x-card>
<x-card title="Delivery zones" class="lg:col-span-2">
<form method="GET" action="{{ route('admin.delivery-zones.index') }}" role="search" class="mb-4 flex flex-wrap items-center gap-2"><label for="q" class="sr-only">Search zones</label><input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Search zone or city" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800 dark:text-zinc-50">
<select name="status" aria-label="Filter zone status" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800"><option value="">All statuses</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select>
<select name="sort" aria-label="Sort zones" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800"><option value="">Display order</option><option value="city" @selected(request('sort') === 'city')>City A–Z</option><option value="fee" @selected(request('sort') === 'fee')>Fee low–high</option><option value="fee_desc" @selected(request('sort') === 'fee_desc')>Fee high–low</option></select><x-button type="submit" variant="secondary">Filter</x-button></form>
<div class="divide-y divide-zinc-100 dark:divide-zinc-800">@forelse($zones as $zone)<div class="flex justify-between py-3"><div><p class="text-[13px] font-medium">{{ $zone->name }}</p><p class="text-[12px] text-zinc-500">{{ $zone->city }} · {{ number_format((float)$zone->fee,2) }} ETB</p></div><x-badge :type="$zone->is_active?'success':'neutral'">{{ $zone->is_active?'Active':'Inactive' }}</x-badge></div>@empty<p class="py-3 text-[13px] text-zinc-500">No delivery zones found.</p>@endforelse</div><x-pagination :paginator="$zones"/></x-card>
</div>
@endsection
