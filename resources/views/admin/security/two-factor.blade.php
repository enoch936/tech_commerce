@extends('layouts.admin')

@section('title', 'Two-factor authentication')
@section('heading', 'Two-factor authentication')

@section('content')
    <div class="max-w-2xl space-y-6">
        <x-card title="Authenticator app (TOTP)" description="Protect your admin account with a 6-digit time-based one-time password and single-use recovery codes.">
            @if ($enabled)
                <div class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-emerald-200 bg-emerald-50/70 p-4 dark:border-emerald-900/60 dark:bg-emerald-950/30">
                    <div>
                        <p class="text-sm font-semibold text-emerald-900 dark:text-emerald-200">Two-factor authentication is active</p>
                        <p class="mt-1 text-xs text-emerald-800/80 dark:text-emerald-300/80">
                            Enabled {{ $user->two_factor_confirmed_at?->diffForHumans() }} · {{ $recoveryCodesRemaining }} recovery {{ \Illuminate\Support\Str::plural('code', $recoveryCodesRemaining) }} remaining.
                        </p>
                    </div>
                    <x-badge type="success">Enabled</x-badge>
                </div>

                @if (is_array($freshRecoveryCodes) && count($freshRecoveryCodes) > 0)
                    <div class="mt-5 rounded-lg border border-amber-200 bg-amber-50 p-4 dark:border-amber-900/60 dark:bg-amber-950/30">
                        <p class="text-sm font-semibold text-amber-900 dark:text-amber-200">Save these recovery codes now</p>
                        <p class="mt-1 text-xs text-amber-800 dark:text-amber-300">Each code works once if you lose access to your authenticator app. They will not be shown again.</p>
                        <div class="mt-3 grid grid-cols-2 gap-2 font-mono text-sm">
                            @foreach ($freshRecoveryCodes as $recoveryCode)
                                <div class="rounded border border-amber-200 bg-white px-3 py-1.5 text-zinc-900 dark:border-amber-800 dark:bg-zinc-950 dark:text-zinc-100">{{ $recoveryCode }}</div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="mt-6 flex flex-wrap gap-3 border-t border-zinc-200/80 pt-5 dark:border-zinc-800">
                    <form method="POST" action="{{ route('admin.two-factor.recovery') }}">
                        @csrf
                        <x-button type="submit" variant="secondary">Regenerate recovery codes</x-button>
                    </form>
                </div>

                <form method="POST" action="{{ route('admin.two-factor.disable') }}" class="mt-6 space-y-4 border-t border-zinc-200/80 pt-5 dark:border-zinc-800">
                    @csrf
                    <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100">Disable two-factor authentication</p>
                    <x-input name="current_password" label="Current password" type="password" required autocomplete="current-password" />
                    <x-button type="submit" variant="danger">Disable 2FA</x-button>
                </form>
            @else
                @if ($pendingSecret)
                    <div class="space-y-4">
                        <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-800 dark:bg-zinc-900/50">
                            <p class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Manual setup key</p>
                            <p class="mt-1.5 break-all font-mono text-sm font-semibold tracking-wider text-zinc-950 dark:text-zinc-50">{{ $pendingSecret }}</p>
                            @if ($provisioningUri)
                                <p class="mt-3 text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Provisioning URI (otpauth)</p>
                                <p class="mt-1 break-all font-mono text-xs text-zinc-600 dark:text-zinc-400">{{ $provisioningUri }}</p>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('admin.two-factor.confirm') }}" class="space-y-4">
                            @csrf
                            <x-input name="code" label="6-digit verification code" inputmode="numeric" autocomplete="one-time-code" maxlength="16" required placeholder="123456" />
                            <div class="flex flex-wrap gap-2">
                                <x-button type="submit">Verify and enable 2FA</x-button>
                            </div>
                        </form>
                    </div>
                @else
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">
                        Add an extra layer of protection to your admin account using Google Authenticator, 1Password, Authy, or any RFC 6238 authenticator app.
                    </p>
                    <form method="POST" action="{{ route('admin.two-factor.enable') }}" class="mt-5">
                        @csrf
                        <x-button type="submit">Start 2FA setup</x-button>
                    </form>
                @endif
            @endif
        </x-card>

        <p class="text-sm">
            <a href="{{ route('admin.audit.index') }}" class="font-medium text-zinc-700 hover:text-zinc-950 dark:text-zinc-300 dark:hover:text-white">← Back to Audit & security</a>
        </p>
    </div>
@endsection
