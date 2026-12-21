<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\StoreBannerRequest;
use App\Http\Requests\Admin\UpdateBannerRequest;
use App\Models\Banner;
use Illuminate\Http\Request;

class BannerController extends AdminController
{
    private const FIELDS = ['title', 'subtitle', 'image', 'link', 'sort_order'];
    private const BOOLEANS = ['is_active'];

    public function index(Request $request)
    {
        $this->authorize('viewAny', Banner::class);

        $query = Banner::query();

        if ($request->filled('q')) {
            $query->where('title', 'like', '%'.$request->string('q')->toString().'%');
        }

        $banners = $query
            ->when($this->hasColumn('banners', 'sort_order'), fn ($query) => $query->orderBy('sort_order'))
            ->paginate(15)
            ->withQueryString();

        return view('admin.banners.index', compact('banners'));
    }

    public function create()
    {
        $this->authorize('create', Banner::class);

        return view('admin.banners.create', ['banner' => new Banner()]);
    }

    public function store(StoreBannerRequest $request)
    {
        $this->authorize('create', Banner::class);

        Banner::create($this->attributes($request, 'banners', self::FIELDS, self::BOOLEANS));

        return redirect()->route('admin.banners.index')->with('success', 'Banner created successfully.');
    }

    public function edit(mixed $banner)
    {
        $banner = $this->resolve(Banner::class, $banner);
        $this->authorize('update', $banner);

        return view('admin.banners.edit', compact('banner'));
    }

    public function update(UpdateBannerRequest $request, mixed $banner)
    {
        $banner = $this->resolve(Banner::class, $banner);
        $this->authorize('update', $banner);

        $banner->update($this->attributes($request, 'banners', self::FIELDS, self::BOOLEANS));

        return redirect()->route('admin.banners.index')->with('success', 'Banner updated successfully.');
    }

    public function destroy(mixed $banner)
    {
        $banner = $this->resolve(Banner::class, $banner);
        $this->authorize('delete', $banner);

        $banner->delete();

        return redirect()->route('admin.banners.index')->with('success', 'Banner deleted successfully.');
    }
}
