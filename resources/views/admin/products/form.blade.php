<form method="POST" action="{{ $action }}" enctype="multipart/form-data" x-data="{ tab: 'general', compareAt: {{ (float) old('compare_at_price', $product->compare_at_price ?? 0) }}, price: {{ (float) old('price', $product->price ?? 0) }} }" class="space-y-5">
    @csrf
    @if ($method)
        @method($method)
    @endif

    <div class="flex flex-wrap gap-1 rounded-lg border border-zinc-200 bg-zinc-50 p-1 dark:border-zinc-800 dark:bg-zinc-900">
        @foreach (['general' => 'General', 'media' => 'Media', 'pricing' => 'Pricing', 'inventory' => 'Inventory', 'variants' => 'Variants', 'seo' => 'SEO'] as $key => $label)
            <button type="button" @click="tab = '{{ $key }}'" :class="tab === '{{ $key }}' ? 'bg-white text-zinc-950 shadow-sm dark:bg-zinc-800 dark:text-white' : 'text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white'" class="rounded-md px-3 py-2 text-[13px] font-medium transition">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div x-show="tab === 'general'" x-cloak class="grid gap-5 sm:grid-cols-2">
        <x-input name="name" label="Product name" :value="old('name', $product->name)" required />
        <x-input name="slug" label="URL slug" :value="old('slug', $product->slug)" help="Leave blank to generate automatically." />
        <x-select name="category_id" label="Category" :options="$categories" :value="old('category_id', $product->category_id)" placeholder="Select category" required />
        <x-select name="brand_id" label="Brand" :options="$brands" :value="old('brand_id', $product->brand_id)" placeholder="No brand" />
        <div class="sm:col-span-2">
            <label for="short_description" class="text-[13px] font-medium text-zinc-700 dark:text-zinc-300">Short description</label>
            <textarea id="short_description" name="short_description" maxlength="500" rows="2" class="mt-1 w-full rounded-md border border-zinc-200 bg-transparent px-3 py-2 text-[13px] outline-none focus:border-zinc-400 dark:border-zinc-800">{{ old('short_description', $product->short_description) }}</textarea>
        </div>
        <div class="sm:col-span-2">
            <label for="description" class="text-[13px] font-medium text-zinc-700 dark:text-zinc-300">Description</label>
            <textarea id="description" name="description" maxlength="50000" rows="10" class="mt-1 w-full rounded-md border border-zinc-200 bg-transparent px-3 py-2 text-[13px] outline-none focus:border-zinc-400 dark:border-zinc-800">{{ old('description', $product->description) }}</textarea>
            @error('description') <p class="mt-1 text-[12px] text-red-600">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-2 flex flex-wrap gap-6">
            <label class="inline-flex items-center gap-2 text-[13px]"><input name="is_active" type="checkbox" value="1" @checked(old('is_active', $product->is_active)) class="rounded border-zinc-300"> Publish</label>
            <label class="inline-flex items-center gap-2 text-[13px]"><input name="is_featured" type="checkbox" value="1" @checked(old('is_featured', $product->is_featured)) class="rounded border-zinc-300"> Featured</label>
        </div>
    </div>

    <div x-show="tab === 'media'" x-cloak class="space-y-4">
        <div class="rounded-lg border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-700">
            <p class="text-[13px] font-medium text-zinc-900 dark:text-zinc-100">Drag and drop product images, or choose files</p>
            <p class="mt-1 text-[12px] text-zinc-500">JPEG, PNG or WebP. Maximum 5 MB each.</p>
            <input name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple class="mt-4 block w-full text-[13px] file:mr-3 file:rounded-md file:border-0 file:bg-zinc-900 file:px-3 file:py-2 file:text-white dark:file:bg-white dark:file:text-zinc-950">
        </div>
        @if ($product->images->isNotEmpty())
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ($product->images as $image)
                    <div class="overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-800">
                        <img src="{{ $image->url }}" alt="{{ $image->alt_text }}" class="h-36 w-full object-cover">
                        <div class="p-2 text-[11px] text-zinc-500">{{ $image->is_primary ? 'Main image' : 'Gallery image' }}</div>
                    </div>
                @endforeach
            </div>
        @endif
        <x-input name="image_urls" label="Image URL" value="" help="The server verifies and fetches the image securely." />
    </div>

    <div x-show="tab === 'pricing'" x-cloak class="grid gap-5 sm:grid-cols-2">
        <x-input name="price" label="Selling price" type="number" :value="old('price', $product->price)" required />
        <x-input name="compare_at_price" label="Compare-at price" type="number" :value="old('compare_at_price', $product->compare_at_price)" />
        <x-input name="cost_price" label="Cost price" type="number" :value="old('cost_price', $product->cost_price)" />
        <x-input name="currency" label="Currency" :value="old('currency', $product->currency ?? 'ETB')" maxlength="3" />
        <x-select name="tax_class" label="Tax class" :options="['standard' => 'Standard', 'zero' => 'Zero-rated', 'exempt' => 'Exempt']" :value="old('tax_class', 'standard')" />
    </div>

    <div x-show="tab === 'inventory'" x-cloak class="grid gap-5 sm:grid-cols-2">
        <x-input name="sku" label="SKU" :value="old('sku', $product->sku)" />
        <x-input name="barcode" label="Barcode" :value="old('barcode', $product->barcode ?? null)" />
        <x-input name="stock_quantity" label="Stock quantity" type="number" :value="old('stock_quantity', $product->stock_quantity)" required />
        <x-input name="low_stock_threshold" label="Low-stock threshold" type="number" :value="old('low_stock_threshold', $product->low_stock_threshold)" />
        <label class="inline-flex items-center gap-2 text-[13px]"><input name="track_stock" type="checkbox" value="1" @checked(old('track_stock', true)) class="rounded border-zinc-300"> Track stock</label>
        <label class="inline-flex items-center gap-2 text-[13px]"><input name="allow_backorder" type="checkbox" value="1" @checked(old('allow_backorder', false)) class="rounded border-zinc-300"> Allow backorders</label>
    </div>

    <div x-show="tab === 'variants'" x-cloak class="space-y-3">
        <p class="text-[13px] text-zinc-500">Existing variants are managed here. Add or remove variants explicitly before saving.</p>
        @foreach ($product->variants as $variant)
            <div class="grid gap-3 rounded-lg border border-zinc-200 p-3 sm:grid-cols-4 dark:border-zinc-800">
                <input name="variants[{{ $loop->index }}][id]" type="hidden" value="{{ $variant->id }}">
                <input name="variants[{{ $loop->index }}][name]" value="{{ old('variants.'.$loop->index.'.name', $variant->name) }}" class="rounded-md border-zinc-200 text-[13px]" aria-label="Variant name">
                <input name="variants[{{ $loop->index }}][sku]" value="{{ old('variants.'.$loop->index.'.sku', $variant->sku) }}" class="rounded-md border-zinc-200 text-[13px]" aria-label="Variant SKU">
                <input name="variants[{{ $loop->index }}][price]" type="number" value="{{ old('variants.'.$loop->index.'.price', $variant->price) }}" class="rounded-md border-zinc-200 text-[13px]" aria-label="Variant price">
                <input name="variants[{{ $loop->index }}][stock_quantity]" type="number" value="{{ old('variants.'.$loop->index.'.stock_quantity', $variant->stock_quantity) }}" class="rounded-md border-zinc-200 text-[13px]" aria-label="Variant stock">
            </div>
        @endforeach
        @if ($product->variants->isEmpty())
            <p class="rounded-lg border border-dashed border-zinc-300 p-6 text-center text-[13px] text-zinc-500 dark:border-zinc-700">No variants have been added.</p>
        @endif
    </div>

    <div x-show="tab === 'seo'" x-cloak class="grid gap-5">
        <x-input name="seo_title" label="SEO title" :value="old('seo_title', data_get($product->meta, 'seo_title'))" />
        <div>
            <label for="seo_description" class="text-[13px] font-medium text-zinc-700 dark:text-zinc-300">SEO description</label>
            <textarea id="seo_description" name="seo_description" maxlength="500" rows="3" class="mt-1 w-full rounded-md border border-zinc-200 bg-transparent px-3 py-2 text-[13px] outline-none dark:border-zinc-800">{{ old('seo_description', data_get($product->meta, 'seo_description')) }}</textarea>
        </div>
        <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-800">
            <p class="text-[12px] text-zinc-500">Search preview</p>
            <p class="mt-2 text-[15px] font-medium text-blue-700">{{ old('seo_title', $product->name) ?: 'Product title' }}</p>
            <p class="text-[12px] text-emerald-700">/products/{{ old('slug', $product->slug) ?: 'product-slug' }}</p>
        </div>
    </div>

    <div class="sticky bottom-3 z-10 flex items-center justify-between rounded-lg border border-zinc-200 bg-white/95 px-4 py-3 shadow-lg backdrop-blur dark:border-zinc-800 dark:bg-zinc-950/95">
        <p class="hidden text-[12px] text-zinc-500 sm:block">Changes are validated and audited on the server.</p>
        <div class="flex gap-3">
            <a href="{{ route('admin.products.index') }}" class="inline-flex h-9 items-center rounded-md px-3 text-[13px] font-medium text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-900">Cancel</a>
            <x-button type="submit">{{ $buttonLabel }}</x-button>
        </div>
    </div>
</form>
