<form id="banner-form" method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($method)
        @method($method)
    @endif

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-input name="title" label="Title" :value="$banner->title ?? null" required />
        <x-input name="subtitle" label="Subtitle" :value="$banner->subtitle ?? null" />
        <x-input name="image" label="Image path or URL" :value="$banner->image ?? null" />
        <x-input name="link" label="Destination link" :value="$banner->link ?? null" />
        <x-input name="sort_order" label="Sort order" type="number" :value="$banner->sort_order ?? 0" />
    </div>

    <label for="is_active" class="inline-flex items-center gap-2 text-[13px] text-zinc-700 dark:text-zinc-300">
        <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', (bool) ($banner->is_active ?? true))) class="rounded border-zinc-300 text-zinc-900 focus:ring-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-50 dark:focus:ring-zinc-300">
        Active
    </label>

    <div class="flex items-center gap-3 border-t border-zinc-200/80 pt-5 dark:border-zinc-800">
        <x-button type="submit">{{ $buttonLabel }}</x-button>
        <a href="{{ route('admin.banners.index') }}" class="text-[13px] font-medium text-zinc-500 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-zinc-50">Cancel</a>
    </div>
</form>
