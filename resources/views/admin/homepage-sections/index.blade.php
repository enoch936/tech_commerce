@extends('layouts.admin')

@section('title', 'Homepage sections')
@section('heading', 'Homepage sections')

@section('page-actions')
    <x-button href="{{ route('admin.homepage-sections.create') }}" icon="plus">Add section</x-button>
@endsection

@section('content')
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('admin.homepage-sections.index') }}" role="search" class="flex flex-wrap items-center gap-2">
            <label for="q" class="sr-only">Search homepage sections</label>
            <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Search sections" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] text-zinc-950 shadow-sm outline-none placeholder:text-zinc-400 focus-visible:ring-1 focus-visible:ring-zinc-950 dark:border-zinc-800 dark:text-zinc-50 dark:focus-visible:ring-zinc-300">
            <select name="status" aria-label="Filter by status" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800">
                <option value="">All statuses</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
            <select name="sort" aria-label="Sort homepage sections" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800">
                <option value="">Display order</option>
                <option value="title" @selected(request('sort') === 'title')>Title A–Z</option>
                <option value="newest" @selected(request('sort') === 'newest')>Newest</option>
            </select>
            <x-button type="submit" class="">Search</x-button>
        </form>
    </div>

    <x-card>
        @if ($sections->isEmpty())
            <p class="text-[13px] text-zinc-500 dark:text-zinc-400">No homepage sections found.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-left">
                    <x-table-head :columns="['Title', 'Type', 'Order', 'Status']">
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Actions</th>
                    </x-table-head>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                        @foreach ($sections as $section)
                            <tr>
                                <td class="px-4 py-3 text-[13px] font-medium text-zinc-950 dark:text-zinc-50">{{ $section->title }}</td>
                                <td class="px-4 py-3 text-[13px] text-zinc-600 dark:text-zinc-400">{{ data_get($section, 'type', '-') }}</td>
                                <td class="px-4 py-3 text-[13px] text-zinc-600 dark:text-zinc-400">{{ data_get($section, 'sort_order', 0) }}</td>
                                <td class="px-4 py-3 text-[13px]"><x-badge :type="$section->is_active ? 'success' : 'neutral'">{{ $section->is_active ? 'Active' : 'Inactive' }}</x-badge></td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-3 text-[13px]" x-data="confirmDialog">
                                        <a href="{{ route('admin.homepage-sections.edit', $section) }}" class="font-medium text-zinc-950 underline-offset-4 hover:underline dark:text-zinc-50">Edit</a>
                                        <form method="POST" action="{{ route('admin.homepage-sections.destroy', $section) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" @click="openConfirm" class="font-medium text-red-600 hover:underline dark:text-red-400">Delete</button>
                                            <div x-show="confirmOpen" x-cloak class="fixed inset-0 z-[80] flex items-center justify-center bg-zinc-950/40 p-4" role="dialog" aria-modal="true"><div class="w-full max-w-sm rounded-xl bg-white p-5 shadow-xl dark:bg-zinc-950"><p class="font-semibold">Delete homepage section?</p><p class="mt-2 text-[13px] text-zinc-500">{{ $section->title }}</p><div class="mt-5 flex justify-end gap-2"><button type="button" @click="closeConfirm" class="px-3 py-2 text-[13px]">Cancel</button><button type="submit" class="rounded-md bg-red-600 px-3 py-2 text-[13px] text-white">Delete</button></div></div></div>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <x-pagination :paginator="$sections" />
    </x-card>
@endsection
