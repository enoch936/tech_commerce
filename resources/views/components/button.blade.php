@props([
    'type' => 'button',
    'href' => null,
    'variant' => 'primary',
    'size' => 'md',
    'icon' => null,
    'iconRight' => null,
    'loading' => false,
    'tooltip' => null,
])

@php
    $sizes = [
        'xs' => 'h-7 px-2 text-xs',
        'sm' => 'h-8 px-2.5 text-[13px]',
        'md' => 'h-9 px-3.5 text-sm',
        'lg' => 'h-10 px-4 text-sm',
    ];
    $variants = [
        'primary' => 'bg-zinc-900 text-zinc-50 shadow-sm hover:bg-zinc-800 dark:bg-zinc-50 dark:text-zinc-950 dark:hover:bg-zinc-200',
        'secondary' => 'border border-zinc-200 bg-white text-zinc-800 shadow-sm hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-100 dark:hover:bg-zinc-900',
        'ghost' => 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950 dark:text-zinc-300 dark:hover:bg-zinc-900 dark:hover:text-zinc-50',
        'danger' => 'bg-red-600 text-white shadow-sm hover:bg-red-700 dark:bg-red-600 dark:hover:bg-red-500',
    ];
    $base = 'inline-flex items-center justify-center gap-1.5 whitespace-nowrap rounded-lg font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-950 focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 dark:focus-visible:ring-zinc-300 dark:focus-visible:ring-offset-zinc-950';
    $classes = $base.' '.($sizes[$size] ?? $sizes['md']).' '.($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" @if ($tooltip) title="{{ $tooltip }}" @endif {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <x-icon :name="$icon" class="h-4 w-4 shrink-0" />
        @endif
        {{ $slot }}
        @if ($iconRight)
            <x-icon :name="$iconRight" class="h-4 w-4 shrink-0" />
        @endif
    </a>
@else
    <button type="{{ $type }}" @if ($tooltip) title="{{ $tooltip }}" @endif @if ($loading) aria-busy="true" disabled @endif {{ $attributes->merge(['class' => $classes]) }}>
        @if ($loading)
            <svg class="h-4 w-4 shrink-0 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z" />
            </svg>
        @elseif ($icon)
            <x-icon :name="$icon" class="h-4 w-4 shrink-0" />
        @endif
        {{ $slot }}
        @if ($iconRight)
            <x-icon :name="$iconRight" class="h-4 w-4 shrink-0" />
        @endif
    </button>
@endif
