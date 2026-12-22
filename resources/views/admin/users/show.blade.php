@extends('layouts.admin')

@section('title', 'Customer details')
@section('heading', $user->name)
@section('page-actions')
    @can('update', $user)
        <x-button href="{{ route('admin.users.edit', $user) }}">Edit user</x-button>
    @endcan
@endsection

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.users.index') }}" class="text-sm font-medium text-zinc-600 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-zinc-50">← Back to users</a>
        <div class="flex flex-wrap items-center gap-2">
            <x-badge :type="$user->is_active ? 'success' : 'neutral'">{{ $user->is_active ? 'Active' : 'Suspended' }}</x-badge>
            <x-badge :type="$user->hasTwoFactorEnabled() ? 'success' : 'warning'">{{ $user->hasTwoFactorEnabled() ? '2FA Enabled' : '2FA Off' }}</x-badge>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-card title="Profile">
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500">Name</dt>
                        <dd class="mt-1 text-sm text-zinc-950 dark:text-zinc-50">{{ $user->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500">Email</dt>
                        <dd class="mt-1 text-sm text-zinc-950 dark:text-zinc-50">{{ $user->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500">Phone</dt>
                        <dd class="mt-1 text-sm text-zinc-950 dark:text-zinc-50">{{ $user->phone ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500">Roles</dt>
                        <dd class="mt-1 text-sm text-zinc-950 dark:text-zinc-50">{{ $user->roles->pluck('name')->join(', ') ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500">Lifetime spend</dt>
                        <dd class="mt-1 text-sm font-semibold tabular-nums text-zinc-950 dark:text-zinc-50">{{ number_format((float) $lifetimeSpend, 2) }} ETB</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500">Last login</dt>
                        <dd class="mt-1 text-sm text-zinc-950 dark:text-zinc-50">{{ $user->last_login_at?->diffForHumans() ?: 'Never' }}</dd>
                    </div>
                </dl>
            </x-card>

            <x-card title="Recent orders">
                <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @forelse ($user->orders as $order)
                        <a href="{{ route('admin.orders.show', $order) }}" class="flex items-center justify-between gap-4 py-3 transition hover:bg-zinc-50 dark:hover:bg-zinc-900">
                            <div>
                                <p class="text-sm font-medium text-zinc-950 dark:text-zinc-50">{{ $order->order_number }}</p>
                                <p class="text-xs text-zinc-500">{{ optional($order->created_at)->format('Y-m-d H:i') }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-semibold tabular-nums">{{ number_format((float) $order->grand_total, 2) }} {{ $order->currency }}</p>
                                <x-badge :type="in_array($order->status, ['paid', 'delivered'], true) ? 'success' : 'neutral'">{{ ucfirst($order->status) }}</x-badge>
                            </div>
                        </a>
                    @empty
                        <p class="py-4 text-sm text-zinc-500">No orders yet.</p>
                    @endforelse
                </div>
            </x-card>
        </div>

        <x-card title="Support notes">
            <div class="space-y-4">
                @can('update', $user)
                    <form method="POST" action="{{ route('admin.users.notes.store', $user) }}" class="space-y-3">
                        @csrf
                        <label for="note" class="sr-only">Add support note</label>
                        <textarea id="note" name="note" rows="3" maxlength="2000" required placeholder="Add an internal support note..." class="w-full rounded-md border border-zinc-200 bg-transparent px-3 py-2 text-sm text-zinc-950 outline-none focus:border-zinc-400 focus:ring-1 focus:ring-zinc-950 dark:border-zinc-800 dark:text-zinc-50 dark:focus:ring-zinc-300"></textarea>
                        <x-button type="submit" variant="secondary">Add note</x-button>
                    </form>
                @endcan
                <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @forelse ($notes as $note)
                        <div class="py-3">
                            <p class="text-sm text-zinc-800 dark:text-zinc-200">{{ $note->note }}</p>
                            <p class="mt-1 text-xs text-zinc-500">{{ $note->author?->name ?: 'Admin' }} · {{ optional($note->created_at)->diffForHumans() }}</p>
                        </div>
                    @empty
                        <p class="py-3 text-sm text-zinc-500">No internal notes recorded.</p>
                    @endforelse
                </div>
            </div>
        </x-card>
    </div>
@endsection
