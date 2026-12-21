@props(['href' => '#', 'label' => '', 'active' => false])

<a href="{{ $href }}" @class([
    'group flex items-center gap-2 rounded-md px-2 py-1.5 text-[13px] font-medium transition-colors',
    'bg-zinc-100 text-zinc-950 dark:bg-zinc-800/80 dark:text-zinc-50' => $active,
    'text-zinc-500 hover:bg-zinc-100 hover:text-zinc-950 dark:text-zinc-400 dark:hover:bg-zinc-900 dark:hover:text-zinc-50' => ! $active,
]) @if ($active) aria-current="page" @endif {{ $attributes->except(['class']) }}>
    <span>{{ $label }}</span>
</a>