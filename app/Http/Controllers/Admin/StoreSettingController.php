<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\UpdateStoreSettingRequest;
use App\Models\StoreSetting;

class StoreSettingController extends AdminController
{
    private const DIRECT_FIELDS = ['store_name', 'store_email', 'phone', 'address', 'currency'];

    public function index()
    {
        $this->authorize('viewAny', StoreSetting::class);

        $settings = StoreSetting::query()
            ->when($this->hasColumn('store_settings', 'key'), fn ($query) => $query->orderBy('key'))
            ->get();

        return view('admin.settings.index', compact('settings'));
    }

    public function update(UpdateStoreSettingRequest $request)
    {
        $this->authorize('update', new StoreSetting());

        if ($this->hasColumn('store_settings', 'key') && $this->hasColumn('store_settings', 'value')) {
            foreach ($request->input('settings', []) as $key => $value) {
                $setting = StoreSetting::where('key', $key)->first();

                if ($setting) {
                    $setting->update(['value' => $value]);
                } else {
                    StoreSetting::create(['key' => $key, 'value' => $value]);
                }
            }

            foreach (self::DIRECT_FIELDS as $field) {
                if (! $request->has($field)) {
                    continue;
                }

                $setting = StoreSetting::where('key', $field)->first();

                if ($setting) {
                    $setting->update(['value' => $request->input($field)]);
                } else {
                    StoreSetting::create(['key' => $field, 'value' => $request->input($field)]);
                }
            }
        }

        $direct = $this->attributes($request, 'store_settings', self::DIRECT_FIELDS);

        if ($direct !== []) {
            $setting = StoreSetting::first();

            if ($setting) {
                $setting->update($direct);
            } else {
                StoreSetting::create($direct);
            }
        }

        return redirect()->route('admin.settings.index')->with('success', 'Settings saved successfully.');
    }
}