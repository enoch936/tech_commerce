<form id="product-form" method="POST" action="{{ $action }}" enctype="multipart/form-data" x-data="productForm" class="space-y-5"
    data-reorder-url="{{ $product->exists ? route('admin.products.images.reorder', $product) : '' }}"
    data-update-image-template="{{ $product->exists ? route('admin.products.images.update', [$product, '__IMAGE__']) : '' }}"
    data-delete-image-template="{{ $product->exists ? route('admin.products.images.destroy', [$product, '__IMAGE__']) : '' }}">
    @csrf
    @if ($method)
        @method($method)
    @endif

    <div class="flex flex-wrap gap-1 rounded-lg border border-zinc-200 bg-zinc-50 p-1 dark:border-zinc-800 dark:bg-zinc-900">
        @foreach (['general' => 'General', 'media' => 'Media', 'pricing' => 'Pricing', 'inventory' => 'Inventory', 'variants' => 'Variants', 'seo' => 'SEO'] as $key => $label)
            <button type="button" @click="show{{ ucfirst($key) }}" :class="{{ $key }}TabClass" class="rounded-md px-3 py-2 text-[13px] font-medium transition">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div x-show="isGeneral" x-cloak class="grid grid-cols-1 gap-5 sm:grid-cols-2">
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
            <div class="mt-1 flex gap-1 rounded-t-md border border-b-0 border-zinc-200 p-1 dark:border-zinc-800">
                <button type="button" data-rich-action="bold" class="rounded px-2 py-1 text-[12px] font-bold hover:bg-zinc-100 dark:hover:bg-zinc-800">B</button>
                <button type="button" data-rich-action="italic" class="rounded px-2 py-1 text-[12px] italic hover:bg-zinc-100 dark:hover:bg-zinc-800">I</button>
                <button type="button" data-rich-action="insertUnorderedList" class="rounded px-2 py-1 text-[12px] hover:bg-zinc-100 dark:hover:bg-zinc-800">List</button>
            </div>
            <textarea id="description" name="description" maxlength="50000" rows="10" data-rich-target class="w-full rounded-b-md border border-zinc-200 bg-transparent px-3 py-2 text-[13px] outline-none focus:border-zinc-400 dark:border-zinc-800">{{ old('description', $product->description) }}</textarea>
            @error('description') <p class="mt-1 text-[12px] text-red-600">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-2">
            <label class="text-[13px] font-medium text-zinc-700 dark:text-zinc-300">Technical specifications</label>
            <div class="mt-2 grid gap-2">
                @foreach (['processor' => 'Processor', 'ram' => 'RAM', 'storage' => 'Storage', 'screen' => 'Screen', 'battery' => 'Battery', 'ports' => 'Ports', 'warranty' => 'Warranty'] as $key => $label)
                    @php($specValue = collect(old('specifications', data_get($product->meta, 'specifications', [])))->first(fn ($row) => is_array($row) && strcasecmp((string) ($row['key'] ?? ''), $key) === 0))
                    <div class="grid grid-cols-1 items-center gap-2 sm:grid-cols-[120px_1fr]">
                        <span class="text-[12px] text-zinc-500">{{ $label }}</span>
                        <input name="specifications[{{ $loop->index }}][key]" type="hidden" value="{{ $key }}">
                        <input name="specifications[{{ $loop->index }}][value]" value="{{ data_get($specValue, 'value') }}" class="rounded-md border-zinc-200 text-[13px]" aria-label="{{ $label }}">
                    </div>
                @endforeach
            </div>
        </div>
        <div class="sm:col-span-2 flex flex-wrap gap-6">
            <label class="inline-flex items-center gap-2 text-[13px]"><input name="is_active" type="checkbox" value="1" @checked(old('is_active', $product->is_active)) class="rounded border-zinc-300"> Publish</label>
            <label class="inline-flex items-center gap-2 text-[13px]"><input name="is_featured" type="checkbox" value="1" @checked(old('is_featured', $product->is_featured)) class="rounded border-zinc-300"> Featured</label>
            <label class="inline-flex items-center gap-2 text-[13px]">Publish date
                <input name="published_at" type="datetime-local" value="{{ old('published_at', $product->published_at?->format('Y-m-d\\TH:i')) }}" class="rounded-md border-zinc-200 text-[13px]">
            </label>
        </div>
    </div>

    <div x-show="isMedia" x-cloak x-data="productMediaUpload" data-existing-count="{{ $product->images->count() }}" class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_280px]">
        <div class="space-y-4">
            <label class="block rounded-lg border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-700"
                @dragover.prevent @drop.prevent="handleDrop">
                <p class="text-[13px] font-medium text-zinc-900 dark:text-zinc-100">Drag and drop product images, or choose files</p>
                <p class="mt-1 text-[12px] text-zinc-500">JPEG, PNG or WebP. Maximum 5 MB each, 12 images total.</p>
                <input x-ref="fileInput" name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple @change="handleFileSelection" class="mt-4 block w-full text-[13px] file:mr-3 file:rounded-md file:border-0 file:bg-zinc-900 file:px-3 file:py-2 file:text-white dark:file:bg-white dark:file:text-zinc-950">
            </label>
            <template x-if="hasErrors">
                <div class="rounded-md border border-red-200 bg-red-50 p-3 text-[12px] text-red-700" x-text="errorMessage"></div>
            </template>
            @if ($product->images->isNotEmpty())
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ($product->images as $image)
                        <div draggable="true" data-image-id="{{ $image->id }}" class="overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-800">
                            <img src="{{ $image->url }}" alt="{{ $image->alt_text }}" class="h-36 w-full object-cover">
                            <div class="space-y-2 p-2">
                                <input name="image_alt_{{ $image->id }}" value="{{ $image->alt_text }}" form="" aria-label="Image alt text" class="w-full rounded-md border-zinc-200 text-[11px]" data-alt-id="{{ $image->id }}">
                                <div class="flex items-center justify-between">
                                    <button type="button" class="{{ $image->is_primary ? 'text-amber-500' : 'text-zinc-400' }} text-[14px]" data-primary-id="{{ $image->id }}" aria-label="Set as main image">★</button>
                                    <label class="cursor-pointer text-[11px] font-medium text-zinc-600">Replace<input type="file" accept="image/jpeg,image/png,image/webp" class="hidden" data-replace-id="{{ $image->id }}"></label>
                                    <button type="button" class="text-[11px] text-red-600" data-delete-id="{{ $image->id }}">Delete</button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
            <x-input name="image_urls" label="Image URLs" value="" help="One secure http(s) image URL per line." />
        </div>
        <aside class="rounded-lg border border-zinc-200 p-3 dark:border-zinc-800">
            <p class="mb-2 text-[12px] font-medium text-zinc-500">Live storefront preview</p>
            <div class="overflow-hidden rounded-xl bg-zinc-100 dark:bg-zinc-900">
                <div class="aspect-square bg-zinc-200 dark:bg-zinc-800">
                    @if ($product->images->first())
                        <img src="{{ $product->images->first()->url }}" alt="" class="h-full w-full object-cover">
                    @endif
                </div>
                <div class="p-3">
                    <p class="text-[11px] text-zinc-500">{{ $product->category?->name }}</p>
                    <p class="mt-1 font-semibold">{{ old('name', $product->name) ?: 'Product name' }}</p>
                    <p class="mt-2 text-sm font-bold">{{ $product->currency ?? 'ETB' }} {{ old('price', $product->price) }}</p>
                </div>
            </div>
        </aside>
    </div>

    <div x-show="isPricing" x-cloak class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-input name="price" label="Selling price" type="number" :value="old('price', $product->price)" required />
        <x-input name="compare_at_price" label="Compare-at price" type="number" :value="old('compare_at_price', $product->compare_at_price)" />
        <x-input name="cost_price" label="Cost price" type="number" :value="old('cost_price', $product->cost_price)" />
        <x-input name="currency" label="Currency" :value="old('currency', $product->currency ?? 'ETB')" maxlength="3" />
        <x-select name="tax_class" label="Tax class" :options="['standard' => 'Standard', 'zero' => 'Zero-rated', 'exempt' => 'Exempt']" :value="old('tax_class', 'standard')" />
    </div>

    <div x-show="isInventory" x-cloak class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-input name="sku" label="SKU" :value="old('sku', $product->sku)" />
        <x-input name="barcode" label="Barcode" :value="old('barcode', $product->barcode ?? null)" />
        <x-input name="stock_quantity" label="Stock quantity" type="number" :value="old('stock_quantity', $product->stock_quantity)" required />
        <x-input name="low_stock_threshold" label="Low-stock threshold" type="number" :value="old('low_stock_threshold', $product->low_stock_threshold)" />
        <label class="inline-flex items-center gap-2 text-[13px]"><input name="track_stock" type="checkbox" value="1" @checked(old('track_stock', true)) class="rounded border-zinc-300"> Track stock</label>
        <label class="inline-flex items-center gap-2 text-[13px]"><input name="allow_backorder" type="checkbox" value="1" @checked(old('allow_backorder', false)) class="rounded border-zinc-300"> Allow backorders</label>
    </div>

    <div x-show="isVariants" x-cloak class="space-y-5">
        <section class="space-y-3">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-[13px] font-semibold">Options</h3>
                    <p class="text-[12px] text-zinc-500">Define Colour, Storage, Memory or Size values.</p>
                </div>
            </div>
            @foreach ($product->options as $optionIndex => $option)
                <div class="grid gap-3 rounded-lg border border-zinc-200 p-3 dark:border-zinc-800 sm:grid-cols-[150px_120px_1fr]">
                    <input name="options[{{ $optionIndex }}][name]" value="{{ $option->name }}" class="rounded-md border-zinc-200 text-[13px]" aria-label="Option name">
                    <select name="options[{{ $optionIndex }}][type]" class="rounded-md border-zinc-200 text-[13px]" aria-label="Option type">
                        <option value="text" @selected($option->type !== 'colour')>Text</option>
                        <option value="colour" @selected($option->type === 'colour')>Colour</option>
                    </select>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($option->values as $valueIndex => $value)
                            <div class="flex gap-2">
                                <input name="options[{{ $optionIndex }}][values][{{ $valueIndex }}][value]" value="{{ $value->value }}" class="min-w-0 flex-1 rounded-md border-zinc-200 text-[13px]" aria-label="{{ $option->name }} value">
                                <input name="options[{{ $optionIndex }}][values][{{ $valueIndex }}][hex]" type="color" value="{{ $value->hex ?: '#2563eb' }}" class="h-9 w-12 rounded-md border-zinc-200 p-1" aria-label="{{ $option->name }} colour">
                            </div>
                        @endforeach
                        @if ($option->values->isEmpty())
                            <input name="options[{{ $optionIndex }}][values][0][value]" placeholder="Value" class="rounded-md border-zinc-200 text-[13px]" aria-label="Option value">
                        @endif
                    </div>
                </div>
            @endforeach
            @if ($product->options->isEmpty())
                <div class="grid gap-3 rounded-lg border border-zinc-200 p-3 dark:border-zinc-800 sm:grid-cols-[150px_120px_1fr]">
                    <input name="options[0][name]" placeholder="Colour" class="rounded-md border-zinc-200 text-[13px]" aria-label="Option name">
                    <select name="options[0][type]" class="rounded-md border-zinc-200 text-[13px]" aria-label="Option type">
                        <option value="text">Text</option>
                        <option value="colour">Colour</option>
                    </select>
                    <div class="flex gap-2">
                        <input name="options[0][values][0][value]" placeholder="Black" class="min-w-0 flex-1 rounded-md border-zinc-200 text-[13px]" aria-label="Option value">
                        <input name="options[0][values][0][hex]" type="color" value="#111111" class="h-9 w-12 rounded-md border-zinc-200 p-1" aria-label="Option colour">
                    </div>
                </div>
            @endif
        </section>

        <section class="space-y-3">
            <div>
                <h3 class="text-[13px] font-semibold">Variant matrix</h3>
                <p class="text-[12px] text-zinc-500">Edit price, compare-at price, SKU, barcode and stock for each row.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <label class="text-[12px] text-zinc-500">Bulk price
                    <input id="bulkVariantPrice" type="number" min="0" step="0.01" class="ml-1 h-8 w-28 rounded-md border border-zinc-200 px-2 text-[13px] dark:border-zinc-800">
                </label>
                <button type="button" id="setAllVariantPrices" class="h-8 rounded-md border border-zinc-200 px-3 text-[12px] font-medium dark:border-zinc-800">Set all</button>
                <label class="text-[12px] text-zinc-500">Increase
                    <input id="increaseVariantPercent" type="number" step="0.1" value="0" class="ml-1 h-8 w-20 rounded-md border border-zinc-200 px-2 text-[13px] dark:border-zinc-800">%
                </label>
                <button type="button" id="increaseVariantPrices" class="h-8 rounded-md border border-zinc-200 px-3 text-[12px] font-medium dark:border-zinc-800">Apply</button>
            </div>
            <button type="button" id="generateVariantMatrix" class="w-fit rounded-md border border-zinc-200 px-3 py-2 text-[12px] font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-900">Generate variant matrix</button>
            <div id="variantMatrix" class="space-y-3">
            @foreach ($product->variants as $variantIndex => $variant)
                @php($attributes = $variant->attributes ?: [])
                <div class="grid gap-2 rounded-lg border border-zinc-200 p-3 dark:border-zinc-800 md:grid-cols-[minmax(140px,1fr)_150px_110px_110px_100px_100px]">
                    <input name="variants[{{ $variantIndex }}][id]" type="hidden" value="{{ $variant->id }}">
                    <input name="variants[{{ $variantIndex }}][name]" value="{{ old('variants.'.$variantIndex.'.name', $variant->name) }}" class="rounded-md border-zinc-200 text-[13px]" aria-label="Variant name">
                    <input name="variants[{{ $variantIndex }}][sku]" value="{{ old('variants.'.$variantIndex.'.sku', $variant->sku) }}" class="rounded-md border-zinc-200 text-[13px]" aria-label="Variant SKU">
                    <input name="variants[{{ $variantIndex }}][price]" type="number" min="0" step="0.01" value="{{ old('variants.'.$variantIndex.'.price', $variant->price) }}" class="rounded-md border-zinc-200 text-[13px]" aria-label="Variant price">
                    <input name="variants[{{ $variantIndex }}][compare_at_price]" type="number" min="0" step="0.01" value="{{ old('variants.'.$variantIndex.'.compare_at_price', $variant->compare_at_price) }}" class="rounded-md border-zinc-200 text-[13px]" aria-label="Compare-at price">
                    <input name="variants[{{ $variantIndex }}][barcode]" value="{{ old('variants.'.$variantIndex.'.barcode', data_get($attributes, 'barcode')) }}" class="rounded-md border-zinc-200 text-[13px]" aria-label="Barcode">
                    <input name="variants[{{ $variantIndex }}][stock_quantity]" type="number" min="0" step="1" value="{{ old('variants.'.$variantIndex.'.stock_quantity', $variant->stock_quantity) }}" class="rounded-md border-zinc-200 text-[13px]" aria-label="Variant stock">
                    @foreach ($attributes as $attributeName => $attributeValue)
                        @unless ($attributeName === 'barcode')
                            <input name="variants[{{ $variantIndex }}][attributes][{{ $attributeName }}]" type="hidden" value="{{ $attributeValue }}">
                        @endunless
                    @endforeach
                </div>
            @endforeach
            @if ($product->variants->isEmpty())
                <p class="rounded-lg border border-dashed border-zinc-300 p-6 text-center text-[13px] text-zinc-500 dark:border-zinc-700">Save the product to add generated variants.</p>
            @endif
            </div>
        </section>
    </div>

    <div x-show="isSeo" x-cloak class="grid gap-5">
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
