@props(['tabs' => [], 'default' => null, 'mode' => 'link'])

@php
    $firstTab = collect($tabs)->first();
    $defaultTab = $default ?: ($firstTab['id'] ?? $firstTab['label'] ?? '');
@endphp

@if ($mode === 'client')
    <div x-data="tabGroup" data-default-tab="{{ $defaultTab }}" {{ $attributes }}>
        <div class="inline-flex max-w-full flex-wrap items-center gap-1 rounded-lg border border-zinc-200/80 bg-zinc-100/80 p-1 dark:border-zinc-800 dark:bg-zinc-900/80" role="tablist">
            @foreach ($tabs as $tab)
                <button type="button"
                    role="tab"
                    data-tab="{{ $tab['id'] }}"
                    @click="selectTab"
                    :aria-selected="isTabSelected"
                    :class="tabButtonClass">
                    @if (! empty($tab['icon']))
                        <x-icon :name="$tab['icon']" class="h-4 w-4 shrink-0" />
                    @endif
                    <span>{{ $tab['label'] }}</span>
                </button>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $slot }}
        </div>
    </div>
@else
    <nav {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-1 border-b border-zinc-200/80 pb-px dark:border-zinc-800']) }} aria-label="Section tabs">
        @foreach ($tabs as $tab)
            @php $isActive = (bool) ($tab['active'] ?? false); @endphp
            <a href="{{ $tab['href'] ?? '#' }}" @class([
                'inline-flex items-center gap-2 border-b-2 px-3 py-2 text-sm font-medium transition-colors',
                'border-zinc-950 text-zinc-950 dark:border-zinc-100 dark:text-zinc-50' => $isActive,
                'border-transparent text-zinc-600 hover:border-zinc-300 hover:text-zinc-950 dark:text-zinc-400 dark:hover:border-zinc-700 dark:hover:text-zinc-100' => ! $isActive,
            ]) @if ($isActive) aria-current="page" @endif>
                @if (! empty($tab['icon']))
                    <x-icon :name="$tab['icon']" class="h-4 w-4 shrink-0" />
                @endif
                <span>{{ $tab['label'] }}</span>
            </a>
        @endforeach
    </nav>
@endif
