@props(['name', 'label' => null, 'options' => [], 'value' => null, 'placeholder' => null, 'required' => false, 'help' => null, 'id' => null])

@php
    $dotName = str_replace(['[', ']'], ['.', ''], rtrim($name, ']'));
    $dotName = preg_replace('/\.+/', '.', trim($dotName, '.')) ?: $name;
    $fieldId = $id ?: preg_replace('/[^a-zA-Z0-9_-]+/', '-', trim($name, '[]'));
    $hasError = $errors->has($name) || $errors->has($dotName);
    $errorKey = $errors->has($name) ? $name : $dotName;
    $selectedValue = (string) old($dotName, $value);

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
        <label for="{{ $fieldId }}" class="block text-sm font-medium text-zinc-700 dark:text-zinc-200">
            {{ $label }}@if ($required)<span class="text-red-500" aria-hidden="true"> *</span>@endif
        </label>
    @endif

    <select id="{{ $fieldId }}" name="{{ $name }}" @required($required) @class([
        'flex h-9 w-full rounded-lg border bg-white px-3 py-1.5 text-sm text-zinc-950 shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-950/20 focus-visible:border-zinc-950 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-zinc-950 dark:text-zinc-50 dark:focus-visible:border-zinc-400 dark:focus-visible:ring-zinc-300/20',
        'border-red-500 focus-visible:border-red-500 focus-visible:ring-red-500/20' => $hasError,
        'border-zinc-200 dark:border-zinc-800' => ! $hasError,
    ]) @if ($hasError) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @endif {{ $attributes->except(['class']) }}>
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($items as $item)
            <option value="{{ $item['value'] }}" @selected($selectedValue === (string) $item['value'])>{{ $item['label'] }}</option>
        @endforeach
    </select>

    @if ($help)
        <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ $help }}</p>
    @endif

    @error($errorKey)
        <p id="{{ $fieldId }}-error" class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</div>
