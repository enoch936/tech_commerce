<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureIntegrationToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();

        abort_unless(
            $token instanceof PersonalAccessToken
                && str_starts_with((string) $token->name, 'integration:')
                && $user?->hasRole('admin'),
            403,
            'Use an active platform token created by an administrator.',
        );

        return $next($request);
    }
}
