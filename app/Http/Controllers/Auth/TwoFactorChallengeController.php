<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserSession;
use App\Services\AuditLogger;
use App\Services\CartService;
use App\Services\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $pendingUserId = $request->session()->get('login.2fa.user_id');
        $expiresAt = (int) $request->session()->get('login.2fa.expires_at', 0);

        if (! $pendingUserId || $expiresAt < time()) {
            $this->clearChallenge($request);

            return redirect()->route('login')->withErrors(['email' => 'Your verification session expired. Please sign in again.']);
        }

        return view('auth.two-factor-challenge');
    }

    public function store(Request $request, TotpService $totp, CartService $carts, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:32'],
            'recovery_code' => ['nullable', 'string', 'max:32'],
        ]);

        $pendingUserId = $request->session()->get('login.2fa.user_id');
        $expiresAt = (int) $request->session()->get('login.2fa.expires_at', 0);
        $remember = (bool) $request->session()->get('login.2fa.remember', false);
        $intended = $request->session()->get('login.2fa.intended');

        if (! $pendingUserId || $expiresAt < time()) {
            $this->clearChallenge($request);

            return redirect()->route('login')->withErrors(['email' => 'Your verification session expired. Please sign in again.']);
        }

        /** @var User|null $user */
        $user = User::query()->find((int) $pendingUserId);

        if (! $user || ! $user->is_active || ! $user->hasTwoFactorEnabled()) {
            $this->clearChallenge($request);

            return redirect()->route('login')->withErrors(['email' => 'Invalid credentials.']);
        }

        $verified = false;
        $method = 'totp';

        if (! empty($data['recovery_code'])) {
            $method = 'recovery_code';
            $verified = $totp->consumeRecoveryCode($user, (string) $data['recovery_code']);
        } elseif (! empty($data['code'])) {
            $verified = $totp->verifyCode((string) $user->two_factor_secret, (string) $data['code'], 1, (int) $user->id);
        }

        if (! $verified) {
            $audit->record('web_2fa_failed', $user, null, ['method' => $method], (int) $user->id);

            return back()->withErrors(['code' => 'Invalid verification code.']);
        }

        $this->clearChallenge($request);
        Auth::login($user, $remember);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();
        UserSession::query()->create([
            'user_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 1000),
            'session_id' => $request->session()->getId(),
            'last_activity_at' => now(),
        ]);

        $guestToken = $request->cookie('cart_token');
        $carts->mergeGuestCartIntoUser((int) $user->id, is_string($guestToken) ? $guestToken : null);
        $audit->record('web_login_2fa_verified', $user, null, ['method' => $method], (int) $user->id);

        if (is_string($intended) && str_starts_with($intended, '/')) {
            return redirect($intended);
        }

        if ($user->hasRole('admin') || $user->hasRole('staff')) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('orders.index');
    }

    private function clearChallenge(Request $request): void
    {
        $request->session()->forget([
            'login.2fa.user_id',
            'login.2fa.remember',
            'login.2fa.intended',
            'login.2fa.expires_at',
        ]);
    }
}
