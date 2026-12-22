<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\StoreHomepageSectionRequest;
use App\Http\Requests\Admin\UpdateHomepageSectionRequest;
use App\Models\HomepageSection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomepageSectionController extends AdminController
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', HomepageSection::class);

        $sections = HomepageSection::query()
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = '%'.$request->string('q')->toString().'%';
                $q->where(fn ($inner) => $inner->where('title', 'like', $term)->orWhere('key', 'like', $term));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->string('status')->toString() === 'active'));

        match ($request->string('sort')->toString()) {
            'title' => $sections->orderBy('title'),
            'newest' => $sections->latest(),
            default => $sections->orderBy('sort_order')->orderBy('id'),
        };

        $sections = $sections->paginate(15)
            ->withQueryString();

        return view('admin.homepage-sections.index', compact('sections'));
    }

    public function create()
    {
        $this->authorize('create', HomepageSection::class);

        return view('admin.homepage-sections.create', ['section' => new HomepageSection(['is_active' => true, 'sort_order' => 0])]);
    }

    public function store(StoreHomepageSectionRequest $request): RedirectResponse
    {
        $this->authorize('create', HomepageSection::class);
        $data = $request->validated();

        $decoded = $this->decodeContent($data['content'] ?? null);
        $decoded = $this->mergeWordmark($data, $decoded);
        $section = HomepageSection::query()->create([
            'key' => trim($data['key']),
            'title' => $data['title'] ?? null,
            'subtitle' => $data['subtitle'] ?? null,
            'content' => $decoded,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->audit('homepage_section_created', $section, null, ['key' => $section->key]);

        return redirect()->route('admin.homepage-sections.index')->with('success', 'Homepage section created successfully.');
    }

    public function edit(mixed $section)
    {
        /** @var HomepageSection $section */
        $section = $this->resolve(HomepageSection::class, $section);
        $this->authorize('update', $section);

        return view('admin.homepage-sections.edit', compact('section'));
    }

    public function update(UpdateHomepageSectionRequest $request, mixed $section): RedirectResponse
    {
        /** @var HomepageSection $section */
        $section = $this->resolve(HomepageSection::class, $section);
        $this->authorize('update', $section);
        $data = $request->validated();

        $decoded = $this->decodeContent($data['content'] ?? null);
        $decoded = $this->mergeWordmark($data, $decoded);
        $section->update([
            'key' => trim($data['key']),
            'title' => $data['title'] ?? null,
            'subtitle' => $data['subtitle'] ?? null,
            'content' => $decoded,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->audit('homepage_section_updated', $section, null, ['key' => $section->key]);

        return redirect()->route('admin.homepage-sections.index')->with('success', 'Homepage section updated successfully.');
    }

    public function destroy(mixed $section): RedirectResponse
    {
        /** @var HomepageSection $section */
        $section = $this->resolve(HomepageSection::class, $section);
        $this->authorize('delete', $section);

        $this->audit('homepage_section_deleted', $section, ['key' => $section->key], null);
        $section->delete();

        return redirect()->route('admin.homepage-sections.index')->with('success', 'Homepage section deleted successfully.');
    }

    private function mergeWordmark(array $data, array $content): array
    {
        if (($data['key'] ?? '') !== 'hero') {
            return $content;
        }
        if (isset($data['wordmark_text'])) {
            $content['wordmark_text'] = trim((string) $data['wordmark_text']) ?: 'EASY TECH';
        }
        if (isset($data['wordmark_palette']) && is_array($data['wordmark_palette'])) {
            $content['wordmark_palette'] = array_values($data['wordmark_palette']);
        }

        return $content;
    }

    private function decodeContent(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }
        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }
        $json = json_decode($raw, true);

        return is_array($json) ? $json : ['body' => trim($raw)];
    }
}
