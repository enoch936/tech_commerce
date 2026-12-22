<form id="homepage-section-form" method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($method)
        @method($method)
    @endif

    @php
        $contentValue = old('content', $section->content ?? '');
        if (is_array($contentValue)) {
            $contentValue = json_encode($contentValue, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        if (! is_string($contentValue)) {
            $contentValue = '';
        }
    @endphp

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-input name="key" label="Section key" :value="old('key', $section->key ?? '')" required />
        <x-input name="title" label="Title" :value="old('title', $section->title ?? '')" />
        <x-input name="subtitle" label="Subtitle" :value="old('subtitle', $section->subtitle ?? '')" />
        <x-input name="sort_order" label="Sort order" type="number" :value="old('sort_order', $section->sort_order ?? 0)" />
    </div>

    @if (($section->key ?? old('key')) === 'hero')
        @php($heroContent = is_array($section->content) ? $section->content : [])
        <div class="grid gap-4 rounded-lg border border-zinc-200 p-4 dark:border-zinc-800">
            <p class="text-[13px] font-semibold">Hero wordmark</p>
            <x-input name="wordmark_text" label="Wordmark text (Latin letters and spaces)" :value="old('wordmark_text', data_get($heroContent, 'wordmark_text', 'EASY TECH'))" maxlength="100" />
            <div class="grid grid-cols-5 gap-2">
                @foreach (old('wordmark_palette', data_get($heroContent, 'wordmark_palette', ['#2f6bff','#8b5cf6','#ec4899','#f59e0b','#14b8a6'])) as $paletteIndex => $paletteColor)
                    <label class="text-[11px] text-zinc-500">Colour {{ $paletteIndex + 1 }}<input name="wordmark_palette[]" type="color" value="{{ $paletteColor }}" class="mt-1 h-9 w-full rounded-md border border-zinc-200 p-1 dark:border-zinc-800"></label>
                @endforeach
            </div>
        </div>
    @endif

    <div>
        <label for="content" class="block text-[13px] font-medium text-zinc-700 dark:text-zinc-300">Content</label>
        <textarea id="content" name="content" rows="6" @class([
            'mt-1 flex w-full rounded-md border border-zinc-200 bg-transparent px-3 py-2 text-[13px] text-zinc-950 shadow-sm outline-none transition-colors focus-visible:ring-1 focus-visible:ring-zinc-950 dark:border-zinc-800 dark:text-zinc-50 dark:focus-visible:ring-zinc-300',
            'border-red-500' => $errors->has('content'),
        ])>{{ $contentValue }}</textarea>
        @error('content')
            <p class="mt-1 text-[12px] text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <label for="is_active" class="inline-flex items-center gap-2 text-[13px] text-zinc-700 dark:text-zinc-300">
        <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', (bool) ($section->is_active ?? true))) class="rounded border-zinc-300 text-zinc-900 focus:ring-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-50 dark:focus:ring-zinc-300">
        Active
    </label>

    <div class="flex items-center gap-3 border-t border-zinc-200/80 pt-5 dark:border-zinc-800">
        <x-button type="submit">{{ $buttonLabel }}</x-button>
        <a href="{{ route('admin.homepage-sections.index') }}" class="text-[13px] font-medium text-zinc-500 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-zinc-50">Cancel</a>
    </div>
</form>
