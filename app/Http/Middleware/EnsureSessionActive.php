<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Models\UserSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSessionActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $request->hasSession()) {
            return $next($request);
        }

        if (! $user->is_active) {
            return $this->terminateSession($request, 'Your account has been suspended.');
        }

        $sessionId = $request->session()->getId();
        $record = UserSession::query()
            ->where('user_id', $user->id)
            ->where('session_id', $sessionId)
            ->latest('id')
            ->first();

        if ($record && $record->logged_out_at !== null) {
            return $this->terminateSession($request, 'Your session was revoked. Please sign in again.');
        }

        if ($record && ($record->last_activity_at === null || $record->last_activity_at->lt(now()->subMinutes(5)))) {
            $record->forceFill(['last_activity_at' => now()])->save();
        }

        return $next($request);
    }

    private function terminateSession(Request $request, string $message): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => $message], 401);
        }

        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
