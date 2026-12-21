<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\StoreHomepageSectionRequest;
use App\Http\Requests\Admin\UpdateHomepageSectionRequest;
use App\Models\HomepageSection;
use Illuminate\Http\Request;

class HomepageSectionController extends AdminController
{
    private const FIELDS = ['title', 'type', 'content', 'sort_order'];
    private const BOOLEANS = ['is_active'];

    public function index(Request $request)
    {
        $this->authorize('viewAny', HomepageSection::class);

        $query = HomepageSection::query();

        if ($request->filled('q')) {
            $query->where('title', 'like', '%'.$request->string('q')->toString().'%');
        }

        $sections = $query
            ->when($this->hasColumn('homepage_sections', 'sort_order'), fn ($query) => $query->orderBy('sort_order'))
            ->paginate(15)
            ->withQueryString();

        return view('admin.homepage-sections.index', compact('sections'));
    }

    public function create()
    {
        $this->authorize('create', HomepageSection::class);

        return view('admin.homepage-sections.create', ['section' => new HomepageSection()]);
    }

    public function store(StoreHomepageSectionRequest $request)
    {
        $this->authorize('create', HomepageSection::class);

        HomepageSection::create($this->attributes($request, 'homepage_sections', self::FIELDS, self::BOOLEANS));

        return redirect()->route('admin.homepage-sections.index')->with('success', 'Homepage section created successfully.');
    }

    public function edit(mixed $section)
    {
        $section = $this->resolve(HomepageSection::class, $section);
        $this->authorize('update', $section);

        return view('admin.homepage-sections.edit', compact('section'));
    }

    public function update(UpdateHomepageSectionRequest $request, mixed $section)
    {
        $section = $this->resolve(HomepageSection::class, $section);
        $this->authorize('update', $section);

        $section->update($this->attributes($request, 'homepage_sections', self::FIELDS, self::BOOLEANS));

        return redirect()->route('admin.homepage-sections.index')->with('success', 'Homepage section updated successfully.');
    }

    public function destroy(mixed $section)
    {
        $section = $this->resolve(HomepageSection::class, $section);
        $this->authorize('delete', $section);

        $section->delete();

        return redirect()->route('admin.homepage-sections.index')->with('success', 'Homepage section deleted successfully.');
    }
}
