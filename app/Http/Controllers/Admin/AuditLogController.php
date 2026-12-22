<?php

namespace App\Http\Controllers\Admin;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserSession;
use App\Services\AuditLogger;
use App\Support\CsvSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends AdminController
{
    public function index(Request $request, AuditLogger $auditLogger)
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
            ->whereIn('event', [
                'auth_login',
                'auth_login_failed',
                'auth_login_locked',
                'web_login',
                'web_login_failed',
                'web_login_locked',
                'web_login_2fa_challenged',
                'web_login_2fa_verified',
                'web_2fa_failed',
                'web_logout',
                'auth_logout_all_tokens',
                'password_reset_completed',
            ])
            ->latest()
            ->limit(50)
            ->get();

        $sessions = UserSession::query()
            ->with('user')
            ->whereNull('logged_out_at')
            ->latest('last_activity_at')
            ->limit(50)
            ->get();

        $chainStatus = $auditLogger->verifyChain();

        return view('admin.audit.index', compact('logs', 'logins', 'sessions', 'tab', 'chainStatus'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $this->authorize('export', AuditLog::class);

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
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('to')->toString()))
            ->orderBy('id')
            ->get();

        $this->audit('audit_logs_exported', null, null, ['count' => $logs->count()]);

        return response()->streamDownload(function () use ($logs): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, CsvSanitizer::row(['ID', 'Timestamp', 'Event', 'Actor Email', 'Type', 'Model ID', 'IP Address', 'URL', 'Prev Hash', 'Entry Hash']));

            foreach ($logs as $log) {
                fputcsv($out, CsvSanitizer::row([
                    $log->id,
                    optional($log->created_at)->toIso8601String(),
                    $log->event,
                    $log->user?->email ?: 'System',
                    $log->auditable_type,
                    $log->auditable_id,
                    $log->ip_address,
                    $log->url,
                    $log->prev_hash,
                    $log->entry_hash,
                ]));
            }

            fclose($out);
        }, 'audit-logs-'.date('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function revokeSession(UserSession $session): RedirectResponse
    {
        $this->authorize('revokeSession', AuditLog::class);

        $session->update(['logged_out_at' => now()]);
        $owner = $session->user;
        if ($owner instanceof User) {
            $owner->tokens()->delete();
        }
        $this->audit('admin_session_revoked', $session, null, ['user_id' => $session->user_id]);

        return back()->with('success', 'Session revoked.');
    }
}
