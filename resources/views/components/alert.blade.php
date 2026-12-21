@props(['type' => 'info', 'message' => null])

@php
    $classes = match ($type) {
        'success' => 'border-emerald-200/80 bg-emerald-50 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300',
        'error' => 'border-red-200/80 bg-red-50 text-red-900 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300',
        'warning' => 'border-amber-200/80 bg-amber-50 text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300',
        default => 'border-zinc-200 bg-zinc-50 text-zinc-900 dark:border-zinc-800 dark:bg-zinc-900/50 dark:text-zinc-300',
    };
@endphp

<div role="alert" {{ $attributes->merge(['class' => 'mb-4 rounded-lg border px-4 py-3 text-[13px] '.$classes]) }}>
    {{ $message ?? $slot }}
</div>