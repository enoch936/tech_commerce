<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->isProduction() && ! $request->isSecure()) {
            return redirect()->secure($request->getRequestUri(), 301);
        }

        $nonce = base64_encode(random_bytes(16));
        $request->attributes->set('csp_nonce', $nonce);
        View::share('cspNonce', $nonce);
        Vite::useCspNonce($nonce);

        /** @var Response $response */
        $response = $next($request);

        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        if ($request->isSecure() || app()->isProduction()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $isAdmin = $request->is('admin') || $request->is('admin/*');
        $headers->set('Content-Security-Policy', $this->csp($nonce, $isAdmin));

        return $response;
    }

    private function csp(string $nonce, bool $isAdmin): string
    {
        if ($isAdmin) {
            $viteSources = app()->environment(['local', 'testing'])
                ? ' http://localhost:5173 http://127.0.0.1:5173'
                : '';
            $viteWebSocketSources = app()->environment(['local', 'testing'])
                ? ' ws://localhost:5173 ws://127.0.0.1:5173'
                : '';

            return implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'nonce-{$nonce}'{$viteSources}",
                "style-src 'self' 'unsafe-inline'{$viteSources}",
                "font-src 'self' data:{$viteSources}",
                "img-src 'self' data: blob: https://res.cloudinary.com",
                "media-src 'self' blob: https://res.cloudinary.com",
                "connect-src 'self'{$viteWebSocketSources}",
                "frame-ancestors 'none'",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
            ]);
        }

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'",
            "style-src 'self' 'unsafe-inline'",
            "font-src 'self' data:",
            "img-src 'self' data: blob: https://res.cloudinary.com",
            "media-src 'self' blob: https://res.cloudinary.com",
            "connect-src 'self'",
            "frame-ancestors 'none'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
        ]);
    }
}
