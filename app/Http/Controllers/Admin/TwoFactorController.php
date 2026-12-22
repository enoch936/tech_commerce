<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\ConfirmTwoFactorRequest;
use App\Models\User;
use App\Services\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class TwoFactorController extends AdminController
{
    public function index(Request $request, TotpService $totp): View
    {
        /** @var User $user */
        $user = $request->user();
        $enabled = $user->hasTwoFactorEnabled();
        $pendingSecret = $request->session()->get('2fa.pending_secret');
        $provisioningUri = null;

        if (! $enabled && is_string($pendingSecret) && $pendingSecret !== '') {
            $provisioningUri = $totp->provisioningUri($pendingSecret, $user->email);
        }

        return view('admin.security.two-factor', [
            'user' => $user,
            'enabled' => $enabled,
            'pendingSecret' => ! $enabled && is_string($pendingSecret) ? $pendingSecret : null,
            'provisioningUri' => $provisioningUri,
            'recoveryCodesRemaining' => is_array($user->two_factor_recovery_codes) ? count($user->two_factor_recovery_codes) : 0,
            'freshRecoveryCodes' => $request->session()->get('2fa.fresh_recovery_codes'),
        ]);
    }

    public function enable(Request $request, TotpService $totp): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return back()->with('status', 'Two-factor authentication is already enabled.');
        }

        $secret = $totp->generateSecret();
        $request->session()->put('2fa.pending_secret', $secret);
        $this->audit('two_factor_enrollment_started', $user);

        return redirect()->route('admin.two-factor.index')
            ->with('status', 'Scan or enter the secret key in your authenticator app, then confirm with a 6-digit code.');
    }

    public function confirm(ConfirmTwoFactorRequest $request, TotpService $totp): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $pendingSecret = $request->session()->get('2fa.pending_secret');

        if (! is_string($pendingSecret) || $pendingSecret === '') {
            return redirect()->route('admin.two-factor.index')
                ->withErrors(['code' => 'Start setup first to generate a secret key.']);
        }

        $code = (string) $request->validated('code');

        if (! $totp->verifyCode($pendingSecret, $code, 1, (int) $user->id)) {
            $this->audit('two_factor_confirm_failed', $user);

            return back()->withErrors(['code' => 'That verification code is invalid or already used.']);
        }

        $codes = $totp->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_secret' => $pendingSecret,
            'two_factor_recovery_codes' => $codes['hashed'],
            'two_factor_confirmed_at' => now(),
        ])->save();

        $request->session()->forget('2fa.pending_secret');
        $request->session()->flash('2fa.fresh_recovery_codes', $codes['plain']);
        $this->audit('two_factor_enabled', $user);

        return redirect()->route('admin.two-factor.index')
            ->with('success', 'Two-factor authentication is now enabled. Save your recovery codes somewhere safe.');
    }

    public function regenerateRecoveryCodes(Request $request, TotpService $totp): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->hasTwoFactorEnabled()) {
            return back()->withErrors(['recovery' => 'Enable two-factor authentication first.']);
        }

        $codes = $totp->generateRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => $codes['hashed']])->save();

        $request->session()->flash('2fa.fresh_recovery_codes', $codes['plain']);
        $this->audit('two_factor_recovery_codes_regenerated', $user);

        return redirect()->route('admin.two-factor.index')
            ->with('success', 'New recovery codes generated. Previous codes are now invalid.');
    }

    public function disable(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! Hash::check((string) $request->input('current_password', ''), (string) $user->password)) {
            // Allow password confirmation flow or direct current password verification.
            $confirmedAt = (int) $request->session()->get('auth.password_confirmed_at', 0);
            $timeout = (int) config('auth.password_timeout', 900);
            if ($confirmedAt <= 0 || (time() - $confirmedAt) > $timeout) {
                return back()->withErrors(['current_password' => 'Confirm your password to disable two-factor authentication.']);
            }
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        $request->session()->forget('2fa.pending_secret');
        $this->audit('two_factor_disabled', $user);

        return redirect()->route('admin.two-factor.index')
            ->with('success', 'Two-factor authentication has been disabled.');
    }
}
