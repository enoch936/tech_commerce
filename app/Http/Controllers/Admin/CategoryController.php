<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\ReorderCategoryRequest;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\SecureUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends AdminController
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Category::class);

        $categories = Category::query()
            ->with(['parent'])
            ->withCount(['products', 'children'])
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = '%'.$request->string('q')->toString().'%';
                $q->where(fn ($inner) => $inner->where('name', 'like', $term)->orWhere('slug', 'like', $term));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->string('status')->toString() === 'active'));

        match ($request->string('sort')->toString()) {
            'name' => $categories->orderBy('name'),
            'products' => $categories->orderByDesc('products_count')->orderBy('name'),
            'newest' => $categories->latest(),
            default => $categories->orderBy('sort_order')->orderBy('name'),
        };

        $categories = $categories->paginate(25)
            ->withQueryString();

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        $this->authorize('create', Category::class);

        return view('admin.categories.create', [
            'category' => new Category(['is_active' => true, 'sort_order' => 0]),
            'parents' => Category::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreCategoryRequest $request, SecureUploadService $uploads): RedirectResponse
    {
        $this->authorize('create', Category::class);
        $data = $request->validated();

        $imagePath = $data['image_path'] ?? null;
        if ($request->hasFile('image')) {
            $imagePath = $uploads->storeImage($request->file('image'), 'uploads/categories')['url'];
        }

        $category = Category::query()->create([
            'parent_id' => ! empty($data['parent_id']) ? (int) $data['parent_id'] : null,
            'name' => trim($data['name']),
            'slug' => Str::slug($data['slug']),
            'description' => $data['description'] ?? null,
            'image_path' => $imagePath,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->audit('category_created', $category, null, ['name' => $category->name]);

        return redirect()->route('admin.categories.index')->with('success', 'Category created successfully.');
    }

    public function edit(mixed $category)
    {
        /** @var Category $category */
        $category = $this->resolve(Category::class, $category);
        $this->authorize('update', $category);

        return view('admin.categories.edit', [
            'category' => $category,
            'parents' => Category::query()->orderBy('name')->whereKeyNot($category->getKey())->get(['id', 'name']),
        ]);
    }

    public function update(UpdateCategoryRequest $request, mixed $category, SecureUploadService $uploads): RedirectResponse
    {
        /** @var Category $category */
        $category = $this->resolve(Category::class, $category);
        $this->authorize('update', $category);
        $data = $request->validated();

        $imagePath = $data['image_path'] ?? $category->image_path;
        if ($request->hasFile('image')) {
            $imagePath = $uploads->storeImage($request->file('image'), 'uploads/categories')['url'];
        }

        $category->update([
            'parent_id' => ! empty($data['parent_id']) ? (int) $data['parent_id'] : null,
            'name' => trim($data['name']),
            'slug' => Str::slug($data['slug']),
            'description' => $data['description'] ?? null,
            'image_path' => $imagePath,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->audit('category_updated', $category, null, ['name' => $category->name]);

        return redirect()->route('admin.categories.index')->with('success', 'Category updated successfully.');
    }

    public function reorder(ReorderCategoryRequest $request): RedirectResponse
    {
        $this->authorize('update', new Category);
        foreach (array_values($request->validated()['order']) as $index => $categoryId) {
            Category::query()->whereKey((int) $categoryId)->update(['sort_order' => $index]);
        }
        $this->audit('categories_reordered', null, null, ['order' => array_values($request->validated()['order'])]);

        return back()->with('success', 'Categories reordered.');
    }

    public function destroy(mixed $category): RedirectResponse
    {
        /** @var Category $category */
        $category = $this->resolve(Category::class, $category);
        $this->authorize('delete', $category);

        if ($category->products()->exists() || $category->children()->exists()) {
            return redirect()->route('admin.categories.index')
                ->with('error', 'Cannot delete a category that still has products or child categories.');
        }

        $this->audit('category_deleted', $category, ['name' => $category->name], null);
        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Category deleted successfully.');
    }
}
