<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ProductController extends AdminController
{
    private const FIELDS = [
        'name', 'slug', 'sku', 'category_id', 'brand_id', 'description',
        'price', 'compare_at_price', 'stock', 'status', 'image',
    ];

    private const BOOLEANS = ['is_featured', 'is_active'];

    public function index(Request $request)
    {
        $this->authorize('viewAny', Product::class);

        $query = Product::query();

        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->toString().'%';

            $query->where(function ($query) use ($term) {
                if ($this->hasColumn('products', 'name')) {
                    $query->orWhere('name', 'like', $term);
                }

                if ($this->hasColumn('products', 'sku')) {
                    $query->orWhere('sku', 'like', $term);
                }
            });
        }

        if ($request->filled('category_id') && $this->hasColumn('products', 'category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        $products = $query
            ->when($this->hasColumn('products', 'created_at'), fn ($query) => $query->latest())
            ->paginate(15)
            ->withQueryString();
        $categories = Schema::hasTable('categories') ? Category::orderBy('name')->get(['id', 'name']) : collect();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create()
    {
        $this->authorize('create', Product::class);

        return view('admin.products.create', $this->formData(new Product()));
    }

    public function store(StoreProductRequest $request)
    {
        $this->authorize('create', Product::class);

        $product = Product::create($this->attributes($request, 'products', self::FIELDS, self::BOOLEANS));

        return redirect()->route('admin.products.index')->with('success', 'Product created successfully.');
    }

    public function edit(mixed $product)
    {
        $product = $this->resolve(Product::class, $product);
        $this->authorize('update', $product);

        return view('admin.products.edit', $this->formData($product));
    }

    public function update(UpdateProductRequest $request, mixed $product)
    {
        $product = $this->resolve(Product::class, $product);
        $this->authorize('update', $product);

        $product->update($this->attributes($request, 'products', self::FIELDS, self::BOOLEANS));

        return redirect()->route('admin.products.index')->with('success', 'Product updated successfully.');
    }

    public function destroy(mixed $product)
    {
        $product = $this->resolve(Product::class, $product);
        $this->authorize('delete', $product);

        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product deleted successfully.');
    }

    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'categories' => Schema::hasTable('categories') ? Category::orderBy('name')->get(['id', 'name']) : collect(),
            'brands' => Schema::hasTable('brands') ? Brand::orderBy('name')->get(['id', 'name']) : collect(),
        ];
    }
}
