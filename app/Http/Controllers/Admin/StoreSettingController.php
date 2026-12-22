<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\UpdateStoreSettingRequest;
use App\Models\StoreSetting;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Http\RedirectResponse;

class StoreSettingController extends AdminController
{
    public function index(PaymentGatewayManager $gateways)
    {
        $this->authorize('viewAny', StoreSetting::class);

        $settings = StoreSetting::query()->orderBy('group')->orderBy('key')->get();
        $gatewayStatuses = $gateways->statuses();

        return view('admin.settings.index', compact('settings', 'gatewayStatuses'));
    }

    public function update(UpdateStoreSettingRequest $request): RedirectResponse
    {
        $this->authorize('update', new StoreSetting);

        $changed = [];
        foreach ((array) $request->input('settings', []) as $key => $value) {
            $cleanKey = trim((string) $key);
            if ($cleanKey === '' || strlen($cleanKey) > 100 || ! preg_match('/^[a-z0-9._-]+$/i', $cleanKey)) {
                continue;
            }
            $isStorePublicPrefix = str_starts_with($cleanKey, 'store.');
            $isPublic = $isStorePublicPrefix && (bool) data_get($request->input('is_public', []), $cleanKey, true);
            StoreSetting::query()->updateOrCreate(
                ['key' => $cleanKey],
                [
                    'group' => explode('.', $cleanKey)[0] ?: 'general',
                    'value' => is_string($value) ? trim($value) : '',
                    'type' => 'string',
                    'is_public' => $isPublic,
                ],
            );
            $changed[] = $cleanKey;
        }

        $this->audit('store_settings_updated', null, null, ['keys' => $changed]);

        return redirect()->route('admin.settings.index')->with('success', 'Store settings saved.');
    }
}
