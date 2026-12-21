<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;
use Throwable;

class AuditLogger
{
    private const REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'secret',
        'webhook_secret',
        'token',
        'api_key',
        'private_key',
        'authorization',
        'signature',
        'card',
        'card_number',
        'pan',
        'cvv',
        'cvc',
        'expiry',
        'expiration',
        'raw_body',
        'body',
    ];

    public function record(
        string $event,
        ?Model $auditable = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $userId = null,
    ): void {
        try {
            $actorId = $userId ?? (Auth::id() ? (int) Auth::id() : null);

            AuditLog::query()->create([
                'user_id' => $actorId,
                'event' => substr($event, 0, 120),
                'auditable_type' => $auditable ? $auditable::class : 'system',
                'auditable_id' => $auditable ? (int) $auditable->getKey() : 0,
                'old_values' => $oldValues !== null ? $this->redact($oldValues) : null,
                'new_values' => $newValues !== null ? $this->redact($newValues) : null,
                'ip_address' => Request::ip(),
                'user_agent' => substr((string) Request::userAgent(), 0, 1000),
                'url' => substr(Request::url(), 0, 1000),
            ]);
        } catch (Throwable $exception) {
            Log::warning('Audit log write failed.', [
                'event' => $event,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    public function redact(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            $normalizedKey = is_string($key) ? strtolower($key) : '';

            if ($normalizedKey !== '' && $this->shouldRedact($normalizedKey)) {
                $sanitized[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $sanitized[$key] = $this->redact($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }

    private function shouldRedact(string $key): bool
    {
        foreach (self::REDACTED_KEYS as $needle) {
            if ($key === $needle || str_contains($key, 'password') || str_contains($key, 'secret') || str_contains($key, 'token')) {
                return true;
            }
        }

        return false;
    }
}
