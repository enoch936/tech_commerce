@php
    $toastPayloads = [];
    if (session('success')) {
        $toastPayloads[] = ['type' => 'success', 'title' => 'Saved', 'message' => (string) session('success')];
    }
    if (session('error')) {
        $toastPayloads[] = ['type' => 'error', 'title' => 'Action failed', 'message' => (string) session('error')];
    }
    if (session('warning')) {
        $toastPayloads[] = ['type' => 'warning', 'title' => 'Attention', 'message' => (string) session('warning')];
    }
    if (session('status')) {
        $toastPayloads[] = ['type' => 'info', 'title' => 'Update', 'message' => (string) session('status')];
    }
    if (isset($errors) && $errors->any()) {
        $toastPayloads[] = ['type' => 'error', 'title' => 'Validation error', 'message' => 'Please review the highlighted fields before continuing.'];
    }
@endphp

<script type="application/json" id="et-admin-toasts" nonce="{{ $cspNonce ?? '' }}">@json($toastPayloads, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)</script>

<div x-data="toastCenter" @et:toast.window="handleToastEvent" class="pointer-events-none fixed bottom-4 right-4 z-[80] flex w-[min(24rem,calc(100vw-2rem))] flex-col gap-2" aria-live="polite" aria-atomic="true">
    <template x-for="toast in toasts" :key="toast.id">
        <div role="status" class="pointer-events-auto flex items-start gap-3 rounded-xl border p-3.5 shadow-lg transition" :class="toast.boxClass">
            <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg" :class="toast.iconWrapClass">
                <span x-show="toast.isSuccess"><x-icon name="check-circle" class="h-4 w-4" /></span>
                <span x-show="toast.isError"><x-icon name="exclamation-circle" class="h-4 w-4" /></span>
                <span x-show="toast.isWarning"><x-icon name="exclamation-triangle" class="h-4 w-4" /></span>
                <span x-show="toast.isInfo"><x-icon name="information-circle" class="h-4 w-4" /></span>
            </span>
            <div class="min-w-0 flex-1">
                <p x-show="toast.title" x-text="toast.title" class="text-xs font-semibold"></p>
                <p x-text="toast.message" class="mt-0.5 text-sm leading-5 text-zinc-600 dark:text-zinc-300"></p>
            </div>
            <button type="button" :data-id="toast.id" @click="dismissToast" class="rounded-md p-1 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-800 dark:hover:bg-zinc-800 dark:hover:text-zinc-100" aria-label="Dismiss notification" title="Dismiss">
                <x-icon name="x-mark" class="h-3.5 w-3.5" />
            </button>
        </div>
    </template>
</div>
