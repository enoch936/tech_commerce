@extends('layouts.admin')

@section('title', 'Products')
@section('heading', 'Products')

@section('page-actions')
    <x-button href="{{ route('admin.products.create') }}" icon="plus">Add product</x-button>
@endsection

@section('content')
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div id="productListTools" class="flex flex-wrap items-center gap-2">
            <select id="savedProductView" aria-label="Saved filter view" class="h-9 rounded-md border border-zinc-200 px-3 text-[13px] dark:border-zinc-800">
                <option value="">Saved views</option>
            </select>
            <button type="button" id="saveProductView" class="h-9 rounded-md border border-zinc-200 px-3 text-[13px] font-medium dark:border-zinc-800">Save view</button>
            <details class="relative">
                <summary class="h-9 cursor-pointer list-none rounded-md border border-zinc-200 px-3 py-2 text-[13px] font-medium dark:border-zinc-800">Columns</summary>
                <div id="productColumnChooser" class="absolute left-0 z-30 mt-2 grid w-44 gap-2 rounded-lg border border-zinc-200 bg-white p-3 shadow-lg dark:border-zinc-800 dark:bg-zinc-950">
                    @foreach (['Product','SKU','Category','Price','Stock','Status','Actions'] as $column)
                        <label class="flex items-center gap-2 text-[12px]"><input type="checkbox" data-column="{{ $loop->index }}" checked> {{ $column }}</label>
                    @endforeach
                </div>
            </details>
        </div>
        <form method="GET" action="{{ route('admin.products.index') }}" class="flex flex-wrap gap-2" role="search">
            <div>
                <label for="q" class="sr-only">Search products</label>
                <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Search name or SKU" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] text-zinc-950 shadow-sm outline-none placeholder:text-zinc-400 focus-visible:ring-1 focus-visible:ring-zinc-950 dark:border-zinc-800 dark:text-zinc-50 dark:focus-visible:ring-zinc-300">
            </div>
            <div>
                <label for="category_id" class="sr-only">Filter by category</label>
                <select id="category_id" name="category_id" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] text-zinc-950 shadow-sm outline-none placeholder:text-zinc-400 focus-visible:ring-1 focus-visible:ring-zinc-950 dark:border-zinc-800 dark:text-zinc-50 dark:focus-visible:ring-zinc-300">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->getKey() }}" @selected((string) request('category_id') === (string) $category->getKey())>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="brand_id" class="sr-only">Filter by brand</label>
                <select id="brand_id" name="brand_id" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800 dark:text-zinc-50">
                    <option value="">All brands</option>
                    @foreach ($brands as $brand)
                        <option value="{{ $brand->getKey() }}" @selected((string) request('brand_id') === (string) $brand->getKey())>{{ $brand->name }}</option>
                    @endforeach
                </select>
            </div>
            <select name="status" aria-label="Filter by status" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800">
                <option value="">All statuses</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                <option value="featured" @selected(request('status') === 'featured')>Featured</option>
            </select>
            <select name="stock" aria-label="Filter by stock" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800">
                <option value="">Any stock</option>
                <option value="in" @selected(request('stock') === 'in')>In stock</option>
                <option value="low" @selected(request('stock') === 'low')>Low stock</option>
                <option value="out" @selected(request('stock') === 'out')>Out of stock</option>
            </select>
            <input name="min_price" type="number" min="0" step="0.01" value="{{ request('min_price') }}" aria-label="Minimum price" placeholder="Min price" class="h-9 w-28 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800 dark:text-zinc-50">
            <input name="max_price" type="number" min="0" step="0.01" value="{{ request('max_price') }}" aria-label="Maximum price" placeholder="Max price" class="h-9 w-28 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800 dark:text-zinc-50">
            <select name="sort" aria-label="Sort products" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800">
                <option value="">Newest</option>
                <option value="name_asc" @selected(request('sort') === 'name_asc')>Name A–Z</option>
                <option value="price_asc" @selected(request('sort') === 'price_asc')>Price low–high</option>
                <option value="price_desc" @selected(request('sort') === 'price_desc')>Price high–low</option>
                <option value="stock_asc" @selected(request('sort') === 'stock_asc')>Stock low–high</option>
                <option value="stock_desc" @selected(request('sort') === 'stock_desc')>Stock high–low</option>
            </select>
            <x-button type="submit" class="">Filter</x-button>
        </form>
    </div>

    <x-card>
        @if ($products->isEmpty())
            <p class="text-[13px] text-zinc-500 dark:text-zinc-400">No products found.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-left">
                    <x-table-head :columns="['Product', 'SKU', 'Category', 'Price', 'Stock', 'Status']">
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Actions</th>
                    </x-table-head>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                        @foreach ($products as $product)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        @if ($product->primary_image_url)
                                            <img src="{{ $product->primary_image_url }}" alt="" class="h-10 w-10 rounded-md object-cover">
                                        @else
                                            <div class="flex h-10 w-10 items-center justify-center rounded-md bg-zinc-100 text-[11px] text-zinc-400 dark:bg-zinc-900">—</div>
                                        @endif
                                        <div>
                                            <p class="text-[13px] font-medium text-zinc-950 dark:text-zinc-50">{{ $product->name }}</p>
                                            <p class="mt-0.5 text-[11px] text-zinc-500">/{{ $product->slug }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-[13px] text-zinc-600 dark:text-zinc-400">{{ data_get($product, 'sku', '-') }}</td>
                                <td class="px-4 py-3 text-[13px] text-zinc-600 dark:text-zinc-400">{{ data_get($product, 'category.name', '-') }}</td>
                                <td data-column-cell="3" class="px-4 py-3 text-[13px] text-zinc-600 dark:text-zinc-400">
                                    <input type="number" min="0" step="0.01" value="{{ number_format((float) data_get($product, 'price', 0), 2, '.', '') }}" data-quick-price="{{ $product->id }}" aria-label="Price for {{ $product->name }}" class="h-8 w-24 rounded-md border border-zinc-200 px-2 text-[13px] dark:border-zinc-800">
                                </td>
                                <td data-column-cell="4" class="px-4 py-3 text-[13px] text-zinc-600 dark:text-zinc-400">
                                    <input type="number" min="0" step="1" value="{{ (int) $product->stock_quantity }}" data-quick-stock="{{ $product->id }}" aria-label="Stock for {{ $product->name }}" class="h-8 w-20 rounded-md border border-zinc-200 px-2 text-[13px] dark:border-zinc-800">
                                    @if ((int) $product->stock_quantity <= (int) $product->low_stock_threshold)
                                        <span class="ml-1 text-[11px] text-amber-600">Low</span>
                                    @endif
                                </td>
                                <td data-column-cell="5" class="px-4 py-3 text-[13px]">
                                    <select data-quick-status="{{ $product->id }}" aria-label="Status for {{ $product->name }}" class="h-8 rounded-md border border-zinc-200 px-2 text-[12px] dark:border-zinc-800">
                                        <option value="1" @selected($product->is_active)>Active</option>
                                        <option value="0" @selected(! $product->is_active)>Inactive</option>
                                    </select>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="relative flex items-center justify-end" x-data="productRowActions">
                                        <button type="button" @click="toggleMenu" @click.outside="closeMenu" class="rounded-md border border-zinc-200 px-2 py-1 text-[12px] text-zinc-600 dark:border-zinc-800 dark:text-zinc-400">Actions</button>
                                        <div x-show="menu" x-cloak class="absolute right-0 top-8 z-20 w-36 rounded-lg border border-zinc-200 bg-white p-1 shadow-lg dark:border-zinc-800 dark:bg-zinc-950">
                                        <a href="{{ route('admin.products.edit', $product) }}" class="font-medium text-zinc-950 underline-offset-4 hover:underline dark:text-zinc-50">Edit</a>
                                            <form method="POST" action="{{ route('admin.products.duplicate', $product) }}">@csrf<button type="submit" class="block w-full rounded-md px-3 py-2 text-left text-[13px] hover:bg-zinc-50 dark:hover:bg-zinc-900">Duplicate</button></form>
                                            <button type="button" @click="archive" class="block w-full rounded-md px-3 py-2 text-left text-[13px] text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/30">Archive</button>
                                        </div>
                                        <div x-show="open" x-cloak class="fixed inset-0 z-[80] flex items-center justify-center bg-zinc-950/40 p-4" role="dialog" aria-modal="true">
                                            <div class="w-full max-w-sm rounded-xl border border-zinc-200 bg-white p-5 shadow-xl dark:border-zinc-800 dark:bg-zinc-950">
                                                <p class="text-[14px] font-semibold">Archive product?</p>
                                                <p class="mt-2 text-[13px] text-zinc-500">{{ $product->name }} will be removed from the storefront.</p>
                                                <div class="mt-5 flex justify-end gap-2">
                                                    <button type="button" @click="closeArchive" class="rounded-md px-3 py-2 text-[13px]">Cancel</button>
                                                    <form method="POST" action="{{ route('admin.products.destroy', $product) }}">@csrf @method('DELETE')<button type="submit" class="rounded-md bg-red-600 px-3 py-2 text-[13px] font-medium text-white">Archive</button></form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <x-pagination :paginator="$products" />
    </x-card>
@endsection
