<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserSession;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function showLinkRequestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $email = strtolower(trim($data['email']));
        Password::broker()->sendResetLink(['email' => $email]);

        $audit->record('password_reset_requested', null, null, ['email_hash' => hash('sha256', $email)]);

        return back()->with('status', 'If an account matches that email address, we have sent a password reset link.');
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(Request $request, AuditLogger $audit): RedirectResponse
    {
        $passwordRule = PasswordRule::min(10)->mixedCase()->numbers();
        if (app()->isProduction() && config('auth.check_breached_passwords', false)) {
            $passwordRule = $passwordRule->uncompromised();
        }

        $data = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255', 'confirmed', $passwordRule],
        ]);

        $status = Password::broker()->reset(
            [
                'token' => $data['token'],
                'email' => strtolower(trim($data['email'])),
                'password' => $data['password'],
                'password_confirmation' => $request->input('password_confirmation'),
            ],
            function (User $user, string $password) use ($audit): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                $user->tokens()->delete();
                UserSession::query()
                    ->where('user_id', $user->id)
                    ->whereNull('logged_out_at')
                    ->update(['logged_out_at' => now()]);

                $audit->record('password_reset_completed', $user, null, null, (int) $user->id);
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'That password reset link is invalid or has expired.']);
        }

        return redirect()->route('login')->with('status', 'Your password has been reset. Please sign in.');
    }
}
