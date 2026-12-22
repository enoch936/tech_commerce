@extends('layouts.admin')

@section('title', 'Roles')
@section('heading', 'Roles')

@section('content')
    <div class="mb-5 flex justify-end">
        <x-button href="{{ route('admin.roles.create') }}">Add role</x-button>
    </div>

    <x-card>
        <form method="GET" action="{{ route('admin.roles.index') }}" role="search" class="mb-4 flex flex-wrap items-center gap-2">
            <label for="q" class="sr-only">Search roles</label>
            <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Search name, slug or description" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800 dark:text-zinc-50">
            <select name="default" aria-label="Filter default roles" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800">
                <option value="">All roles</option><option value="yes" @selected(request('default') === 'yes')>Default roles</option><option value="no" @selected(request('default') === 'no')>Custom roles</option>
            </select>
            <select name="sort" aria-label="Sort roles" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800">
                <option value="">Default order</option><option value="name" @selected(request('sort') === 'name')>Name A–Z</option><option value="users" @selected(request('sort') === 'users')>Most users</option>
            </select>
            <x-button type="submit" variant="secondary">Filter</x-button>
        </form>
        @if ($roles->isEmpty())
            <p class="text-[13px] text-zinc-500 dark:text-zinc-400">No roles found.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-left">
                    <x-table-head :columns="['Name', 'Slug', 'Description', 'Permissions']">
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Actions</th>
                    </x-table-head>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                        @foreach ($roles as $role)
                            <tr>
                                <td class="px-4 py-3 text-[13px] font-medium text-zinc-950 dark:text-zinc-50">{{ $role->name }}</td>
                                <td class="px-4 py-3 text-[13px] text-zinc-600 dark:text-zinc-400">{{ data_get($role, 'slug', '-') }}</td>
                                <td class="px-4 py-3 text-[13px] text-zinc-600 dark:text-zinc-400">{{ data_get($role, 'description', '-') }}</td>
                                <td class="px-4 py-3 text-[13px] text-zinc-600 dark:text-zinc-400">{{ method_exists($role, 'permissions') ? $role->permissions()->count() : 0 }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-3 text-[13px]" x-data="{ confirmOpen: false }">
                                        <a href="{{ route('admin.roles.edit', $role) }}" class="font-medium text-zinc-950 underline-offset-4 hover:underline dark:text-zinc-50">Edit</a>
                                        <form method="POST" action="{{ route('admin.roles.destroy', $role) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" @click="confirmOpen = true" class="font-medium text-red-600 hover:underline dark:text-red-400">Delete</button>
                                            <div x-show="confirmOpen" x-cloak class="fixed inset-0 z-[80] flex items-center justify-center bg-zinc-950/40 p-4" role="dialog" aria-modal="true"><div class="w-full max-w-sm rounded-xl bg-white p-5 shadow-xl dark:bg-zinc-950"><p class="font-semibold">Delete role?</p><p class="mt-2 text-[13px] text-zinc-500">{{ $role->name }}</p><div class="mt-5 flex justify-end gap-2"><button type="button" @click="confirmOpen = false" class="px-3 py-2 text-[13px]">Cancel</button><button type="submit" class="rounded-md bg-red-600 px-3 py-2 text-[13px] text-white">Delete</button></div></div></div>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <x-pagination :paginator="$roles" />
    </x-card>
@endsection
