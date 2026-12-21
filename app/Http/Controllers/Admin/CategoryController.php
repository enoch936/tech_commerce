<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class CategoryController extends AdminController
{
    private const FIELDS = ['name', 'slug', 'description', 'parent_id'];
    private const BOOLEANS = ['is_active'];

    public function index(Request $request)
    {
        $this->authorize('viewAny', Product::class);

        $query = Category::query();

        if ($request->filled('q')) {
            $query->where('name', 'like', '%'.$request->string('q')->toString().'%');
        }

        $categories = $query
            ->when($this->hasColumn('categories', 'created_at'), fn ($query) => $query->latest())
            ->paginate(15)
            ->withQueryString();

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        $this->authorize('create', Product::class);

        return view('admin.categories.create', [
            'category' => new Category(),
            'parents' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreCategoryRequest $request)
    {
        $this->authorize('create', Product::class);

        Category::create($this->attributes($request, 'categories', self::FIELDS, self::BOOLEANS));

        return redirect()->route('admin.categories.index')->with('success', 'Category created successfully.');
    }

    public function edit(mixed $category)
    {
        $category = $this->resolve(Category::class, $category);
        $this->authorize('update', new Product());

        return view('admin.categories.edit', [
            'category' => $category,
            'parents' => Category::orderBy('name')->whereKeyNot($category->getKey())->get(['id', 'name']),
        ]);
    }

    public function update(UpdateCategoryRequest $request, mixed $category)
    {
        $category = $this->resolve(Category::class, $category);
        $this->authorize('update', new Product());

        $category->update($this->attributes($request, 'categories', self::FIELDS, self::BOOLEANS));

        return redirect()->route('admin.categories.index')->with('success', 'Category updated successfully.');
    }

    public function destroy(mixed $category)
    {
        $category = $this->resolve(Category::class, $category);
        $this->authorize('delete', new Product());

        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Category deleted successfully.');
    }
}
