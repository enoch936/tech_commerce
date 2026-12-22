<?php

namespace App\Http\Controllers\Admin;

use App\Models\Brand;
use App\Services\SecureUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BrandController extends AdminController
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Brand::class);

        $brands = Brand::query()
            ->withCount('products')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->string('q')->toString().'%'))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->string('status')->toString() === 'active'));

        match ($request->string('sort')->toString()) {
            'products' => $brands->orderByDesc('products_count')->orderBy('name'),
            'newest' => $brands->latest(),
            default => $brands->orderBy('name'),
        };

        $brands = $brands->paginate(20)
            ->withQueryString();

        return view('admin.brands.index', compact('brands'));
    }

    public function store(Request $request, SecureUploadService $uploads): RedirectResponse
    {
        $this->authorize('create', Brand::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:brands,slug'],
            'website_url' => ['nullable', 'url', 'max:500'],
            'logo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $logoPath = $request->hasFile('logo')
            ? $uploads->storeImage($request->file('logo'), 'uploads/brands')['url']
            : null;

        $brand = Brand::query()->create([
            'name' => trim($data['name']),
            'slug' => ! empty($data['slug']) ? Str::slug($data['slug']) : Str::slug($data['name']),
            'website_url' => $data['website_url'] ?? null,
            'logo_path' => $logoPath,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->audit('brand_created', $brand, null, ['name' => $brand->name]);

        return back()->with('success', 'Brand created.');
    }

    public function update(Request $request, Brand $brand, SecureUploadService $uploads): RedirectResponse
    {
        $this->authorize('update', $brand);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('brands', 'slug')->ignore($brand->id)],
            'website_url' => ['nullable', 'url', 'max:500'],
            'logo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $logoPath = $request->hasFile('logo')
            ? $uploads->storeImage($request->file('logo'), 'uploads/brands')['url']
            : $brand->logo_path;

        $brand->update([
            'name' => trim($data['name']),
            'slug' => ! empty($data['slug']) ? Str::slug($data['slug']) : $brand->slug,
            'website_url' => $data['website_url'] ?? null,
            'logo_path' => $logoPath,
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->audit('brand_updated', $brand, null, ['name' => $brand->name]);

        return back()->with('success', 'Brand updated.');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        $this->authorize('delete', $brand);

        if ($brand->products()->exists()) {
            return back()->with('error', 'Cannot delete a brand that is still attached to products.');
        }

        $this->audit('brand_deleted', $brand, ['name' => $brand->name], null);
        $brand->delete();

        return back()->with('success', 'Brand deleted.');
    }
}
