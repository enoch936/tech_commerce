@extends('layouts.admin')
@section('title','Audit & security')
@section('heading','Audit & security')
@section('content')
<div class="mb-5 flex gap-2"><a href="{{ route('admin.audit.index',['tab'=>'audit']) }}" class="rounded-md px-3 py-2 text-[13px] {{ $tab==='audit'?'bg-zinc-900 text-white dark:bg-white dark:text-zinc-950':'border border-zinc-200 dark:border-zinc-800' }}">Audit log</a><a href="{{ route('admin.audit.index',['tab'=>'logins']) }}" class="rounded-md px-3 py-2 text-[13px] {{ $tab==='logins'?'bg-zinc-900 text-white dark:bg-white dark:text-zinc-950':'border border-zinc-200 dark:border-zinc-800' }}">Login history</a><a href="{{ route('admin.audit.index',['tab'=>'sessions']) }}" class="rounded-md px-3 py-2 text-[13px] {{ $tab==='sessions'?'bg-zinc-900 text-white dark:bg-white dark:text-zinc-950':'border border-zinc-200 dark:border-zinc-800' }}">Sessions</a></div>
@if($tab==='logins')
<x-card title="Recent login events"><div class="divide-y divide-zinc-100 dark:divide-zinc-800">@foreach($logins as $log)<div class="py-3"><p class="text-[13px] font-medium">{{ $log->event }}</p><p class="text-[12px] text-zinc-500">{{ $log->user?->email }} · {{ optional($log->created_at)->format('Y-m-d H:i') }} · {{ $log->ip_address }}</p></div>@endforeach</div></x-card>
@elseif($tab==='sessions')
<x-card title="Active sessions"><div class="divide-y divide-zinc-100 dark:divide-zinc-800">@foreach($sessions as $session)<div class="flex items-center justify-between py-3"><div><p class="text-[13px]">{{ $session->user?->email }}</p><p class="text-[12px] text-zinc-500">{{ $session->ip_address }} · {{ optional($session->last_activity_at)->diffForHumans() }}</p></div><form method="POST" action="{{ route('admin.sessions.revoke',$session) }}">@csrf<button class="rounded-md border border-red-200 px-3 py-1.5 text-[12px] text-red-600">Revoke</button></form></div>@endforeach</div></x-card>
@else
<x-card title="Audit log">
<form method="GET" action="{{ route('admin.audit.index') }}" role="search" class="mb-4 flex flex-wrap items-center gap-2">
<input type="hidden" name="tab" value="audit"><label for="event" class="sr-only">Search audit events</label><input id="event" name="event" type="search" value="{{ request('event') }}" placeholder="Event, user email or IP" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800 dark:text-zinc-50">
<label for="from" class="sr-only">From date</label><input id="from" name="from" type="date" value="{{ request('from') }}" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800 dark:text-zinc-50"><label for="to" class="sr-only">To date</label><input id="to" name="to" type="date" value="{{ request('to') }}" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800 dark:text-zinc-50">
<select name="sort" aria-label="Sort audit events" class="h-9 rounded-md border border-zinc-200 bg-transparent px-3 text-[13px] dark:border-zinc-800"><option value="">Newest</option><option value="oldest" @selected(request('sort') === 'oldest')>Oldest</option></select><x-button type="submit" variant="secondary">Filter</x-button>
</form>
<div class="divide-y divide-zinc-100 dark:divide-zinc-800">@forelse($logs as $log)<div class="py-3"><p class="text-[13px] font-medium">{{ $log->event }}</p><p class="text-[12px] text-zinc-500">{{ $log->user?->email ?: 'System' }} · {{ optional($log->created_at)->format('Y-m-d H:i') }} · {{ $log->ip_address }}</p></div>@empty<p class="text-[13px] text-zinc-500">No audit events.</p>@endforelse</div><x-pagination :paginator="$logs"/></x-card>
@endif
@endsection
