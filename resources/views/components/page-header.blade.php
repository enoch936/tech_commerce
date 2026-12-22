@props([
    'title',
    'description' => null,
    'breadcrumbs' => [],
])

<div {{ $attributes->merge(['class' => 'mb-6 flex flex-col gap-3 border-b border-zinc-200/80 pb-5 sm:flex-row sm:items-end sm:justify-between dark:border-zinc-800']) }}>
    <div class="min-w-0 space-y-1.5">
        @if (! empty($breadcrumbs))
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-xs text-zinc-600 dark:text-zinc-400">
                @foreach ($breadcrumbs as $crumb)
                    @if (! $loop->first)
                        <x-icon name="chevron-right" class="h-3.5 w-3.5 text-zinc-400 dark:text-zinc-500" />
                    @endif
                    @if (! empty($crumb['href']) && ! $loop->last)
                        <a href="{{ $crumb['href'] }}" class="transition hover:text-zinc-950 dark:hover:text-zinc-100">{{ $crumb['label'] }}</a>
                    @else
                        <span @class(['font-medium text-zinc-900 dark:text-zinc-200' => $loop->last])>{{ $crumb['label'] }}</span>
                    @endif
                @endforeach
            </nav>
        @endif

        <h1 class="text-xl font-semibold tracking-tight text-zinc-950 sm:text-2xl dark:text-zinc-50">{{ $title }}</h1>

        @if ($description)
            <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $description }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex shrink-0 flex-wrap items-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
