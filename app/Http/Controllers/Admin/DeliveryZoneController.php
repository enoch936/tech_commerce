<?php

namespace App\Http\Controllers\Admin;

use App\Models\DeliveryZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DeliveryZoneController extends AdminController
{
    public function index()
    {
        $this->authorize('viewAny', DeliveryZone::class);
        $zones = DeliveryZone::query()->orderBy('sort_order')->orderBy('city')->get();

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
