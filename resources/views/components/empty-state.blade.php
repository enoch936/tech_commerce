@props([
    'title' => 'No records found',
    'description' => null,
    'icon' => 'inbox',
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-12 text-center']) }}>
    <div class="flex h-12 w-12 items-center justify-center rounded-2xl border border-zinc-200/80 bg-zinc-50 text-zinc-500 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-400">
        <x-icon :name="$icon" class="h-6 w-6" />
    </div>
    <h3 class="mt-4 text-sm font-semibold text-zinc-950 dark:text-zinc-50">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-zinc-600 dark:text-zinc-400">{{ $description }}</p>
    @endif
    @if (trim((string) $slot) !== '')
        <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
            {{ $slot }}
        </div>
    @endif
</div>
