<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\InvalidUploadException;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\SecureUploadService;
use App\Support\HtmlSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends AdminController
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Product::class);

        $query = Product::query()->with(['category', 'brand', 'images']);

        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->toString().'%';
            $query->where(function ($inner) use ($term): void {
                $inner->where('name', 'like', $term)
                    ->orWhere('sku', 'like', $term)
                    ->orWhere('slug', 'like', $term);
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->integer('brand_id'));
        }

        if ($request->filled('status')) {
            match ($request->string('status')->toString()) {
                'active' => $query->where('is_active', true),
                'draft' => $query->where('is_active', false),
                'featured' => $query->where('is_featured', true),
                default => null,
            };
        }

        if ($request->filled('stock')) {
            match ($request->string('stock')->toString()) {
                'in' => $query->where('stock_quantity', '>', 0),
                'low' => $query->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->where('stock_quantity', '>', 0),
                'out' => $query->where('stock_quantity', '<=', 0),
                default => null,
            };
        }

        if ($request->filled('min_price') && is_numeric($request->input('min_price'))) {
            $query->where('price', '>=', max(0, (float) $request->input('min_price')));
        }

        if ($request->filled('max_price') && is_numeric($request->input('max_price'))) {
            $query->where('price', '<=', max(0, (float) $request->input('max_price')));
        }

        $sort = $request->string('sort')->toString();
        match ($sort) {
            'name_asc' => $query->orderBy('name'),
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'stock_asc' => $query->orderBy('stock_quantity'),
            'stock_desc' => $query->orderByDesc('stock_quantity'),
            default => $query->latest(),
        };

        $products = $query->paginate(20)->withQueryString();
        $categories = Category::query()->orderBy('name')->get(['id', 'name']);
        $brands = Brand::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.products.index', compact('products', 'categories', 'brands'));
    }

    public function create()
    {
        $this->authorize('create', Product::class);

        return view('admin.products.create', $this->formData(new Product(['currency' => 'ETB', 'is_active' => true, 'is_in_stock' => true, 'low_stock_threshold' => 5])));
    }

    public function store(StoreProductRequest $request, SecureUploadService $uploads): RedirectResponse
    {
        $this->authorize('create', Product::class);

        $data = $request->validated();

        $product = DB::transaction(function () use ($request, $data, $uploads): Product {
            $payload = $this->mapProductAttributes($request, $data);
            $product = Product::query()->create($payload);

            $this->syncInventoryRow($product);
            $this->handleImageInputs($request, $product, $uploads);
            $this->syncVariants($product, (array) ($data['variants'] ?? []));
            $this->refreshPrimaryImage($product);

            $this->audit('product_created', $product, null, [
                'name' => $product->name,
                'sku' => $product->sku,
                'price' => (string) $product->price,
                'stock_quantity' => $product->stock_quantity,
            ]);

            return $product;
        });

        return redirect()->route('admin.products.edit', $product)->with('success', 'Product created successfully.');
    }

    public function edit(mixed $product)
    {
        /** @var Product $product */
        $product = $this->resolve(Product::class, $product);
        $product->load(['images' => fn ($q) => $q->orderBy('sort_order'), 'variants']);
        $this->authorize('update', $product);

        return view('admin.products.edit', $this->formData($product));
    }

    public function update(UpdateProductRequest $request, mixed $product, SecureUploadService $uploads): RedirectResponse
    {
        /** @var Product $product */
        $product = $this->resolve(Product::class, $product);
        $this->authorize('update', $product);

        $data = $request->validated();
        $oldValues = [
            'name' => $product->name,
            'price' => (string) $product->price,
            'stock_quantity' => $product->stock_quantity,
            'is_active' => $product->is_active,
        ];

        DB::transaction(function () use ($request, $product, $data, $oldValues, $uploads): void {
            $payload = $this->mapProductAttributes($request, $data, $product);
            $product->update($payload);

            $this->syncInventoryRow($product);
            $this->handleImageInputs($request, $product, $uploads);
            if ($request->has('variants')) {
                $this->syncVariants($product, (array) ($data['variants'] ?? []));
            }
            $this->refreshPrimaryImage($product);

            $event = ((float) $oldValues['price'] !== (float) $product->price)
                ? 'product_price_changed'
                : 'product_updated';

            $this->audit($event, $product, $oldValues, [
                'name' => $product->name,
                'price' => (string) $product->price,
                'stock_quantity' => $product->stock_quantity,
                'is_active' => $product->is_active,
            ]);
        });

        return redirect()->route('admin.products.edit', $product)->with('success', 'Product updated successfully.');
    }

    public function destroy(mixed $product): RedirectResponse
    {
        /** @var Product $product */
        $product = $this->resolve(Product::class, $product);
        $this->authorize('delete', $product);

        $this->audit('product_archived', $product, ['name' => $product->name, 'is_active' => $product->is_active], null);
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product archived.');
    }

    public function duplicate(mixed $product): RedirectResponse
    {
        /** @var Product $source */
        $source = $this->resolve(Product::class, $product);
        $this->authorize('create', Product::class);

        $copy = DB::transaction(function () use ($source): Product {
            $clone = $source->replicate(['slug', 'sku', 'published_at']);
            $clone->name = $source->name.' (Copy)';
            $clone->slug = $this->uniqueSlug($source->slug.'-copy');
            $clone->sku = $source->sku ? $source->sku.'-COPY-'.strtoupper(Str::random(4)) : null;
            $clone->is_active = false;
            $clone->published_at = null;
            $clone->save();

            $this->syncInventoryRow($clone);

            foreach ($source->images()->orderBy('sort_order')->get() as $image) {
                $clone->images()->create([
                    'url' => $image->url,
                    'alt_text' => $image->alt_text,
                    'sort_order' => $image->sort_order,
                    'is_primary' => $image->is_primary,
                ]);
            }

            $this->audit('product_duplicated', $clone, ['source_id' => $source->id], ['name' => $clone->name]);

            return $clone;
        });

        return redirect()->route('admin.products.edit', $copy)->with('success', 'Product duplicated as draft.');
    }

    public function quickUpdate(Request $request, mixed $product): RedirectResponse|JsonResponse
    {
        /** @var Product $product */
        $product = $this->resolve(Product::class, $product);
        $this->authorize('update', $product);

        $data = $request->validate([
            'price' => ['sometimes', 'required', 'numeric', 'min:0', 'max:99999999.99'],
            'stock_quantity' => ['sometimes', 'required', 'integer', 'min:0', 'max:1000000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $old = [
            'price' => (string) $product->price,
            'stock_quantity' => $product->stock_quantity,
            'is_active' => $product->is_active,
        ];

        $updates = $data;
        if (array_key_exists('stock_quantity', $updates)) {
            $updates['is_in_stock'] = (int) $updates['stock_quantity'] > 0;
        }

        $product->update($updates);
        $this->syncInventoryRow($product);
        $this->audit('product_quick_updated', $product, $old, $updates);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'product' => $product->fresh()]);
        }

        return back()->with('success', 'Product updated.');
    }

    public function bulk(Request $request): RedirectResponse|StreamedResponse
    {
        $this->authorize('viewAny', Product::class);

        $data = $request->validate([
            'action' => ['required', 'string', 'in:publish,unpublish,archive,category,export'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:products,id'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        $query = Product::query()->whereIn('id', $data['ids']);

        if ($data['action'] === 'export') {
            return $this->streamCsv($query->with('category')->get());
        }

        if ($data['action'] === 'archive') {
            $this->authorize('delete', new Product);
            $count = $query->count();
            $query->delete();
            $this->audit('products_bulk_archived', null, null, ['count' => $count, 'ids' => $data['ids']]);

            return back()->with('success', "{$count} products archived.");
        }

        $this->authorize('update', new Product);

        match ($data['action']) {
            'publish' => $query->update(['is_active' => true, 'published_at' => now()]),
            'unpublish' => $query->update(['is_active' => false]),
            'category' => $data['category_id'] ? $query->update(['category_id' => (int) $data['category_id']]) : null,
            default => null,
        };

        $this->audit('products_bulk_'.$data['action'], null, null, ['ids' => $data['ids']]);

        return back()->with('success', 'Bulk action completed.');
    }

    public function exportCsv(): StreamedResponse
    {
        $this->authorize('viewAny', Product::class);

        return $this->streamCsv(Product::query()->with(['category', 'brand'])->orderBy('id')->get());
    }

    public function importCsv(Request $request): RedirectResponse
    {
        $this->authorize('create', Product::class);

        $request->validate([
            'csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $handle = fopen((string) $request->file('csv')->getRealPath(), 'r');
        if (! $handle) {
            return back()->withErrors(['csv' => 'Unable to read uploaded CSV file.']);
        }

        $header = fgetcsv($handle);
        if (! is_array($header)) {
            fclose($handle);

            return back()->withErrors(['csv' => 'CSV header row is missing.']);
        }

        $columns = array_map(static fn ($col): string => strtolower(trim((string) $col)), $header);
        $defaultCategory = Category::query()->orderBy('id')->first();
        if (! $defaultCategory) {
            fclose($handle);

            return back()->withErrors(['csv' => 'Create at least one category before importing products.']);
        }

        $imported = 0;
        while (($row = fgetcsv($handle)) !== false && $imported < 500) {
            $mapped = array_combine($columns, array_pad($row, count($columns), null));
            if (! is_array($mapped)) {
                continue;
            }
            $name = trim((string) ($mapped['name'] ?? ''));
            $price = $mapped['price'] ?? null;
            if ($name === '' || ! is_numeric($price) || (float) $price < 0) {
                continue;
            }
            $stock = max(0, (int) ($mapped['stock_quantity'] ?? $mapped['stock'] ?? 0));
            $sku = trim((string) ($mapped['sku'] ?? ''));
            $slug = $this->uniqueSlug($name);

            $product = Product::query()->create([
                'category_id' => $defaultCategory->id,
                'name' => $name,
                'slug' => $slug,
                'sku' => $sku !== '' && ! Product::where('sku', $sku)->exists() ? $sku : null,
                'short_description' => substr(trim((string) ($mapped['short_description'] ?? '')), 0, 500) ?: null,
                'price' => round((float) $price, 2),
                'currency' => 'ETB',
                'stock_quantity' => $stock,
                'is_in_stock' => $stock > 0,
                'is_active' => true,
                'published_at' => now(),
            ]);
            $this->syncInventoryRow($product);
            $imported++;
        }

        fclose($handle);
        $this->audit('products_csv_imported', null, null, ['count' => $imported]);

        return redirect()->route('admin.products.index')->with('success', "Imported {$imported} products.");
    }

    public function uploadImage(Request $request, Product $product, SecureUploadService $uploads): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $product);

        $request->validate([
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'image_url' => ['nullable', 'string', 'max:2048'],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            if ($request->hasFile('image')) {
                $stored = $uploads->storeImage($request->file('image'));
            } elseif ($request->filled('image_url')) {
                $stored = $uploads->storeImageFromUrl((string) $request->input('image_url'));
            } else {
                return $request->expectsJson()
                    ? response()->json(['message' => 'Provide an image file or URL.'], 422)
                    : back()->withErrors(['image' => 'Provide an image file or URL.']);
            }
        } catch (InvalidUploadException $exception) {
            return $request->expectsJson()
                ? response()->json(['message' => $exception->getMessage()], 422)
                : back()->withErrors(['image' => $exception->getMessage()]);
        }

        $nextOrder = (int) ($product->images()->max('sort_order') ?? -1) + 1;
        $isPrimary = $product->images()->count() === 0;

        $image = $product->images()->create([
            'url' => $stored['url'],
            'alt_text' => trim((string) $request->input('alt_text', $product->name)) ?: $product->name,
            'sort_order' => $nextOrder,
            'is_primary' => $isPrimary,
        ]);

        $this->refreshPrimaryImage($product);
        $this->audit('product_image_added', $product, null, ['image_id' => $image->id, 'url' => $image->url]);

        if ($request->expectsJson()) {
            return response()->json([
                'image' => $image,
                'variants' => $stored['variants'],
            ], 201);
        }

        return back()->with('success', 'Image added to product gallery.');
    }

    public function updateImage(Request $request, Product $product, ProductImage $image): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $product);
        abort_if((int) $image->product_id !== (int) $product->id, 404);

        $data = $request->validate([
            'alt_text' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        if (! empty($data['is_primary'])) {
            $product->images()->update(['is_primary' => false]);
            $image->is_primary = true;
        }
        if (array_key_exists('alt_text', $data)) {
            $image->alt_text = $data['alt_text'];
        }
        if (array_key_exists('sort_order', $data)) {
            $image->sort_order = (int) $data['sort_order'];
        }
        $image->save();

        $this->refreshPrimaryImage($product);

        if ($request->expectsJson()) {
            return response()->json(['image' => $image]);
        }

        return back()->with('success', 'Image updated.');
    }

    public function reorderImages(Request $request, Product $product): JsonResponse
    {
        $this->authorize('update', $product);

        $data = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['integer'],
        ]);

        foreach (array_values($data['order']) as $index => $imageId) {
            ProductImage::query()
                ->where('product_id', $product->id)
                ->where('id', (int) $imageId)
                ->update(['sort_order' => $index]);
        }

        return response()->json(['ok' => true]);
    }

    public function deleteImage(Request $request, Product $product, ProductImage $image): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $product);
        abort_if((int) $image->product_id !== (int) $product->id, 404);

        $url = (string) $image->url;
        $image->delete();

        if (str_starts_with($url, '/storage/uploads/')) {
            $relative = substr($url, strlen('/storage/'));
            Storage::disk('public')->delete($relative);
        }

        $this->refreshPrimaryImage($product);
        $this->audit('product_image_deleted', $product, ['url' => $url], null);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'Image removed.');
    }

    private function mapProductAttributes(Request $request, array $data, ?Product $existing = null): array
    {
        $name = trim((string) $data['name']);
        $slugInput = trim((string) ($data['slug'] ?? ''));
        $slug = $slugInput !== ''
            ? Str::slug($slugInput)
            : ($existing ? $existing->slug : $this->uniqueSlug($name));

        $stockQty = (int) $data['stock_quantity'];
        $existingMeta = is_array($existing?->meta) ? $existing->meta : [];
        $tags = isset($data['tags'])
            ? array_values(array_filter(array_map('trim', explode(',', (string) $data['tags']))))
            : ($existingMeta['tags'] ?? []);
        $keyFeatures = isset($data['key_features'])
            ? array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $data['key_features']) ?: [])))
            : ($existingMeta['key_features'] ?? []);
        $specs = isset($data['specifications'])
            ? array_values(array_filter((array) $data['specifications'], static fn ($row): bool => is_array($row) && trim((string) ($row['key'] ?? '')) !== ''))
            : ($existingMeta['specifications'] ?? []);

        $meta = array_merge($existingMeta, [
            'barcode' => $data['barcode'] ?? ($existingMeta['barcode'] ?? null),
            'tags' => $tags,
            'key_features' => $keyFeatures,
            'specifications' => $specs,
            'seo_title' => $data['seo_title'] ?? ($existingMeta['seo_title'] ?? null),
            'seo_description' => $data['seo_description'] ?? ($existingMeta['seo_description'] ?? null),
            'tax_class' => $data['tax_class'] ?? ($existingMeta['tax_class'] ?? 'standard'),
            'track_stock' => $request->boolean('track_stock', true),
            'allow_backorder' => $request->boolean('allow_backorder', false),
            'related_product_ids' => isset($data['related_product_ids'])
                ? array_values(array_unique(array_map('intval', (array) $data['related_product_ids'])))
                : ($existingMeta['related_product_ids'] ?? []),
        ]);

        return [
            'category_id' => (int) $data['category_id'],
            'brand_id' => ! empty($data['brand_id']) ? (int) $data['brand_id'] : null,
            'name' => $name,
            'slug' => $slug,
            'sku' => ! empty($data['sku']) ? trim((string) $data['sku']) : null,
            'short_description' => isset($data['short_description']) ? trim((string) $data['short_description']) : null,
            'description' => isset($data['description']) ? HtmlSanitizer::cleanRich((string) $data['description']) : null,
            'price' => round((float) $data['price'], 2),
            'compare_at_price' => isset($data['compare_at_price']) && $data['compare_at_price'] !== '' ? round((float) $data['compare_at_price'], 2) : null,
            'cost_price' => isset($data['cost_price']) && $data['cost_price'] !== '' ? round((float) $data['cost_price'], 2) : null,
            'currency' => strtoupper((string) ($data['currency'] ?? 'ETB')),
            'stock_quantity' => $stockQty,
            'low_stock_threshold' => (int) ($data['low_stock_threshold'] ?? 5),
            'badge' => isset($data['badge']) ? trim((string) $data['badge']) : null,
            'primary_image_url' => isset($data['primary_image_url']) && trim((string) $data['primary_image_url']) !== ''
                ? trim((string) $data['primary_image_url'])
                : ($existing?->primary_image_url),
            'published_at' => $data['published_at'] ?? ($request->boolean('is_active') ? ($existing?->published_at ?: now()) : null),
            'is_active' => $request->boolean('is_active'),
            'is_featured' => $request->boolean('is_featured'),
            'is_in_stock' => $request->has('is_in_stock') ? $request->boolean('is_in_stock') : $stockQty > 0,
            'meta' => $meta,
        ];
    }

    private function handleImageInputs(Request $request, Product $product, SecureUploadService $uploads): void
    {
        $nextOrder = (int) ($product->images()->max('sort_order') ?? -1) + 1;

        foreach ((array) $request->file('images', []) as $file) {
            if (! $file) {
                continue;
            }
            $stored = $uploads->storeImage($file);
            $product->images()->create([
                'url' => $stored['url'],
                'alt_text' => $product->name,
                'sort_order' => $nextOrder++,
                'is_primary' => $product->images()->count() === 0,
            ]);
        }

        $urlLines = preg_split('/\r?\n/', trim((string) $request->input('image_urls', ''))) ?: [];
        foreach ($urlLines as $url) {
            $url = trim($url);
            if ($url === '') {
                continue;
            }
            $stored = $uploads->storeImageFromUrl($url);
            $product->images()->create([
                'url' => $stored['url'],
                'alt_text' => $product->name,
                'sort_order' => $nextOrder++,
                'is_primary' => $product->images()->count() === 0,
            ]);
        }
    }

    private function syncVariants(Product $product, array $rows): void
    {
        $keptIds = [];

        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $variantId = isset($row['id']) && is_numeric($row['id']) ? (int) $row['id'] : null;
            $attributes = [
                'name' => $name,
                'sku' => ! empty($row['sku']) ? trim((string) $row['sku']) : ($product->sku ? $product->sku.'-'.strtoupper(Str::random(4)) : null),
                'price' => round((float) ($row['price'] ?? $product->price), 2),
                'currency' => $product->currency ?: 'ETB',
                'stock_quantity' => max(0, (int) ($row['stock_quantity'] ?? 0)),
                'is_active' => array_key_exists('is_active', $row) ? (bool) $row['is_active'] : true,
            ];

            if ($variantId) {
                $variant = ProductVariant::query()->where('product_id', $product->id)->where('id', $variantId)->first();
                if ($variant) {
                    $variant->update($attributes);
                    $keptIds[] = $variant->id;
                    $this->syncVariantInventory($product, $variant);

                    continue;
                }
            }

            $created = $product->variants()->create($attributes);
            $keptIds[] = $created->id;
            $this->syncVariantInventory($product, $created);
        }

        if ($rows !== []) {
            $product->variants()->whereNotIn('id', $keptIds)->delete();
        }
    }

    private function syncInventoryRow(Product $product): void
    {
        Inventory::query()->updateOrCreate(
            ['product_id' => $product->id, 'product_variant_id' => null],
            [
                'sku' => $product->sku,
                'quantity' => $product->stock_quantity,
                'low_stock_threshold' => $product->low_stock_threshold,
                'manage_stock' => (bool) data_get($product->meta, 'track_stock', true),
                'allow_backorder' => (bool) data_get($product->meta, 'allow_backorder', false),
            ],
        );
    }

    private function syncVariantInventory(Product $product, ProductVariant $variant): void
    {
        Inventory::query()->updateOrCreate(
            ['product_id' => $product->id, 'product_variant_id' => $variant->id],
            [
                'sku' => $variant->sku,
                'quantity' => $variant->stock_quantity,
                'low_stock_threshold' => $product->low_stock_threshold,
                'manage_stock' => true,
                'allow_backorder' => false,
            ],
        );
    }

    private function refreshPrimaryImage(Product $product): void
    {
        $primary = $product->images()->where('is_primary', true)->orderBy('sort_order')->first()
            ?? $product->images()->orderBy('sort_order')->first();

        if ($primary) {
            if (! $primary->is_primary) {
                $primary->update(['is_primary' => true]);
            }
            $product->update(['primary_image_url' => $primary->url]);
        }
    }

    private function uniqueSlug(string $seed): string
    {
        $base = Str::slug($seed) ?: 'product';
        $slug = $base;
        $i = 1;
        while (Product::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    private function streamCsv($products): StreamedResponse
    {
        return response()->streamDownload(function () use ($products): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Name', 'SKU', 'Category', 'Price', 'Stock', 'Active', 'Featured']);
            foreach ($products as $p) {
                fputcsv($out, [
                    $p->id,
                    $p->name,
                    $p->sku,
                    $p->category?->name,
                    $p->price,
                    $p->stock_quantity,
                    $p->is_active ? 'yes' : 'no',
                    $p->is_featured ? 'yes' : 'no',
                ]);
            }
            fclose($out);
        }, 'products-'.date('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'brands' => Brand::query()->orderBy('name')->get(['id', 'name']),
            'otherProducts' => Product::query()->when($product->exists, fn ($q) => $q->whereKeyNot($product->id))->orderBy('name')->limit(100)->get(['id', 'name']),
        ];
    }
}
