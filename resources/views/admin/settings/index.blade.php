@extends('layouts.admin')

@section('title', 'Store settings')
@section('heading', 'Store settings')

@section('content')
    @php
        $profileKeys = ['store_name', 'store_email', 'phone', 'address', 'currency'];

        $getValue = function (string $key) use ($settings) {
            $row = $settings->firstWhere('key', $key);

            if ($row) {
                return data_get($row, 'value');
            }

            return data_get($settings->first(), $key);
        };
    @endphp

    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6">
        @csrf
        @method('PATCH')

        <x-card title="Store profile">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="store_name" label="Store name" :value="$getValue('store_name')" />
                <x-input name="store_email" label="Store email" type="email" :value="$getValue('store_email')" />
                <x-input name="phone" label="Phone number" :value="$getValue('phone')" />
                <x-input name="currency" label="Currency code" :value="$getValue('currency')" help="For example ETB or USD" />
                <div class="sm:col-span-2">
                    <x-input name="address" label="Store address" :value="$getValue('address')" />
                </div>
            </div>
        </x-card>

        @if ($settings->contains(fn ($setting) => ! in_array(data_get($setting, 'key'), $profileKeys, true)))
            <x-card title="Additional settings">
                <div class="grid gap-5 sm:grid-cols-2">
                    @foreach ($settings as $setting)
                        @if (! in_array(data_get($setting, 'key'), $profileKeys, true))
                            <x-input name="settings[{{ data_get($setting, 'key') }}]" label="{{ ucfirst(str_replace('_', ' ', data_get($setting, 'key', 'Setting'))) }}" :value="data_get($setting, 'value')" />
                        @endif
                    @endforeach
                </div>
            </x-card>
        @endif

        <div class="flex items-center gap-3">
            <x-button type="submit">Save settings</x-button>
            <a href="{{ route('admin.dashboard') }}" class="text-[13px] font-medium text-zinc-500 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-zinc-50">Cancel</a>
        </div>
    </form>
@endsection
