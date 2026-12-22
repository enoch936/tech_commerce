<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\StoreBannerRequest;
use App\Http\Requests\Admin\UpdateBannerRequest;
use App\Models\Banner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BannerController extends AdminController
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Banner::class);

        $banners = Banner::query()
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = '%'.$request->string('q')->toString().'%';
                $q->where(fn ($inner) => $inner->where('title', 'like', $term)->orWhere('subtitle', 'like', $term));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->string('status')->toString() === 'active'))
            ->when($request->filled('placement'), fn ($q) => $q->where('placement', $request->string('placement')->toString()));

        match ($request->string('sort')->toString()) {
            'title' => $banners->orderBy('title'),
            'newest' => $banners->latest(),
            default => $banners->orderBy('sort_order')->orderBy('id'),
        };

        $banners = $banners->paginate(15)
            ->withQueryString();

        $placements = Banner::query()->select('placement')->distinct()->orderBy('placement')->pluck('placement');

        return view('admin.banners.index', compact('banners', 'placements'));
    }

    public function create()
    {
        $this->authorize('create', Banner::class);

        return view('admin.banners.create', ['banner' => new Banner(['is_active' => true, 'placement' => 'home_hero', 'sort_order' => 0])]);
    }

    public function store(StoreBannerRequest $request): RedirectResponse
    {
        $this->authorize('create', Banner::class);
        $data = $request->validated();

        $banner = Banner::query()->create([
            'title' => trim($data['title']),
            'subtitle' => $data['subtitle'] ?? null,
            'image_url' => $data['image_url'] ?? null,
            'mobile_image_url' => $data['mobile_image_url'] ?? null,
            'link_url' => $data['link_url'] ?? null,
            'button_text' => $data['button_text'] ?? null,
            'placement' => $data['placement'] ?? 'home_hero',
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->audit('banner_created', $banner, null, ['title' => $banner->title]);

        return redirect()->route('admin.banners.index')->with('success', 'Banner created successfully.');
    }

    public function edit(mixed $banner)
    {
        /** @var Banner $banner */
        $banner = $this->resolve(Banner::class, $banner);
        $this->authorize('update', $banner);

        return view('admin.banners.edit', compact('banner'));
    }

    public function update(UpdateBannerRequest $request, mixed $banner): RedirectResponse
    {
        /** @var Banner $banner */
        $banner = $this->resolve(Banner::class, $banner);
        $this->authorize('update', $banner);
        $data = $request->validated();

        $banner->update([
            'title' => trim($data['title']),
            'subtitle' => $data['subtitle'] ?? null,
            'image_url' => $data['image_url'] ?? null,
            'mobile_image_url' => $data['mobile_image_url'] ?? null,
            'link_url' => $data['link_url'] ?? null,
            'button_text' => $data['button_text'] ?? null,
            'placement' => $data['placement'] ?? 'home_hero',
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->audit('banner_updated', $banner, null, ['title' => $banner->title]);

        return redirect()->route('admin.banners.index')->with('success', 'Banner updated successfully.');
    }

    public function destroy(mixed $banner): RedirectResponse
    {
        /** @var Banner $banner */
        $banner = $this->resolve(Banner::class, $banner);
        $this->authorize('delete', $banner);

        $this->audit('banner_deleted', $banner, ['title' => $banner->title], null);
        $banner->delete();

        return redirect()->route('admin.banners.index')->with('success', 'Banner deleted successfully.');
    }
}
