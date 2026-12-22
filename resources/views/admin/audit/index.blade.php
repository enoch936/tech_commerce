@extends('layouts.admin')

@section('title', 'Audit & security')
@section('heading', 'Audit & security')

@section('page-actions')
    <x-button href="{{ route('admin.two-factor.index') }}" variant="secondary">Two-factor (2FA)</x-button>
    <x-button href="{{ route('admin.audit.export', request()->only(['event', 'from', 'to'])) }}" variant="primary">Export CSV</x-button>
@endsection

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.audit.index', ['tab' => 'audit']) }}" class="rounded-lg px-3 py-2 text-sm font-medium transition {{ $tab === 'audit' ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-950' : 'border border-zinc-200 bg-white text-zinc-700 hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300 dark:hover:bg-zinc-900' }}">Audit log</a>
            <a href="{{ route('admin.audit.index', ['tab' => 'logins']) }}" class="rounded-lg px-3 py-2 text-sm font-medium transition {{ $tab === 'logins' ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-950' : 'border border-zinc-200 bg-white text-zinc-700 hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300 dark:hover:bg-zinc-900' }}">Login history</a>
            <a href="{{ route('admin.audit.index', ['tab' => 'sessions']) }}" class="rounded-lg px-3 py-2 text-sm font-medium transition {{ $tab === 'sessions' ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-950' : 'border border-zinc-200 bg-white text-zinc-700 hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300 dark:hover:bg-zinc-900' }}">Sessions</a>
        </div>
    </div>

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border px-4 py-3 text-sm {{ $chainStatus['valid'] ? 'border-emerald-200 bg-emerald-50/70 text-emerald-900 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-200' : 'border-red-200 bg-red-50 text-red-900 dark:border-red-900/60 dark:bg-red-950/30 dark:text-red-200' }}" role="status">
        <div>
            @if ($chainStatus['valid'])
                <span class="font-semibold">Tamper-evident hash chain verified</span>
                <span class="ml-1 text-xs opacity-80">({{ number_format($chainStatus['checked']) }} chained entries{{ $chainStatus['legacy_unhashed'] > 0 ? ', '.$chainStatus['legacy_unhashed'].' legacy pre-chain' : '' }})</span>
            @else
                <span class="font-semibold">Integrity warning at audit entry #{{ $chainStatus['broken_id'] }}:</span>
                <span>{{ $chainStatus['reason'] }}</span>
            @endif
        </div>
        <x-badge :type="$chainStatus['valid'] ? 'success' : 'danger'">{{ $chainStatus['valid'] ? 'Verified' : 'Broken' }}</x-badge>
    </div>

    @if ($tab === 'logins')
        <x-card title="Recent login events">
            <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @forelse ($logins as $log)
                    <div class="py-3">
                        <p class="text-sm font-medium text-zinc-950 dark:text-zinc-50">{{ $log->event }}</p>
                        <p class="mt-0.5 text-xs text-zinc-500">{{ $log->user?->email ?: 'Unknown' }} · {{ optional($log->created_at)->format('Y-m-d H:i') }} · {{ $log->ip_address }}</p>
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-zinc-500">No login events recorded.</p>
                @endforelse
            </div>
        </x-card>
    @elseif ($tab === 'sessions')
        <x-card title="Active sessions" description="Revoking a session immediately signs out that browser session and revokes API tokens.">
            <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @forelse ($sessions as $session)
                    <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-zinc-950 dark:text-zinc-50">{{ $session->user?->email ?: 'Unknown user' }}</p>
                            <p class="mt-0.5 truncate text-xs text-zinc-500">{{ $session->ip_address }} · {{ optional($session->last_activity_at)->diffForHumans() }} · {{ \Illuminate\Support\Str::limit((string) $session->user_agent, 64) }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.sessions.revoke', $session) }}">
                            @csrf
                            <x-button type="submit" variant="danger">Revoke</x-button>
                        </form>
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-zinc-500">No active sessions recorded.</p>
                @endforelse
            </div>
        </x-card>
    @else
        <x-card title="Audit log">
            <form method="GET" action="{{ route('admin.audit.index') }}" role="search" class="mb-4 flex flex-wrap items-center gap-2">
                <input type="hidden" name="tab" value="audit">
                <label for="event" class="sr-only">Search audit events</label>
                <input id="event" name="event" type="search" value="{{ request('event') }}" placeholder="Event, user email or IP" class="h-9 rounded-lg border border-zinc-200 bg-transparent px-3 text-sm dark:border-zinc-800 dark:text-zinc-50">
                <label for="from" class="sr-only">From date</label>
                <input id="from" name="from" type="date" value="{{ request('from') }}" class="h-9 rounded-lg border border-zinc-200 bg-transparent px-3 text-sm dark:border-zinc-800 dark:text-zinc-50">
                <label for="to" class="sr-only">To date</label>
                <input id="to" name="to" type="date" value="{{ request('to') }}" class="h-9 rounded-lg border border-zinc-200 bg-transparent px-3 text-sm dark:border-zinc-800 dark:text-zinc-50">
                <select name="sort" aria-label="Sort audit events" class="h-9 rounded-lg border border-zinc-200 bg-transparent px-3 text-sm dark:border-zinc-800 dark:text-zinc-50">
                    <option value="">Newest</option>
                    <option value="oldest" @selected(request('sort') === 'oldest')>Oldest</option>
                </select>
                <x-button type="submit" variant="secondary">Filter</x-button>
            </form>
            <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @forelse ($logs as $log)
                    <div class="flex flex-wrap items-start justify-between gap-2 py-3">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-zinc-950 dark:text-zinc-50">{{ $log->event }}</p>
                            <p class="mt-0.5 text-xs text-zinc-500">{{ $log->user?->email ?: 'System' }} · {{ optional($log->created_at)->format('Y-m-d H:i') }} · {{ $log->ip_address }}</p>
                        </div>
                        @if ($log->entry_hash)
                            <code class="shrink-0 rounded bg-zinc-100 px-2 py-0.5 font-mono text-[11px] text-zinc-600 dark:bg-zinc-900 dark:text-zinc-400" title="{{ $log->entry_hash }}">{{ substr($log->entry_hash, 0, 12) }}…</code>
                        @endif
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-zinc-500">No audit events.</p>
                @endforelse
            </div>
            <x-pagination :paginator="$logs" />
        </x-card>
    @endif
@endsection
