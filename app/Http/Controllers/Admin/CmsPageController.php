<?php

namespace App\Http\Controllers\Admin;

use App\Models\CmsPage;
use App\Support\HtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CmsPageController extends AdminController
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', CmsPage::class);

        $pages = CmsPage::query()
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = '%'.$request->string('q')->toString().'%';
                $q->where(fn ($inner) => $inner->where('title', 'like', $term)->orWhere('slug', 'like', $term));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->string('status')->toString() === 'active'));

        match ($request->string('sort')->toString()) {
            'newest' => $pages->latest(),
            'oldest' => $pages->oldest(),
            default => $pages->orderBy('title'),
        };

        $pages = $pages->paginate(20)->withQueryString();

        return view('admin.pages.index', compact('pages'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', CmsPage::class);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:cms_pages,slug'],
            'body' => ['nullable', 'string', 'max:100000'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $page = CmsPage::query()->create([
            'title' => trim($data['title']),
            'slug' => ! empty($data['slug']) ? Str::slug($data['slug']) : Str::slug($data['title']),
            'body' => HtmlSanitizer::cleanRich($data['body'] ?? ''),
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->audit('cms_page_created', $page, null, ['slug' => $page->slug]);

        return back()->with('success', 'Page created.');
    }

    public function update(Request $request, CmsPage $page): RedirectResponse
    {
        $this->authorize('update', $page);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('cms_pages', 'slug')->ignore($page->id)],
            'body' => ['nullable', 'string', 'max:100000'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $page->update([
            'title' => trim($data['title']),
            'slug' => Str::slug($data['slug']),
            'body' => HtmlSanitizer::cleanRich($data['body'] ?? ''),
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->audit('cms_page_updated', $page, null, ['slug' => $page->slug]);

        return back()->with('success', 'Page saved.');
    }

    public function destroy(CmsPage $page): RedirectResponse
    {
        $this->authorize('delete', $page);
        $this->audit('cms_page_deleted', $page, ['slug' => $page->slug], null);
        $page->delete();

        return back()->with('success', 'Page deleted.');
    }
}
