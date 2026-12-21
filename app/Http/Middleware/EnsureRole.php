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
            if (method_exists($user, 'hasRole') && $user->hasRole($role)) {
                return $next($request);
            }

            $current = $user->role ?? null;
            if (is_string($current) && strtolower($current) === strtolower($role)) {
                return $next($request);
            }

            if (method_exists($user, 'roles')) {
                foreach ($user->roles as $item) {
                    $slug = is_object($item) ? ($item->slug ?? $item->name ?? null) : $item;
                    if (is_string($slug) && strtolower($slug) === strtolower($role)) {
                        return $next($request);
                    }
                }
            }
        }

        abort(403);
    }
}