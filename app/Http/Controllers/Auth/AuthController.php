<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends ApiController
{
    public function register(RegisterRequest $request, CartService $carts, AuditLogger $audit): JsonResponse
    {
        $data = $request->validated();
        $user = User::query()->create([
            'name' => $data['name'],
            'email' => strtolower(trim($data['email'])),
            'password' => Hash::make($data['password']),
            'is_active' => true,
        ]);

        $customerRole = Role::query()->where('slug', 'customer')->first();
        if ($customerRole) {
            $user->roles()->syncWithoutDetaching([$customerRole->id]);
        }

        $carts->mergeGuestCartIntoUser((int) $user->id, $this->guestToken($request));
        $audit->record('auth_register', $user, null, ['email' => $user->email], (int) $user->id);

        return response()->json([
            'user' => $this->userData($user),
            'token' => $user->createToken('api')->plainTextToken,
            'token_type' => 'Bearer',
        ], 201);
    }

    public function login(LoginRequest $request, CartService $carts, AuditLogger $audit): JsonResponse
    {
        $credentials = $request->validated();
        $email = strtolower(trim($credentials['email']));
        $lockKey = $this->lockoutKey($email, (string) $request->ip());
        $maxAttempts = (int) config('auth.lockout_max_attempts', 5);
        $decaySeconds = (int) config('auth.lockout_decay_seconds', 900);

        if (RateLimiter::tooManyAttempts($lockKey, $maxAttempts)) {
            $audit->record('auth_login_locked', null, null, ['email_hash' => hash('sha256', $email)]);

            return response()->json(['message' => 'Too many login attempts. Please try again later.'], 429);
        }

        $user = User::query()->where('email', $email)->first();

        if (! $user || ! Hash::check($credentials['password'], (string) data_get($user, 'password', '')) || data_get($user, 'is_active') === false) {
            RateLimiter::hit($lockKey, $decaySeconds);
            $audit->record('auth_login_failed', $user, null, ['email_hash' => hash('sha256', $email)], $user ? (int) $user->id : null);

            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        RateLimiter::clear($lockKey);

        if (Hash::needsRehash((string) data_get($user, 'password', ''))) {
            $user->forceFill(['password' => Hash::make($credentials['password'])])->save();
        }

        $user->forceFill(['last_login_at' => now()])->save();
        $carts->mergeGuestCartIntoUser((int) $user->id, $this->guestToken($request));
        $audit->record('auth_login', $user, null, ['channel' => 'api'], (int) $user->id);

        return response()->json([
            'user' => $this->userData($user),
            'token' => $user->createToken('api')->plainTextToken,
            'token_type' => 'Bearer',
        ]);
    }

    public function refresh(Request $request, AuditLogger $audit): JsonResponse
    {
        $user = $request->user();
        $user->currentAccessToken()->delete();
        $audit->record('auth_token_rotated', $user, null, null, (int) $user->id);

        return response()->json([
            'user' => $this->userData($user),
            'token' => $user->createToken('api')->plainTextToken,
            'token_type' => 'Bearer',
        ]);
    }

    public function logout(Request $request, AuditLogger $audit): JsonResponse
    {
        $user = $request->user();

        if ($user) {
            // Section 0.5: logout revokes every token issued to this account.
            $user->tokens()->delete();
            $audit->record('auth_logout_all_tokens', $user, null, null, (int) $user->id);
        }

        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->userData($request->user())]);
    }

    private function lockoutKey(string $email, string $ip): string
    {
        return 'auth_lockout:'.hash('sha256', Str::lower($email).'|'.$ip);
    }

    private function userData(User $user): array
    {
        return [
            'id' => (int) data_get($user, 'id', 0),
            'name' => data_get($user, 'name'),
            'email' => data_get($user, 'email'),
            'roles' => $user->roles()->pluck('name')->values()->all(),
        ];
    }
}
