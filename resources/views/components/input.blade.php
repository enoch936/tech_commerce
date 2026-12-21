@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'required' => false, 'help' => null])

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $name }}" class="block text-[13px] font-medium text-zinc-700 dark:text-zinc-300">
            {{ $label }}@if ($required)<span class="text-red-500" aria-hidden="true"> *</span>@endif
        </label>
    @endif

    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" @required($required) @class([
        'flex h-9 w-full rounded-md border bg-transparent px-3 py-1 text-[13px] text-zinc-950 shadow-sm transition-colors placeholder:text-zinc-400 focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-zinc-950 disabled:cursor-not-allowed disabled:opacity-50 dark:text-zinc-50 dark:placeholder:text-zinc-500 dark:focus-visible:ring-zinc-300',
        'border-red-500 focus-visible:ring-red-500' => $errors->has($name),
        'border-zinc-200 dark:border-zinc-800' => ! $errors->has($name),
    ]) @if ($errors->has($name)) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif {{ $attributes->except(['class']) }}>

    @if ($help)
        <p class="text-[12px] text-zinc-500 dark:text-zinc-400">{{ $help }}</p>
    @endif

    @error($name)
        <p id="{{ $name }}-error" class="text-[12px] text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</div>