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
use Illuminate\Support\Facades\Log;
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
        $accountLockKey = 'web_acct_lockout:'.hash('sha256', Str::lower($email));
        $maxAttempts = (int) config('auth.lockout_max_attempts', 5);
        $accountMaxAttempts = (int) config('auth.lockout_account_max_attempts', 10);
        $decaySeconds = (int) config('auth.lockout_decay_seconds', 900);

        if (RateLimiter::tooManyAttempts($lockKey, $maxAttempts) || RateLimiter::tooManyAttempts($accountLockKey, $accountMaxAttempts)) {
            $lockedUser = User::query()->where('email', $email)->first();
            $audit->record('web_login_locked', $lockedUser, null, ['email_hash' => hash('sha256', $email)], $lockedUser ? (int) $lockedUser->id : null);
            $this->notifyLockout($lockedUser, $request->ip(), 'web');

            return back()->withErrors(['email' => 'Too many login attempts. Please try again later.'])->onlyInput('email');
        }

        $guestToken = $request->cookie('cart_token');
        $user = User::query()->where('email', $email)->first();
        $passwordMatches = $user
            ? Hash::check($credentials['password'], (string) $user->password)
            : Hash::check($credentials['password'], '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

        if (! $user || ! $passwordMatches || ! $user->is_active) {
            $ipAttempts = RateLimiter::hit($lockKey, $decaySeconds);
            $acctAttempts = RateLimiter::hit($accountLockKey, $decaySeconds);
            $reason = ($user && ! $user->is_active) ? 'inactive' : 'invalid_credentials';
            $audit->record('web_login_failed', $user, null, ['email_hash' => hash('sha256', $email), 'reason' => $reason], $user ? (int) $user->id : null);

            if ($ipAttempts >= $maxAttempts || $acctAttempts >= $accountMaxAttempts) {
                $audit->record('web_login_locked', $user, null, ['email_hash' => hash('sha256', $email)], $user ? (int) $user->id : null);
                $this->notifyLockout($user, $request->ip(), 'web');
            }

            return back()->withErrors(['email' => 'Invalid credentials.'])->onlyInput('email');
        }

        RateLimiter::clear($lockKey);
        RateLimiter::clear($accountLockKey);

        if (Hash::needsRehash((string) $user->password)) {
            $user->forceFill(['password' => Hash::make($credentials['password'])])->save();
        }

        if ($user->hasTwoFactorEnabled()) {
            $intended = $request->session()->pull('url.intended');
            $request->session()->regenerate();
            $request->session()->put([
                'login.2fa.user_id' => $user->id,
                'login.2fa.remember' => $request->boolean('remember'),
                'login.2fa.intended' => is_string($intended) ? $intended : null,
                'login.2fa.expires_at' => time() + 300,
            ]);
            $audit->record('web_login_2fa_challenged', $user, null, ['channel' => 'web'], (int) $user->id);

            return redirect()->route('two-factor.challenge');
        }

        Auth::login($user, $request->boolean('remember'));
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

    private function notifyLockout(?User $user, ?string $ip, string $channel): void
    {
        if (! $user) {
            return;
        }

        Log::warning('Account temporarily locked out after repeated failed sign-in attempts.', [
            'user_id' => $user->id,
            'channel' => $channel,
            'ip' => $ip,
        ]);

        if ($user->hasRole('admin') || $user->hasRole('staff')) {
            $user->notifications()->create([
                'type' => 'admin_account_locked',
                'channel' => 'admin',
                'title' => 'Account lockout alert',
                'message' => 'Repeated failed sign-in attempts triggered a temporary lockout from '.$ip.'.',
                'data' => ['ip' => $ip, 'channel' => $channel, 'url' => route('admin.audit.index', ['tab' => 'logins'])],
            ]);
        }
    }
}
