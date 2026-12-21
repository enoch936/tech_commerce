<?php

namespace App\Http\Controllers\Admin;

use App\Models\Promotion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PromotionController extends AdminController
{
    public function index()
    {
        $this->authorize('viewAny', Promotion::class);
        $promotions = Promotion::query()->latest()->paginate(20);

        return view('admin.promotions.index', compact('promotions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Promotion::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'in:percent,fixed,bundle'],
            'description' => ['nullable', 'string', 'max:1000'],
            'discount_value' => ['required', 'numeric', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $promotion = Promotion::query()->create(array_merge($data, [
            'slug' => Str::slug($data['name']).'-'.strtolower(Str::random(4)),
            'currency' => 'ETB',
            'is_active' => $request->boolean('is_active', true),
        ]));

        $this->audit('promotion_created', $promotion, null, ['name' => $promotion->name]);

        return back()->with('success', 'Promotion created.');
    }

    public function update(Request $request, Promotion $promotion): RedirectResponse
    {
        $this->authorize('update', $promotion);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'in:percent,fixed,bundle'],
            'description' => ['nullable', 'string', 'max:1000'],
            'discount_value' => ['required', 'numeric', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $promotion->update(array_merge($data, [
            'is_active' => $request->boolean('is_active'),
        ]));

        $this->audit('promotion_updated', $promotion, null, ['name' => $promotion->name]);

        return back()->with('success', 'Promotion updated.');
    }

    public function destroy(Promotion $promotion): RedirectResponse
    {
        $this->authorize('delete', $promotion);
        $this->audit('promotion_deleted', $promotion, ['name' => $promotion->name], null);
        $promotion->delete();

        return back()->with('success', 'Promotion deleted.');
    }
}
