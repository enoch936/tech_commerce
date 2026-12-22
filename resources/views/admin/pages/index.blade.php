@extends('layouts.admin')
@section('title','Content pages')
@section('heading','Content pages')
@section('page-actions')
    <x-button href="#content-page-create-form">Create page</x-button>
@endsection
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
<x-card title="Create page"><form id="content-page-create-form" method="POST" action="{{ route('admin.pages.store') }}" class="space-y-3">@csrf<x-input name="title" label="Title" required/><x-input name="slug" label="Slug"/><textarea name="body" rows="8" maxlength="100000" class="w-full rounded-md border border-zinc-200 text-[13px] dark:border-zinc-800" placeholder="Sanitized HTML content"></textarea><x-input name="meta_title" label="SEO title"/><textarea name="meta_description" rows="2" maxlength="500" class="w-full rounded-md border border-zinc-200 text-[13px] dark:border-zinc-800" placeholder="SEO description"></textarea><label class="inline-flex items-center gap-2 text-[13px]"><input name="is_active" type="checkbox" value="1" checked> Published</label><x-button type="submit">Create page</x-button></form></x-card>
<x-card title="Pages" class="lg:col-span-2">
<form method="GET" action="{{ route('admin.pages.index') }}" role="search" class="mb-4 flex flex-wrap items-center gap-2"><label for="q" class="sr-only">Search pages</label><input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Search title or slug" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800 dark:text-zinc-50">
<select name="status" aria-label="Filter page status" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800"><option value="">All statuses</option><option value="active" @selected(request('status') === 'active')>Published</option><option value="inactive" @selected(request('status') === 'inactive')>Hidden</option></select>
<select name="sort" aria-label="Sort pages" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800"><option value="">Title A–Z</option><option value="newest" @selected(request('sort') === 'newest')>Newest</option><option value="oldest" @selected(request('sort') === 'oldest')>Oldest</option></select><x-button type="submit" variant="secondary">Filter</x-button></form>
<div class="divide-y divide-zinc-100 dark:divide-zinc-800">@forelse($pages as $page)<div class="flex justify-between py-3"><div><p class="text-[13px] font-medium">{{ $page->title }}</p><p class="text-[12px] text-zinc-500">/{{ $page->slug }}</p></div><x-badge :type="$page->is_active?'success':'neutral'">{{ $page->is_active?'Published':'Hidden' }}</x-badge></div>@empty<p class="py-3 text-[13px] text-zinc-500">No pages found.</p>@endforelse</div><x-pagination :paginator="$pages"/></x-card>
</div>
@endsection
