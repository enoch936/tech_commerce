<?php

namespace App\Http\Controllers\Admin;

use App\Models\DeliveryZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DeliveryZoneController extends AdminController
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', DeliveryZone::class);

        $zones = DeliveryZone::query()
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = '%'.$request->string('q')->toString().'%';
                $q->where(fn ($inner) => $inner->where('name', 'like', $term)->orWhere('city', 'like', $term));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->string('status')->toString() === 'active'));

        match ($request->string('sort')->toString()) {
            'city' => $zones->orderBy('city')->orderBy('name'),
            'fee' => $zones->orderBy('fee')->orderBy('city'),
            'fee_desc' => $zones->orderByDesc('fee')->orderBy('city'),
            default => $zones->orderBy('sort_order')->orderBy('city'),
        };

        $zones = $zones->paginate(20)->withQueryString();

        return view('admin.delivery-zones.index', compact('zones'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', DeliveryZone::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'fee' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'free_shipping_threshold' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'estimated_days' => ['nullable', 'string', 'max:50'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $zone = DeliveryZone::query()->create(array_merge($data, [
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]));
        $this->audit('delivery_zone_created', $zone, null, ['city' => $zone->city, 'fee' => $zone->fee]);

        return back()->with('success', 'Delivery zone added.');
    }

    public function update(Request $request, DeliveryZone $deliveryZone): RedirectResponse
    {
        $this->authorize('update', $deliveryZone);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'fee' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'free_shipping_threshold' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'estimated_days' => ['nullable', 'string', 'max:50'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $deliveryZone->update(array_merge($data, [
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]));
        $this->audit('delivery_zone_updated', $deliveryZone, null, ['city' => $deliveryZone->city, 'fee' => $deliveryZone->fee]);

        return back()->with('success', 'Delivery zone updated.');
    }

    public function destroy(DeliveryZone $deliveryZone): RedirectResponse
    {
        $this->authorize('delete', $deliveryZone);
        $deliveryZone->delete();

        return back()->with('success', 'Delivery zone deleted.');
    }
}
