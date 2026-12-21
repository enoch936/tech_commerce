@extends('layouts.admin')

@section('title', 'Edit user')
@section('heading', 'Edit user')

@section('content')
    <x-card title="User details">
        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="name" label="Name" :value="$user->name ?? null" required />
                <x-input name="email" label="Email address" type="email" :value="$user->email ?? null" required />
                <x-select name="role" label="Role" :options="['admin' => 'Admin', 'staff' => 'Staff', 'customer' => 'Customer']" :value="data_get($user, 'role.slug') ?? data_get($user, 'role')" placeholder="No role" />
                <x-select name="status" label="Account status" :options="['active' => 'Active', 'inactive' => 'Inactive', 'suspended' => 'Suspended']" :value="data_get($user, 'status', 'active')" />
            </div>

            <label for="is_active" class="inline-flex items-center gap-2 text-[13px] text-zinc-700 dark:text-zinc-300">
                <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', (bool) ($user->is_active ?? true))) class="rounded border-zinc-300 text-zinc-900 focus:ring-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-50 dark:focus:ring-zinc-300">
                Active account
            </label>

            <div class="flex items-center gap-3 border-t border-zinc-200/80 pt-5 dark:border-zinc-800">
                <x-button type="submit">Save changes</x-button>
                <a href="{{ route('admin.users.index') }}" class="text-[13px] font-medium text-zinc-500 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-zinc-50">Cancel</a>
            </div>
        </form>
    </x-card>
@endsection
