@props(['name', 'label' => null, 'options' => [], 'value' => null, 'placeholder' => null])

@php
    $items = [];
    foreach ($options as $key => $option) {
        if (is_object($option)) {
            $items[] = ['value' => data_get($option, 'id', $key), 'label' => data_get($option, 'name') ?? data_get($option, 'title') ?? (string) $key];
        } elseif (is_array($option)) {
            $items[] = ['value' => $option['value'] ?? $key, 'label' => $option['label'] ?? (string) $key];
        } else {
            $items[] = ['value' => $key, 'label' => (string) $option];
        }
    }
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $name }}" class="block text-[13px] font-medium text-zinc-700 dark:text-zinc-300">{{ $label }}</label>
    @endif

    <select id="{{ $name }}" name="{{ $name }}" @class([
        'flex h-9 w-full rounded-md border bg-transparent px-3 py-1 text-[13px] text-zinc-950 shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-zinc-950 dark:text-zinc-50 dark:focus-visible:ring-zinc-300',
        'border-red-500 focus-visible:ring-red-500' => $errors->has($name),
        'border-zinc-200 dark:border-zinc-800' => ! $errors->has($name),
    ]) @if ($errors->has($name)) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif {{ $attributes->except(['class']) }}>
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($items as $item)
            <option value="{{ $item['value'] }}" @selected((string) old($name, $value) === (string) $item['value'])>{{ $item['label'] }}</option>
        @endforeach
    </select>

    @error($name)
        <p id="{{ $name }}-error" class="text-[12px] text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</div>