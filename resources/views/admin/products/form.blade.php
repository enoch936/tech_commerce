<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($method)
        @method($method)
    @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <x-input name="name" label="Product name" :value="$product->name ?? null" required />
        <x-input name="slug" label="Slug" :value="$product->slug ?? null" help="Leave blank to generate automatically." />
        <x-input name="sku" label="SKU" :value="$product->sku ?? null" />
        <x-input name="price" label="Price" type="number" :value="$product->price ?? null" required help="Use numeric value, for example 1499.00" />
        <x-select name="category_id" label="Category" :options="$categories" :value="$product->category_id ?? null" placeholder="No category" />
        <x-select name="brand_id" label="Brand" :options="$brands" :value="$product->brand_id ?? null" placeholder="No brand" />
        <x-input name="compare_at_price" label="Compare at price" type="number" :value="$product->compare_at_price ?? null" />
        <x-input name="stock" label="Stock quantity" type="number" :value="$product->stock ?? null" />
        <x-select name="status" label="Status" :options="['active' => 'Active', 'draft' => 'Draft', 'archived' => 'Archived']" :value="$product->status ?? 'active'" />
        <x-input name="image" label="Image path or URL" :value="$product->image ?? null" />
    </div>

    <div>
        <label for="description" class="block text-[13px] font-medium text-zinc-700 dark:text-zinc-300">Description</label>
        <textarea id="description" name="description" rows="5" @class([
            'mt-1 flex w-full rounded-md border border-zinc-200 bg-transparent px-3 py-2 text-[13px] text-zinc-950 shadow-sm outline-none transition-colors focus-visible:ring-1 focus-visible:ring-zinc-950 dark:border-zinc-800 dark:text-zinc-50 dark:focus-visible:ring-zinc-300',
            'border-red-500' => $errors->has('description'),
        ])>{{ old('description', $product->description ?? '') }}</textarea>
        @error('description')
            <p class="mt-1 text-[12px] text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex flex-col gap-4 sm:flex-row">
        <label for="is_active" class="inline-flex items-center gap-2 text-[13px] text-zinc-700 dark:text-zinc-300">
            <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', (bool) ($product->is_active ?? true))) class="rounded border-zinc-300 text-zinc-900 focus:ring-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-50 dark:focus:ring-zinc-300">
            Active
        </label>
        <label for="is_featured" class="inline-flex items-center gap-2 text-[13px] text-zinc-700 dark:text-zinc-300">
            <input id="is_featured" name="is_featured" type="checkbox" value="1" @checked(old('is_featured', (bool) ($product->is_featured ?? false))) class="rounded border-zinc-300 text-zinc-900 focus:ring-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-50 dark:focus:ring-zinc-300">
            Featured on storefront
        </label>
    </div>

    <div class="flex items-center gap-3 border-t border-zinc-200/80 pt-5 dark:border-zinc-800">
        <x-button type="submit">{{ $buttonLabel }}</x-button>
        <a href="{{ route('admin.products.index') }}" class="text-[13px] font-medium text-zinc-500 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-zinc-50">Cancel</a>
    </div>
</form>
