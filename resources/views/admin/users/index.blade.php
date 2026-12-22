@extends('layouts.admin')

@section('title', 'Users')
@section('heading', 'Users')

@section('content')
    <form method="GET" action="{{ route('admin.users.index') }}" class="mb-5 flex flex-wrap items-center gap-2" role="search">
        <label for="q" class="sr-only">Search users</label>
        <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Name or email" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] text-zinc-950 shadow-sm outline-none placeholder:text-zinc-400 focus-visible:ring-1 focus-visible:ring-zinc-950 dark:border-zinc-800 dark:text-zinc-50 dark:focus-visible:ring-zinc-300">
        <select name="role" aria-label="Filter by role" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800">
            <option value="">All roles</option>
            @foreach ($roles as $role)
                <option value="{{ $role->slug }}" @selected(request('role') === $role->slug)>{{ $role->name }}</option>
            @endforeach
        </select>
        <select name="status" aria-label="Filter by account status" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800">
            <option value="">All statuses</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
        </select>
        <select name="sort" aria-label="Sort users" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800">
            <option value="">Newest</option>
            <option value="oldest" @selected(request('sort') === 'oldest')>Oldest</option>
            <option value="name" @selected(request('sort') === 'name')>Name A–Z</option>
            <option value="orders" @selected(request('sort') === 'orders')>Most orders</option>
            <option value="spend" @selected(request('sort') === 'spend')>Highest spend</option>
        </select>
        <x-button type="submit" class="">Search</x-button>
    </form>

    <x-card>
        @if ($users->isEmpty())
            <p class="text-[13px] text-zinc-500 dark:text-zinc-400">No users found.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-left">
                    <x-table-head :columns="['Name', 'Email', 'Role', 'Status', 'Joined']">
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Actions</th>
                    </x-table-head>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                        @foreach ($users as $user)
                            <tr>
                                <td class="px-4 py-3 text-[13px] font-medium text-zinc-950 dark:text-zinc-50">{{ $user->name }}</td>
                                <td class="px-4 py-3 text-[13px] text-zinc-600 dark:text-zinc-400">{{ $user->email }}</td>
                                <td class="px-4 py-3 text-[13px] text-zinc-600 dark:text-zinc-400">{{ $user->roles->pluck('slug')->join(', ') ?: '-' }}</td>
                                <td class="px-4 py-3 text-[13px]"><x-badge :type="$user->is_active ? 'success' : 'neutral'">{{ $user->is_active ? 'Active' : 'Inactive' }}</x-badge></td>
                                <td class="px-4 py-3 text-[13px] text-zinc-600 dark:text-zinc-400">{{ optional(data_get($user, 'created_at'))->format('Y-m-d') }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-3 text-[13px]" x-data="{ confirmOpen: false }">
                                        <a href="{{ route('admin.users.edit', $user) }}" class="font-medium text-zinc-950 underline-offset-4 hover:underline dark:text-zinc-50">Edit</a>
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" @click="confirmOpen = true" class="font-medium text-red-600 hover:underline dark:text-red-400">Delete</button>
                                            <div x-show="confirmOpen" x-cloak class="fixed inset-0 z-[80] flex items-center justify-center bg-zinc-950/40 p-4" role="dialog" aria-modal="true"><div class="w-full max-w-sm rounded-xl bg-white p-5 shadow-xl dark:bg-zinc-950"><p class="font-semibold">Delete user?</p><p class="mt-2 text-[13px] text-zinc-500">{{ $user->email }}</p><div class="mt-5 flex justify-end gap-2"><button type="button" @click="confirmOpen = false" class="px-3 py-2 text-[13px]">Cancel</button><button type="submit" class="rounded-md bg-red-600 px-3 py-2 text-[13px] text-white">Delete</button></div></div></div>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <x-pagination :paginator="$users" />
    </x-card>
@endsection
