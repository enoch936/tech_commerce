<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\SaveDeliveryZoneRequest;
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

    public function store(SaveDeliveryZoneRequest $request): RedirectResponse
    {
        $this->authorize('create', DeliveryZone::class);

        $data = $request->validated();

        $zone = DeliveryZone::query()->create(array_merge($data, [
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]));
        $this->audit('delivery_zone_created', $zone, null, ['city' => $zone->city, 'fee' => $zone->fee]);

        return back()->with('success', 'Delivery zone added.');
    }

    public function update(SaveDeliveryZoneRequest $request, DeliveryZone $deliveryZone): RedirectResponse
    {
        $this->authorize('update', $deliveryZone);

        $data = $request->validated();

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
        $this->audit('delivery_zone_deleted', $deliveryZone, ['name' => $deliveryZone->name, 'city' => $deliveryZone->city], null);
        $deliveryZone->delete();

        return back()->with('success', 'Delivery zone deleted.');
    }
}
