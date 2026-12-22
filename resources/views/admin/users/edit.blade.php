@extends('layouts.admin')

@section('title', 'Edit user')
@section('heading', 'Edit user')

@section('page-actions')
    <x-button type="submit" form="user-edit-form">Save changes</x-button>
@endsection

@section('content')
    @php
        $assignedRoleIds = collect(old('roles', $user->roles->pluck('id')->all()))->map(fn ($id) => (int) $id)->all();
    @endphp
    <x-card title="User details" description="Role changes require confirmation and a recent password check.">
        <form id="user-edit-form" method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-6">
            @csrf
            @method('PATCH')

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-input name="name" label="Name" :value="$user->name ?? null" required />
                <x-input name="email" label="Email address" type="email" :value="$user->email ?? null" required />
                <x-input name="phone" label="Phone" :value="$user->phone ?? null" />
            </div>

            <div class="space-y-3 border-t border-zinc-200/80 pt-5 dark:border-zinc-800">
                <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100">Roles</p>
                <div class="grid gap-2 sm:grid-cols-3">
                    @foreach ($roles as $role)
                        <label class="flex items-center gap-2 rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-800">
                            <input type="checkbox" name="roles[]" value="{{ $role->id }}" @checked(in_array((int) $role->id, $assignedRoleIds, true)) class="rounded border-zinc-300 text-zinc-900 focus:ring-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-50 dark:focus:ring-zinc-300">
                            <span>{{ $role->name }}</span>
                        </label>
                    @endforeach
                </div>
                <label for="confirm_role_change" class="inline-flex items-center gap-2 text-sm text-zinc-700 dark:text-zinc-300">
                    <input id="confirm_role_change" name="confirm_role_change" type="checkbox" value="1" class="rounded border-zinc-300 text-zinc-900 focus:ring-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-50 dark:focus:ring-zinc-300">
                    Confirm role assignment changes
                </label>
            </div>

            <label for="is_active" class="inline-flex items-center gap-2 text-sm text-zinc-700 dark:text-zinc-300">
                <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', (bool) ($user->is_active ?? true))) class="rounded border-zinc-300 text-zinc-900 focus:ring-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-50 dark:focus:ring-zinc-300">
                Active account
            </label>

            <div class="flex items-center gap-3 border-t border-zinc-200/80 pt-5 dark:border-zinc-800">
                <x-button type="submit">Save changes</x-button>
                <a href="{{ route('admin.users.index') }}" class="text-sm font-medium text-zinc-500 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-zinc-50">Cancel</a>
            </div>
        </form>
    </x-card>
@endsection
