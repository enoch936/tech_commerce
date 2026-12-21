<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(403);
        }

        foreach ($roles as $role) {
            if ($user->hasRole($role)) {
                return $next($request);
            }

            $current = $user->role ?? null;
            if (is_string($current) && strtolower($current) === strtolower($role)) {
                return $next($request);
            }

            foreach ($user->roles as $item) {
                $slug = $item->slug ?? $item->name ?? null;
                if (is_string($slug) && strtolower($slug) === strtolower($role)) {
                    return $next($request);
                }
            }
        }

        abort(403);
    }
}
