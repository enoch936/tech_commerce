<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\SaveCouponRequest;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CouponController extends AdminController
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Coupon::class);

        $coupons = Coupon::query()
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = '%'.$request->string('q')->toString().'%';
                $q->where(fn ($inner) => $inner->where('code', 'like', $term)->orWhere('name', 'like', $term));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->string('status')->toString() === 'active'));

        match ($request->string('sort')->toString()) {
            'code' => $coupons->orderBy('code'),
            'usage' => $coupons->orderByDesc('used_count')->orderByDesc('id'),
            default => $coupons->latest(),
        };

        $coupons = $coupons->paginate(20)
            ->withQueryString();

        return view('admin.coupons.index', compact('coupons'));
    }

    public function store(SaveCouponRequest $request): RedirectResponse
    {
        $this->authorize('create', Coupon::class);

        $data = $request->validated();

        $coupon = Coupon::query()->create(array_merge($data, [
            'code' => strtoupper(trim($data['code'])),
            'currency' => 'ETB',
            'is_active' => $request->boolean('is_active', true),
        ]));

        $this->audit('coupon_created', $coupon, null, ['code' => $coupon->code, 'value' => $coupon->value]);

        return back()->with('success', 'Coupon created.');
    }

    public function update(SaveCouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $this->authorize('update', $coupon);

        $data = $request->validated();

        $coupon->update(array_merge($data, [
            'code' => strtoupper(trim($data['code'])),
            'is_active' => $request->boolean('is_active'),
        ]));

        $this->audit('coupon_updated', $coupon, null, ['code' => $coupon->code, 'is_active' => $coupon->is_active]);

        return back()->with('success', 'Coupon updated.');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $this->authorize('delete', $coupon);
        $this->audit('coupon_deleted', $coupon, ['code' => $coupon->code], null);
        $coupon->delete();

        return back()->with('success', 'Coupon deleted.');
    }
}
