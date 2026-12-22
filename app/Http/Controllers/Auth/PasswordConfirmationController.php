<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PasswordConfirmationController extends Controller
{
    public function show(): View
    {
        return view('auth.confirm-password');
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'max:255'],
        ]);

        $user = $request->user();

        if (! $user || ! Hash::check($data['password'], (string) $user->password)) {
            $audit->record('password_confirm_failed', $user, null, null, $user ? (int) $user->id : null);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'The provided password is incorrect.'], 422);
            }

            return back()->withErrors(['password' => 'The provided password is incorrect.']);
        }

        $request->session()->put('auth.password_confirmed_at', time());
        $audit->record('password_confirmed', $user, null, null, (int) $user->id);

        if ($request->expectsJson()) {
            return response()->json(['confirmed' => true]);
        }

        return redirect()->intended(route('admin.dashboard'));
    }
}
