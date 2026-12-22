@props(['align' => 'right', 'width' => 'w-48', 'label' => 'Actions'])

@php
    $alignClass = $align === 'left' ? 'left-0' : 'right-0';
@endphp

<div x-data="dropdownMenu" @click.outside="closeMenu" @keydown.escape.window="closeMenu" {{ $attributes->merge(['class' => 'relative inline-block text-left']) }}>
    @isset($trigger)
        <span @click="toggle" :aria-expanded="expandedString">
            {{ $trigger }}
        </span>
    @else
        <button type="button" @click="toggle" :aria-expanded="expandedString" aria-label="{{ $label }}" title="{{ $label }}" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-zinc-200 bg-white text-zinc-600 transition hover:bg-zinc-50 hover:text-zinc-950 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-400 dark:hover:bg-zinc-900 dark:hover:text-zinc-50">
            <x-icon name="ellipsis-vertical" class="h-4 w-4" />
        </button>
    @endisset

    <div x-show="open" x-cloak class="absolute {{ $alignClass }} z-40 mt-1.5 {{ $width }} origin-top-right overflow-hidden rounded-xl border border-zinc-200 bg-white p-1 shadow-lg dark:border-zinc-800 dark:bg-zinc-950" role="menu">
        {{ $slot }}
    </div>
</div>
