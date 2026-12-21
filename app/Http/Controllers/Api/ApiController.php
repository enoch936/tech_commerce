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
        $token = $request->header('X-Cart-Token') ?: $request->cookie('cart_token');

        return is_string($token) && $token !== '' ? $token : null;
    }

    protected function userId(Request $request): ?int
    {
        $user = $request->user() ?: Auth::guard('sanctum')->user();

        return $user ? (int) data_get($user, 'id', 0) : null;
    }

    protected function withCartToken(JsonResponse $response, ?string $token): JsonResponse
    {
        if ($token !== null && $token !== '') {
            $response->headers->set('X-Cart-Token', $token);
            $response->withCookie(cookie('cart_token', $token, 60 * 24 * 30, null, null, false, false));
        }

        return $response;
    }
}