<form id="category-form" method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($method)
        @method($method)
    @endif

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-input name="name" label="Category name" :value="$category->name ?? null" required />
        <x-input name="slug" label="Slug" :value="$category->slug ?? null" />
        <x-select name="parent_id" label="Parent category" :options="$parents" :value="$category->parent_id ?? null" placeholder="None" />
    </div>

    <div>
        <label for="description" class="block text-[13px] font-medium text-zinc-700 dark:text-zinc-300">Description</label>
        <textarea id="description" name="description" rows="4" @class([
            'mt-1 flex w-full rounded-md border border-zinc-200 bg-transparent px-3 py-2 text-[13px] text-zinc-950 shadow-sm outline-none transition-colors focus-visible:ring-1 focus-visible:ring-zinc-950 dark:border-zinc-800 dark:text-zinc-50 dark:focus-visible:ring-zinc-300',
            'border-red-500' => $errors->has('description'),
        ])>{{ old('description', $category->description ?? '') }}</textarea>
        @error('description')
            <p class="mt-1 text-[12px] text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <label for="is_active" class="inline-flex items-center gap-2 text-[13px] text-zinc-700 dark:text-zinc-300">
        <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', (bool) ($category->is_active ?? true))) class="rounded border-zinc-300 text-zinc-900 focus:ring-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-50 dark:focus:ring-zinc-300">
        Active
    </label>

    <div class="flex items-center gap-3 border-t border-zinc-200/80 pt-5 dark:border-zinc-800">
        <x-button type="submit">{{ $buttonLabel }}</x-button>
        <a href="{{ route('admin.categories.index') }}" class="text-[13px] font-medium text-zinc-500 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-zinc-50">Cancel</a>
    </div>
</form>
