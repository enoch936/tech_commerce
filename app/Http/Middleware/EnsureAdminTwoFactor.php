<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! (bool) config('auth.require_admin_2fa', false)) {
            return $next($request);
        }

        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        if ($user->hasTwoFactorEnabled()) {
            return $next($request);
        }

        if ($request->routeIs('admin.two-factor.*', 'logout')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Two-factor authentication enrollment is required for admin access.',
            ], 403);
        }

        return redirect()
            ->route('admin.two-factor.index')
            ->with('error', 'Enable two-factor authentication before accessing other admin pages.');
    }
}
