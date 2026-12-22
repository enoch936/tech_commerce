@extends('layouts.admin')
@section('title','Reviews')
@section('heading','Reviews')
@section('content')
<x-card>
<form method="GET" action="{{ route('admin.reviews.index') }}" role="search" class="mb-4 flex flex-wrap items-center gap-2">
<label for="q" class="sr-only">Search reviews</label><input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Search product, customer or review" class="h-9 w-full rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] sm:w-64 dark:border-zinc-800 dark:text-zinc-50">
<select name="status" aria-label="Filter review status" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800"><option value="">All reviews</option><option value="pending" @selected(request('status') === 'pending')>Pending</option><option value="approved" @selected(request('status') === 'approved')>Approved</option></select>
<select name="sort" aria-label="Sort reviews" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800"><option value="">Newest</option><option value="oldest" @selected(request('sort') === 'oldest')>Oldest</option><option value="rating" @selected(request('sort') === 'rating')>Highest rated</option></select><x-button type="submit" variant="secondary">Filter</x-button>
</form>
<div class="divide-y divide-zinc-100 dark:divide-zinc-800">@forelse($reviews as $review)<div class="grid gap-3 py-4 sm:grid-cols-[1fr_auto]"><div><p class="text-[13px] font-medium">{{ $review->title ?: $review->product?->name }}</p><p class="mt-1 text-[12px] text-zinc-500">{{ $review->body }}</p><form method="POST" action="{{ route('admin.reviews.update',$review) }}" class="mt-3 flex gap-2">@csrf @method('PATCH')<input name="admin_reply" value="{{ $review->admin_reply }}" maxlength="2000" class="h-9 min-w-0 flex-1 rounded-md border border-zinc-200 text-[13px] dark:border-zinc-800" placeholder="Reply"><button name="is_approved" value="1" class="rounded-md border border-zinc-200 px-3 text-[12px] dark:border-zinc-800">Approve & reply</button></form></div><x-badge :type="$review->is_approved?'success':'warning'">{{ $review->is_approved?'Approved':'Pending' }}</x-badge></div>@empty<p class="text-[13px] text-zinc-500">No reviews found.</p>@endforelse</div><x-pagination :paginator="$reviews"/></x-card>
@endsection
