@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'required' => false, 'help' => null, 'id' => null, 'icon' => null])

@php
    $dotName = str_replace(['[', ']'], ['.', ''], rtrim($name, ']'));
    $dotName = preg_replace('/\.+/', '.', trim($dotName, '.')) ?: $name;
    $fieldId = $id ?: preg_replace('/[^a-zA-Z0-9_-]+/', '-', trim($name, '[]'));
    $hasError = $errors->has($name) || $errors->has($dotName);
    $errorKey = $errors->has($name) ? $name : $dotName;
    $resolvedValue = $type === 'password' ? '' : old($dotName, $value);
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $fieldId }}" class="block text-sm font-medium text-zinc-700 dark:text-zinc-200">
            {{ $label }}@if ($required)<span class="text-red-500" aria-hidden="true"> *</span>@endif
        </label>
    @endif

    <div class="relative">
        @if ($icon)
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-zinc-400 dark:text-zinc-500">
                <x-icon :name="$icon" class="h-4 w-4" />
            </span>
        @endif
        <input id="{{ $fieldId }}" name="{{ $name }}" type="{{ $type }}" value="{{ $resolvedValue }}" @required($required) @class([
            'flex h-9 w-full rounded-lg border bg-white py-1.5 pr-3 text-sm text-zinc-950 shadow-sm transition-colors placeholder:text-zinc-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-950/20 focus-visible:border-zinc-950 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-zinc-950 dark:text-zinc-50 dark:placeholder:text-zinc-400 dark:focus-visible:border-zinc-400 dark:focus-visible:ring-zinc-300/20',
            'pl-9' => $icon,
            'pl-3' => ! $icon,
            'border-red-500 focus-visible:border-red-500 focus-visible:ring-red-500/20' => $hasError,
            'border-zinc-200 dark:border-zinc-800' => ! $hasError,
        ]) @if ($hasError) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @endif {{ $attributes->except(['class']) }}>
    </div>

    @if ($help)
        <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ $help }}</p>
    @endif

    @error($errorKey)
        <p id="{{ $fieldId }}-error" class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</div>
