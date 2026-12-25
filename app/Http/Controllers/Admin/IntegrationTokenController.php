<?php

namespace App\Http\Controllers\Admin;

use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Illuminate\View\View;

class IntegrationTokenController extends AdminController
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user?->hasRole('admin'), 403);

        $tokens = $user->tokens()
            ->where('name', 'like', 'integration:%')
            ->latest('created_at')
            ->get()
            ->map(function (PersonalAccessToken $token): array {
                $parts = explode(':', $token->name, 3);
                $abilities = (array) ($token->abilities ?? []);

                return [
                    'id' => (int) $token->id,
                    'platform' => (string) ($parts[1] ?? 'platform'),
                    'label' => (string) ($parts[2] ?? 'API token'),
                    'access' => in_array('catalog:write', $abilities, true) ? 'Read and write' : 'Read only',
                    'last_used_at' => $token->last_used_at,
                    'expires_at' => $token->expires_at,
                    'expired' => $token->expires_at?->isPast() ?? false,
                    'created_at' => $token->created_at,
                ];
            });

        return view('admin.api-tokens.index', compact('tokens'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->hasRole('admin'), 403);

        $data = $request->validate([
            'platform' => ['required', 'string', 'min:2', 'max:80', 'regex:/^[A-Za-z0-9][A-Za-z0-9 ._-]*$/'],
            'label' => ['required', 'string', 'min:2', 'max:80'],
            'access_level' => ['required', 'in:read,read_write'],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ]);

        $platform = str($data['platform'])->slug()->limit(60, '')->toString();
        $label = trim($data['label']);
        $abilities = $data['access_level'] === 'read_write'
            ? ['catalog:read', 'catalog:write']
            : ['catalog:read'];
        $expiresAt = filled($data['expires_at'])
            ? CarbonImmutable::parse($data['expires_at'])->endOfDay()
            : null;

        $created = $user->createToken(
            "integration:{$platform}:{$label}",
            $abilities,
            $expiresAt,
        );

        $this->audit('integration_token_created', $created->accessToken, null, [
            'platform' => $platform,
            'label' => $label,
            'abilities' => $abilities,
            'expires_at' => $expiresAt?->toIso8601String(),
        ]);

        return redirect()->route('admin.api-tokens.index')->with('generatedToken', $created->plainTextToken);
    }

    public function destroy(Request $request, int $token): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->hasRole('admin'), 403);

        $personalAccessToken = $user->tokens()
            ->where('name', 'like', 'integration:%')
            ->whereKey($token)
            ->firstOrFail();

        $this->audit('integration_token_revoked', $personalAccessToken, [
            'name' => $personalAccessToken->name,
            'abilities' => $personalAccessToken->abilities,
        ], null);
        $personalAccessToken->delete();

        return redirect()->route('admin.api-tokens.index')->with('success', 'API token revoked.');
    }
}
