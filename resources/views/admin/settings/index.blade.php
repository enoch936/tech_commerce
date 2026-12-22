@extends('layouts.admin')

@section('title', 'Store settings')
@section('heading', 'Store settings')

@section('page-actions')
    <x-button type="submit" form="store-settings-form">Save settings</x-button>
@endsection

@section('content')
    @php
        $profileKeys = ['store.name', 'store.email', 'store.phone', 'store.address', 'store.currency'];

        $getValue = function (string $key) use ($settings): string {
            $row = $settings->firstWhere('key', $key);

            return (string) ($row ? data_get($row, 'value', '') : '');
        };
    @endphp

    <form id="store-settings-form" method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6">
        @csrf
        @method('PATCH')

        <x-card title="Store profile" description="Changes require a recent password confirmation.">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-input name="settings[store.name]" label="Store name" :value="$getValue('store.name')" />
                <x-input name="settings[store.email]" label="Store email" type="email" :value="$getValue('store.email')" />
                <x-input name="settings[store.phone]" label="Phone number" :value="$getValue('store.phone')" />
                <x-input name="settings[store.currency]" label="Currency code" :value="$getValue('store.currency') ?: 'ETB'" help="Display currency (e.g. ETB)" />
                <div class="sm:col-span-2">
                    <x-input name="settings[store.address]" label="Store address" :value="$getValue('store.address')" />
                </div>
            </div>
        </x-card>

        @if ($settings->contains(fn ($setting) => ! in_array(data_get($setting, 'key'), $profileKeys, true)))
            <x-card title="Additional settings">
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    @foreach ($settings as $setting)
                        @php $key = (string) data_get($setting, 'key'); @endphp
                        @if (! in_array($key, $profileKeys, true))
                            <x-input name="settings[{{ $key }}]" label="{{ ucfirst(str_replace(['store.', '.', '_'], ['', ' ', ' '], $key)) }}" :value="data_get($setting, 'value')" />
                        @endif
                    @endforeach
                </div>
            </x-card>
        @endif

        @if (isset($gatewayStatuses) && is_array($gatewayStatuses) && count($gatewayStatuses) > 0)
            <x-card title="Payment gateways" description="Configured server-side via environment variables. Secrets are never exposed here.">
                <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach ($gatewayStatuses as $gateway)
                        <div class="flex items-center justify-between gap-4 py-3">
                            <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ data_get($gateway, 'label', data_get($gateway, 'key')) }}</span>
                            <x-badge :type="data_get($gateway, 'configured') ? 'success' : 'neutral'">{{ data_get($gateway, 'configured') ? 'Configured' : 'Not configured' }}</x-badge>
                        </div>
                    @endforeach
                </div>
            </x-card>
        @endif

        <div class="flex items-center gap-3">
            <x-button type="submit">Save settings</x-button>
            <a href="{{ route('admin.dashboard') }}" class="text-sm font-medium text-zinc-500 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-zinc-50">Cancel</a>
        </div>
    </form>
@endsection
