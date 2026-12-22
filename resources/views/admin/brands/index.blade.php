@extends('layouts.admin')
@section('title','Brands')
@section('heading','Brands')
@section('page-actions')
    <x-button href="#brand-create-form">Add brand</x-button>
@endsection
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <x-card title="Add brand" class="lg:col-span-1">
        <form id="brand-create-form" method="POST" action="{{ route('admin.brands.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <x-input name="name" label="Name" required />
            <x-input name="slug" label="Slug" />
            <x-input name="website_url" label="Website" type="url" />
            <input name="logo" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-[13px]">
            <label class="inline-flex items-center gap-2 text-[13px]"><input name="is_active" type="checkbox" value="1" checked class="rounded"> Active</label>
            <x-button type="submit">Create brand</x-button>
        </form>
    </x-card>
    <x-card title="Brand list" class="lg:col-span-2">
        <form method="GET" action="{{ route('admin.brands.index') }}" role="search" class="mb-4 flex flex-wrap items-center gap-2">
            <label for="q" class="sr-only">Search brands</label>
            <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Search brands" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800 dark:text-zinc-50">
            <select name="status" aria-label="Filter by status" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800">
                <option value="">All statuses</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
            <select name="sort" aria-label="Sort brands" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800">
                <option value="">Name A–Z</option>
                <option value="products" @selected(request('sort') === 'products')>Most products</option>
                <option value="newest" @selected(request('sort') === 'newest')>Newest</option>
            </select>
            <x-button type="submit" variant="secondary">Filter</x-button>
        </form>
        <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
            @foreach($brands as $brand)
                <div class="flex items-center gap-3 py-3" x-data="inlineEditor">
                    @if($brand->logo_path)<img src="{{ $brand->logo_path }}" alt="" class="h-10 w-10 rounded-md object-cover">@else<div class="h-10 w-10 rounded-md bg-zinc-100 dark:bg-zinc-900"></div>@endif
                    <div class="min-w-0 flex-1"><p class="text-[13px] font-medium">{{ $brand->name }}</p><p class="text-[11px] text-zinc-500">{{ $brand->products_count }} products</p></div>
                    <button type="button" @click="toggleEditing" class="text-[12px] font-medium">Edit</button>
                    <form x-show="editing" method="POST" action="{{ route('admin.brands.update',$brand) }}" enctype="multipart/form-data" class="absolute z-20 mt-36 w-80 rounded-lg border border-zinc-200 bg-white p-4 shadow-xl dark:border-zinc-800 dark:bg-zinc-950">
                        @csrf @method('PUT')
                        <x-input name="name" label="Name" :value="$brand->name" />
                        <x-input name="slug" label="Slug" :value="$brand->slug" />
                        <x-input name="website_url" label="Website" :value="$brand->website_url" />
                        <input name="logo" type="file" class="mt-3 block w-full text-[12px]">
                        <div class="mt-3 flex gap-2"><x-button type="submit">Save</x-button><button type="button" @click="closeEditor" class="text-[12px]">Cancel</button></div>
                    </form>
                </div>
            @endforeach
        </div>
        <x-pagination :paginator="$brands"/>
    </x-card>
</div>
@endsection
