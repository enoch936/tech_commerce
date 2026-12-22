<?php

namespace App\Http\Controllers\Admin;

use App\Models\AuditLog;
use App\Models\UserSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AuditLogController extends AdminController
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', AuditLog::class);

        $tab = $request->string('tab', 'audit')->toString();

        $logs = AuditLog::query()
            ->with('user')
            ->when($request->filled('event'), function ($q) use ($request): void {
                $term = '%'.$request->string('event')->toString().'%';
                $q->where(function ($inner) use ($term): void {
                    $inner->where('event', 'like', $term)
                        ->orWhere('ip_address', 'like', $term)
                        ->orWhereHas('user', fn ($user) => $user->where('email', 'like', $term));
                });
            })
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('from')->toString()))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('to')->toString()));

        match ($request->string('sort')->toString()) {
            'oldest' => $logs->oldest(),
            default => $logs->latest(),
        };

        $logs = $logs->paginate(30)
            ->withQueryString();

        $logins = AuditLog::query()
            ->with('user')
            ->whereIn('event', ['auth_login', 'auth_login_failed', 'auth_login_locked', 'web_login', 'web_login_failed', 'web_login_locked', 'web_logout', 'auth_logout_all_tokens'])
            ->latest()
            ->limit(50)
            ->get();

        $sessions = UserSession::query()
            ->with('user')
            ->whereNull('logged_out_at')
            ->latest('last_activity_at')
            ->limit(50)
            ->get();

        return view('admin.audit.index', compact('logs', 'logins', 'sessions', 'tab'));
    }

    public function revokeSession(UserSession $session): RedirectResponse
    {
        $this->authorize('viewAny', AuditLog::class);

        $session->update(['logged_out_at' => now()]);
        $session->user?->tokens()->delete();
        $this->audit('admin_session_revoked', $session, null, ['user_id' => $session->user_id]);

        return back()->with('success', 'Session revoked.');
    }
}
