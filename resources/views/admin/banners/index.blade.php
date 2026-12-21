@extends('layouts.admin')

@section('title', 'Banners')
@section('heading', 'Banners')

@section('content')
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('admin.banners.index') }}" role="search" class="flex items-center gap-2">
            <label for="q" class="sr-only">Search banners</label>
            <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Search banners" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] text-zinc-950 shadow-sm outline-none placeholder:text-zinc-400 focus-visible:ring-1 focus-visible:ring-zinc-950 dark:border-zinc-800 dark:text-zinc-50 dark:focus-visible:ring-zinc-300">
            <x-button type="submit" class="">Search</x-button>
        </form>

        <x-button href="{{ route('admin.banners.create') }}">Add banner</x-button>
    </div>

    <x-card>
        @if ($banners->isEmpty())
            <p class="text-[13px] text-zinc-500 dark:text-zinc-400">No banners found.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-left">
                    <x-table-head :columns="['Title', 'Image', 'Link', 'Order', 'Status']">
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Actions</th>
                    </x-table-head>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                        @foreach ($banners as $banner)
                            <tr>
                                <td class="px-4 py-3 text-[13px] font-medium text-zinc-950 dark:text-zinc-50">
                                    <span>{{ $banner->title }}</span>
                                    @if (data_get($banner, 'subtitle'))<span class="block text-xs text-zinc-500">{{ $banner->subtitle }}</span>@endif
                                </td>
                                <td class="px-4 py-3 text-[13px] text-zinc-600 dark:text-zinc-400">{{ data_get($banner, 'image', '-') }}</td>
                                <td class="px-4 py-3 text-[13px] text-zinc-600 dark:text-zinc-400">{{ data_get($banner, 'link', '-') }}</td>
                                <td class="px-4 py-3 text-[13px] text-zinc-600 dark:text-zinc-400">{{ data_get($banner, 'sort_order', 0) }}</td>
                                <td class="px-4 py-3 text-[13px]"><x-badge :type="$banner->is_active ? 'success' : 'neutral'">{{ $banner->is_active ? 'Active' : 'Inactive' }}</x-badge></td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-3 text-[13px]">
                                        <a href="{{ route('admin.banners.edit', $banner) }}" class="font-medium text-zinc-950 underline-offset-4 hover:underline dark:text-zinc-50">Edit</a>
                                        <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}" onsubmit="return confirm('Delete this banner?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="font-medium text-red-600 hover:underline dark:text-red-400">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <x-pagination :paginator="$banners" />
    </x-card>
@endsection
