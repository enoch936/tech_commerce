<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\InvalidUploadException;
use App\Http\Requests\Admin\BulkProductRequest;
use App\Http\Requests\Admin\ImportProductCsvRequest;
use App\Http\Requests\Admin\QuickUpdateProductRequest;
use App\Http\Requests\Admin\ReorderProductImagesRequest;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductImageRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Http\Requests\Admin\UploadProductImageRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductOptionValue;
use App\Models\ProductVariant;
use App\Services\SecureUploadService;
use App\Support\CsvSanitizer;
use App\Support\HtmlSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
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
            if ($request->has('options')) {
                $this->syncOptions($product, (array) ($data['options'] ?? []));
            }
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
        $product->load(['images' => fn ($q) => $q->orderBy('sort_order'), 'variants', 'options.values']);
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
            if ($request->has('options')) {
                $this->syncOptions($product, (array) ($data['options'] ?? []));
            }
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

            /** @var ProductImage $image */
            foreach ($source->images()->orderBy('sort_order')->get() as $image) {
                $clone->images()->create([
                    'url' => $image->url,
                    'alt_text' => $image->alt_text,
                    'sort_order' => $image->sort_order,
                    'is_primary' => $image->is_primary,
                    'product_variant_id' => null,
                    'colour_option_value_id' => null,
                ]);
            }

            $valueMap = [];
            foreach ($source->options()->with('values')->orderBy('sort_order')->get() as $sourceOption) {
                $option = $clone->options()->create([
                    'name' => $sourceOption->name,
                    'slug' => $sourceOption->slug,
                    'type' => $sourceOption->type,
                    'sort_order' => $sourceOption->sort_order,
                ]);
                foreach ($sourceOption->values as $sourceValue) {
                    $value = $option->values()->create([
                        'value' => $sourceValue->value,
                        'slug' => $sourceValue->slug,
                        'hex' => $sourceValue->hex,
                        'sort_order' => $sourceValue->sort_order,
                    ]);
                    $valueMap[$sourceValue->id] = $value->id;
                }
            }

            foreach ($source->variants()->get() as $sourceVariant) {
                $variant = $clone->variants()->create([
                    'name' => $sourceVariant->name,
                    'sku' => null,
                    'price' => $sourceVariant->price,
                    'compare_at_price' => $sourceVariant->compare_at_price,
                    'currency' => $sourceVariant->currency,
                    'stock_quantity' => $sourceVariant->stock_quantity,
                    'is_active' => $sourceVariant->is_active,
                    'attributes' => $sourceVariant->attributes,
                ]);
                $variant->optionValues()->sync(
                    $sourceVariant->optionValues()->pluck('product_option_values.id')
                        ->map(static function ($id) use ($valueMap): ?int {
                            return isset($valueMap[(int) $id]) ? (int) $valueMap[(int) $id] : null;
                        })
                        ->filter(static fn ($id): bool => $id !== null)
                        ->values()
                        ->all(),
                );
            }

            $this->audit('product_duplicated', $clone, ['source_id' => $source->id], ['name' => $clone->name]);

            return $clone;
        });

        return redirect()->route('admin.products.edit', $copy)->with('success', 'Product duplicated as draft.');
    }

    public function quickUpdate(QuickUpdateProductRequest $request, mixed $product): RedirectResponse|JsonResponse
    {
        /** @var Product $product */
        $product = $this->resolve(Product::class, $product);
        $this->authorize('update', $product);

        $data = $request->validated();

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

    public function bulk(BulkProductRequest $request): RedirectResponse|StreamedResponse
    {
        $this->authorize('viewAny', Product::class);

        $data = $request->validated();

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

    public function importCsv(ImportProductCsvRequest $request): RedirectResponse
    {
        $this->authorize('create', Product::class);

        $request->validated();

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

    public function uploadImage(UploadProductImageRequest $request, Product $product, SecureUploadService $uploads): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $product);

        $request->validated();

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

        /** @var ProductImage $image */
        $image = $product->images()->create([
            'url' => $stored['url'],
            'alt_text' => trim((string) $request->input('alt_text', $product->name)) ?: $product->name,
            'product_variant_id' => $request->filled('product_variant_id') ? (int) $request->input('product_variant_id') : null,
            'colour_option_value_id' => $request->filled('colour_option_value_id') ? (int) $request->input('colour_option_value_id') : null,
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

    public function updateImage(UpdateProductImageRequest $request, Product $product, ProductImage $image, SecureUploadService $uploads): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $product);
        abort_if((int) $image->product_id !== (int) $product->id, 404);

        $data = $request->validated();

        if ($request->hasFile('image') || $request->filled('image_url')) {
            try {
                $stored = $request->hasFile('image')
                    ? $uploads->storeImage($request->file('image'))
                    : $uploads->storeImageFromUrl((string) $request->input('image_url'));
            } catch (InvalidUploadException $exception) {
                return $request->expectsJson()
                    ? response()->json(['message' => $exception->getMessage()], 422)
                    : back()->withErrors(['image' => $exception->getMessage()]);
            }

            $oldUrl = (string) $image->url;
            $image->url = $stored['url'];
            if (str_starts_with($oldUrl, '/storage/uploads/')) {
                Storage::disk('public')->delete(substr($oldUrl, strlen('/storage/')));
            }
        }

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
        if (array_key_exists('product_variant_id', $data)) {
            $image->product_variant_id = $data['product_variant_id'] ? (int) $data['product_variant_id'] : null;
        }
        if (array_key_exists('colour_option_value_id', $data)) {
            $image->colour_option_value_id = $data['colour_option_value_id'] ? (int) $data['colour_option_value_id'] : null;
        }
        $image->save();

        $this->refreshPrimaryImage($product);
        $this->audit('product_image_updated', $product, null, ['image_id' => $image->id, 'is_primary' => $image->is_primary]);

        if ($request->expectsJson()) {
            return response()->json(['image' => $image]);
        }

        return back()->with('success', 'Image updated.');
    }

    public function reorderImages(ReorderProductImagesRequest $request, Product $product): JsonResponse
    {
        $this->authorize('update', $product);

        $data = $request->validated();

        foreach (array_values($data['order']) as $index => $imageId) {
            ProductImage::query()
                ->where('product_id', $product->id)
                ->where('id', (int) $imageId)
                ->update(['sort_order' => $index]);
        }

        $this->audit('product_images_reordered', $product, null, ['order' => array_values($data['order'])]);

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
        $rawMeta = $existing?->getAttribute('meta');
        /** @var array<string, mixed> $existingMeta */
        $existingMeta = is_array($rawMeta) ? $rawMeta : (is_string($rawMeta) ? (json_decode($rawMeta, true) ?: []) : []);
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

    private function syncOptions(Product $product, array $rows): void
    {
        $keptOptionIds = [];

        foreach (array_values($rows) as $optionIndex => $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $slug = Str::slug($name) ?: 'option-'.$optionIndex;
            $option = $product->options()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'type' => ($row['type'] ?? 'text') === 'colour' ? 'colour' : 'text',
                    'sort_order' => $optionIndex,
                ],
            );
            $keptOptionIds[] = $option->id;
            $keptValueIds = [];

            foreach (array_values((array) ($row['values'] ?? [])) as $valueIndex => $valueRow) {
                $value = trim((string) ($valueRow['value'] ?? ''));
                if ($value === '') {
                    continue;
                }

                $valueSlug = Str::slug($value) ?: 'value-'.$valueIndex;
                $optionValue = $option->values()->updateOrCreate(
                    ['slug' => $valueSlug],
                    [
                        'value' => $value,
                        'hex' => ($option->type === 'colour' && ! empty($valueRow['hex']))
                            ? strtoupper((string) $valueRow['hex'])
                            : null,
                        'sort_order' => $valueIndex,
                    ],
                );
                $keptValueIds[] = $optionValue->id;
            }

            $option->values()->whereNotIn('id', $keptValueIds)->delete();
        }

        $product->options()->whereNotIn('id', $keptOptionIds)->get()->each->delete();
    }

    private function syncVariantOptionValues(Product $product, ProductVariant $variant, array $attributes): void
    {
        $valueIds = [];

        foreach ($product->options()->with('values')->get() as $option) {
            $selected = trim((string) ($attributes[$option->name] ?? ''));
            if ($selected === '') {
                continue;
            }

            $value = $option->values->first(
                static fn (ProductOptionValue $candidate): bool => strcasecmp($candidate->value, $selected) === 0,
            );
            if ($value) {
                $valueIds[] = $value->id;
            }
        }

        $variant->optionValues()->sync($valueIds);
    }

    private function syncVariants(Product $product, array $rows): void
    {
        $keptIds = [];
        $seenCombinations = [];
        $seenSkus = [];

        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $variantId = isset($row['id']) && is_numeric($row['id']) ? (int) $row['id'] : null;
            $attributes = isset($row['attributes']) && is_array($row['attributes'])
                ? array_filter(array_map(static fn ($value): string => trim((string) $value), $row['attributes']), static fn ($value): bool => $value !== '')
                : [];
            $sku = ! empty($row['sku']) ? trim((string) $row['sku']) : null;
            $combination = $attributes === []
                ? $name
                : implode('|', collect($attributes)->sortKeys()->map(static fn ($value, $key): string => $key.':'.$value)->values()->all());

            if (isset($seenCombinations[$combination])) {
                throw ValidationException::withMessages(['variants' => 'Variant option combinations must be unique.']);
            }
            $seenCombinations[$combination] = true;

            if ($sku !== null) {
                if (isset($seenSkus[$sku])) {
                    throw ValidationException::withMessages(['variants.*.sku' => 'Variant SKUs must be unique.']);
                }
                $seenSkus[$sku] = true;
                if (ProductVariant::query()->where('sku', $sku)->where('product_id', '!=', $product->id)->exists()) {
                    throw ValidationException::withMessages(['variants.*.sku' => 'Variant SKU has already been taken.']);
                }
            }

            $payload = [
                'name' => $name,
                'sku' => $sku,
                'price' => round((float) ($row['price'] ?? $product->price), 2),
                'compare_at_price' => isset($row['compare_at_price']) && $row['compare_at_price'] !== ''
                    ? round((float) $row['compare_at_price'], 2)
                    : null,
                'currency' => $product->currency ?: 'ETB',
                'stock_quantity' => max(0, (int) ($row['stock_quantity'] ?? 0)),
                'is_active' => array_key_exists('is_active', $row) ? (bool) $row['is_active'] : true,
                'attributes' => $attributes + (! empty($row['barcode']) ? ['barcode' => trim((string) $row['barcode'])] : []),
            ];

            if ($variantId) {
                $variant = ProductVariant::query()->where('product_id', $product->id)->where('id', $variantId)->first();
                if ($variant) {
                    $variant->update($payload);
                    $keptIds[] = $variant->id;
                    $this->syncVariantOptionValues($product, $variant, $attributes);
                    $this->syncVariantInventory($product, $variant);

                    continue;
                }
            }

            /** @var ProductVariant $created */
            $created = $product->variants()->create($payload);
            $keptIds[] = $created->id;
            $this->syncVariantOptionValues($product, $created, $attributes);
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
        /** @var ProductImage|null $primary */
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
            fputcsv($out, CsvSanitizer::row(['ID', 'Name', 'SKU', 'Category', 'Price', 'Stock', 'Active', 'Featured']));
            foreach ($products as $p) {
                fputcsv($out, CsvSanitizer::row([
                    $p->id,
                    $p->name,
                    $p->sku,
                    $p->category?->name,
                    $p->price,
                    $p->stock_quantity,
                    $p->is_active ? 'yes' : 'no',
                    $p->is_featured ? 'yes' : 'no',
                ]));
            }
            fclose($out);
        }, 'products-'.date('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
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
