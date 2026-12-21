<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Models\UserSession;
use App\Services\AuditLogger;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class WebAuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request, CartService $carts, AuditLogger $audit): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $email = strtolower(trim($credentials['email']));
        $lockKey = 'web_lockout:'.hash('sha256', Str::lower($email).'|'.(string) $request->ip());
        $maxAttempts = (int) config('auth.lockout_max_attempts', 5);
        $decaySeconds = (int) config('auth.lockout_decay_seconds', 900);

        if (RateLimiter::tooManyAttempts($lockKey, $maxAttempts)) {
            $audit->record('web_login_locked', null, null, ['email_hash' => hash('sha256', $email)]);

            return back()->withErrors(['email' => 'Too many login attempts. Please try again later.'])->onlyInput('email');
        }

        $guestToken = $request->cookie('cart_token');
        $user = User::query()->where('email', $email)->first();

        if ($user && data_get($user, 'is_active') === false) {
            RateLimiter::hit($lockKey, $decaySeconds);
            $audit->record('web_login_failed', $user, null, ['reason' => 'inactive'], (int) $user->id);

            return back()->withErrors(['email' => 'Invalid credentials.'])->onlyInput('email');
        }

        if (! Auth::attempt(['email' => $email, 'password' => $credentials['password']], $request->boolean('remember'))) {
            RateLimiter::hit($lockKey, $decaySeconds);
            $audit->record('web_login_failed', $user, null, ['email_hash' => hash('sha256', $email)], $user ? (int) $user->id : null);

            return back()->withErrors(['email' => 'Invalid credentials.'])->onlyInput('email');
        }

        RateLimiter::clear($lockKey);
        $request->session()->regenerate();

        $authenticated = $request->user();
        if ($authenticated) {
            $authenticated->forceFill(['last_login_at' => now()])->save();
            UserSession::query()->create([
                'user_id' => $authenticated->id,
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 1000),
                'session_id' => $request->session()->getId(),
                'last_activity_at' => now(),
            ]);
            $carts->mergeGuestCartIntoUser((int) $authenticated->id, is_string($guestToken) ? $guestToken : null);
            $audit->record('web_login', $authenticated, null, ['channel' => 'web'], (int) $authenticated->id);
        }

        if ($authenticated && ($authenticated->hasRole('admin') || $authenticated->hasRole('staff'))) {
            return redirect()->intended(route('admin.dashboard'));
        }

        return redirect()->intended(route('orders.index'));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request, CartService $carts, AuditLogger $audit): RedirectResponse
    {
        $passwordRule = Password::min(10)->mixedCase()->numbers();
        if (app()->isProduction() && config('auth.check_breached_passwords', false)) {
            $passwordRule = $passwordRule->uncompromised();
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'max:255', 'confirmed', $passwordRule],
        ]);

        $guestToken = $request->cookie('cart_token');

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

        Auth::login($user);
        $request->session()->regenerate();

        UserSession::query()->create([
            'user_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 1000),
            'session_id' => $request->session()->getId(),
            'last_activity_at' => now(),
        ]);

        $carts->mergeGuestCartIntoUser((int) $user->id, is_string($guestToken) ? $guestToken : null);
        $audit->record('web_register', $user, null, ['email' => $user->email], (int) $user->id);

        return redirect()->route('orders.index')->with('success', 'Your account is ready.');
    }

    public function destroy(Request $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $sessionId = $request->session()->getId();

        if ($user) {
            $user->tokens()->delete();
            UserSession::query()
                ->where('user_id', $user->id)
                ->where('session_id', $sessionId)
                ->whereNull('logged_out_at')
                ->update(['logged_out_at' => now()]);
            $audit->record('web_logout', $user, null, null, (int) $user->id);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
