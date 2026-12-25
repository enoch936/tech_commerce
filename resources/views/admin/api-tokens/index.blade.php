@extends('layouts.admin')

@section('title', 'API access tokens')
@section('heading', 'API access tokens')

@section('content')
    @if (session('generatedToken'))
        <section class="mb-6 rounded-xl border border-blue-200 bg-blue-50 p-4 text-blue-950 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-100" aria-labelledby="generated-token-title">
            <h2 id="generated-token-title" class="font-semibold">Copy this token now</h2>
            <p class="mt-1 text-sm">The full token is shown once. Save it in the platform’s secret manager; it cannot be viewed again.</p>
            <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                <code id="generated-token" class="min-w-0 flex-1 break-all rounded-lg border border-blue-200 bg-white p-3 text-xs text-zinc-900 dark:border-blue-900 dark:bg-zinc-950 dark:text-zinc-100">{{ session('generatedToken') }}</code>
                <button type="button" class="rounded-lg bg-blue-700 px-4 py-3 text-sm font-semibold text-white hover:bg-blue-800" data-copy-token="generated-token">Copy token</button>
            </div>
        </section>
    @endif

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]">
        <x-card title="Create a platform token" description="Tokens are stored as hashes. Choose read only or read and write access, then set an optional expiry date.">
            <form method="POST" action="{{ route('admin.api-tokens.store') }}" class="space-y-4">
                @csrf
                <x-input name="platform" label="Platform" placeholder="Example: inventory-sync" required />
                <x-input name="label" label="Token label" placeholder="Example: staging catalog sync" required />

                <fieldset>
                    <legend class="mb-2 text-sm font-medium text-zinc-800 dark:text-zinc-200">Access</legend>
                    <label class="flex min-h-11 items-start gap-3 rounded-lg border border-zinc-200 p-3 dark:border-zinc-800">
                        <input type="radio" name="access_level" value="read" checked class="mt-1 accent-blue-600">
                        <span><strong class="block text-sm">Read only</strong><small class="text-zinc-500">View products and categories.</small></span>
                    </label>
                    <label class="mt-2 flex min-h-11 items-start gap-3 rounded-lg border border-zinc-200 p-3 dark:border-zinc-800">
                        <input type="radio" name="access_level" value="read_write" class="mt-1 accent-blue-600">
                        <span><strong class="block text-sm">Read and write</strong><small class="text-zinc-500">View, create, and update products.</small></span>
                    </label>
                    @error('access_level')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </fieldset>

                <x-input name="expires_at" label="Expires on (optional)" type="date" :min="now()->addDay()->toDateString()" />
                <p class="text-xs text-zinc-500">Send the token as <code>Authorization: Bearer &lt;token&gt;</code>. Never put it in source code or a public repository.</p>
                <x-button type="submit">Generate token</x-button>
            </form>
        </x-card>

        <x-card title="Platform tokens" description="Revoke a token immediately if a platform no longer needs access.">
            @if ($tokens->isEmpty())
                <p class="rounded-lg bg-zinc-50 p-4 text-sm text-zinc-600 dark:bg-zinc-900 dark:text-zinc-400">No platform tokens have been created.</p>
            @else
                <div class="space-y-3">
                    @foreach ($tokens as $token)
                        <article class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-800">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="truncate font-semibold">{{ $token['label'] }}</h3>
                                    <p class="mt-1 text-xs text-zinc-500">{{ $token['platform'] }} · {{ $token['access'] }}</p>
                                </div>
                                <span @class([
                                    'rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-red-50 text-red-700 dark:bg-red-950/40 dark:text-red-300' => $token['expired'],
                                    'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' => ! $token['expired'],
                                ])>{{ $token['expired'] ? 'Expired' : 'Active' }}</span>
                            </div>
                            <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 text-xs text-zinc-600 dark:text-zinc-400">
                                <div><dt class="font-medium text-zinc-800 dark:text-zinc-200">Last used</dt><dd>{{ $token['last_used_at']?->diffForHumans() ?? 'Never' }}</dd></div>
                                <div><dt class="font-medium text-zinc-800 dark:text-zinc-200">Expires</dt><dd>{{ $token['expires_at']?->toDayDateTimeString() ?? 'Never' }}</dd></div>
                            </dl>
                            <form method="POST" action="{{ route('admin.api-tokens.destroy', $token['id']) }}" class="mt-4" data-confirm="Revoke this API token now? Connected requests will stop working immediately.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="min-h-11 rounded-lg border border-red-200 px-3 text-sm font-medium text-red-700 hover:bg-red-50 dark:border-red-900 dark:text-red-300 dark:hover:bg-red-950/40">Revoke token</button>
                            </form>
                        </article>
                    @endforeach
                </div>
            @endif
        </x-card>
    </div>

    <x-card title="Product API" description="Use the token in the Authorization header. Product images must be uploaded to this app and use a local /storage or /assets path.">
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead><tr class="border-b border-zinc-200 text-xs uppercase text-zinc-500 dark:border-zinc-800"><th class="py-2 pr-4">Method</th><th class="py-2 pr-4">Endpoint</th><th class="py-2">Required access</th></tr></thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-900">
                    <tr><td class="py-3 pr-4 font-mono">GET</td><td class="py-3 pr-4 font-mono">/api/integration/v1/products</td><td class="py-3">Read only</td></tr>
                    <tr><td class="py-3 pr-4 font-mono">GET</td><td class="py-3 pr-4 font-mono">/api/integration/v1/categories</td><td class="py-3">Read only</td></tr>
                    <tr><td class="py-3 pr-4 font-mono">GET</td><td class="py-3 pr-4 font-mono">/api/integration/v1/products/{slug}</td><td class="py-3">Read only</td></tr>
                    <tr><td class="py-3 pr-4 font-mono">POST</td><td class="py-3 pr-4 font-mono">/api/integration/v1/products</td><td class="py-3">Read and write</td></tr>
                    <tr><td class="py-3 pr-4 font-mono">PATCH</td><td class="py-3 pr-4 font-mono">/api/integration/v1/products/{slug}</td><td class="py-3">Read and write</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-xs text-zinc-500">For writes, send a JSON body with product fields such as <code>name</code>, <code>category_id</code>, <code>price</code>, and optional <code>stock_quantity</code>. New products start as drafts unless <code>is_active</code> is true.</p>
    </x-card>
@endsection
