@php
    $selected = method_exists($role, 'permissions') && $role->exists
        ? $role->permissions->pluck('id')->map(fn ($id) => (string) $id)->all()
        : [];
@endphp

<form id="role-form" method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($method)
        @method($method)
    @endif

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-input name="name" label="Role name" :value="$role->name ?? null" required />
        <x-input name="slug" label="Slug" :value="$role->slug ?? null" />
    </div>

    <x-input name="description" label="Description" :value="$role->description ?? null" />

    @if ($permissions->isNotEmpty())
        <fieldset>
            <legend class="text-[13px] font-medium text-zinc-700 dark:text-zinc-300">Permissions</legend>
            <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($permissions as $permission)
                    <label for="permission-{{ $permission->getKey() }}" class="inline-flex items-center gap-2 rounded-md border border-zinc-200 px-3 py-2 text-[13px] text-zinc-700 dark:border-zinc-800 dark:text-zinc-300">
                        <input id="permission-{{ $permission->getKey() }}" name="permissions[]" type="checkbox" value="{{ $permission->getKey() }}" @checked(in_array((string) $permission->getKey(), old('permissions', $selected), true)) class="rounded border-zinc-300 text-zinc-900 focus:ring-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-50 dark:focus:ring-zinc-300">
                        {{ $permission->name }}
                    </label>
                @endforeach
            </div>
            @error('permissions')
                <p class="mt-1 text-[12px] text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </fieldset>
    @endif

    <div class="flex items-center gap-3 border-t border-zinc-200/80 pt-5 dark:border-zinc-800">
        <x-button type="submit">{{ $buttonLabel }}</x-button>
        <a href="{{ route('admin.roles.index') }}" class="text-[13px] font-medium text-zinc-500 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-zinc-50">Cancel</a>
    </div>
</form>
