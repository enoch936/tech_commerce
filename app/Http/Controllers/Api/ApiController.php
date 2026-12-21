<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\CommerceException;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

abstract class ApiController extends Controller
{
    protected function error(CommerceException $exception): JsonResponse
    {
        return response()->json([
            'message' => $exception->getMessage(),
            'error' => $exception->errorCode(),
            'context' => $exception->context(),
        ], $exception->status());
    }

    protected function guestToken(Request $request): ?string
    {
        $token = $request->cookie('cart_token') ?: $request->header('X-Cart-Token');

        if (! is_string($token)) {
            return null;
        }

        $token = trim($token);

        if ($token === '' || strlen($token) > 128) {
            return null;
        }

        return $token;
    }

    protected function userId(Request $request): ?int
    {
        $user = $request->user() ?: Auth::guard('sanctum')->user();

        return $user ? (int) data_get($user, 'id', 0) : null;
    }

    protected function withCartToken(JsonResponse $response, ?string $token): JsonResponse
    {
        if ($token !== null && $token !== '') {
            $secure = (bool) (config('session.secure') ?? app()->isProduction());
            $response->headers->set('X-Cart-Token', $token);
            $response->withCookie(cookie(
                name: 'cart_token',
                value: $token,
                minutes: 60 * 24 * 30,
                path: '/',
                domain: config('session.domain'),
                secure: $secure,
                httpOnly: true,
                raw: false,
                sameSite: 'lax',
            ));
        }

        return $response;
    }

    protected function makeOrderToken(int $orderId, int $ttlSeconds = 3600): string
    {
        $expires = time() + $ttlSeconds;
        $payload = $orderId.'.'.$expires;
        $signature = hash_hmac('sha256', $payload, (string) config('app.key'));

        return base64_encode($payload.'.'.$signature);
    }

    protected function verifyOrderToken(?string $token, int $orderId): bool
    {
        if (! is_string($token) || $token === '' || strlen($token) > 256) {
            return false;
        }

        $decoded = base64_decode($token, true);

        if (! is_string($decoded)) {
            return false;
        }

        $parts = explode('.', $decoded);

        if (count($parts) !== 3) {
            return false;
        }

        [$tokenOrderId, $expires, $signature] = $parts;

        if (! ctype_digit($tokenOrderId) || ! ctype_digit($expires)) {
            return false;
        }

        if ((int) $tokenOrderId !== $orderId || (int) $expires < time()) {
            return false;
        }

        $expected = hash_hmac('sha256', $tokenOrderId.'.'.$expires, (string) config('app.key'));

        return hash_equals($expected, $signature);
    }
}
