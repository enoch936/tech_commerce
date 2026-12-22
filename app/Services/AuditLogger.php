<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;
use Throwable;

class AuditLogger
{
    public const GENESIS_HASH = '0000000000000000000000000000000000000000000000000000000000000000';

    private const REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'secret',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'recovery_code',
        'recovery_codes',
        'totp_code',
        'otp',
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
            $payload = [
                'user_id' => $actorId,
                'event' => substr($event, 0, 120),
                'auditable_type' => $auditable ? $auditable::class : 'system',
                'auditable_id' => $auditable ? (int) $auditable->getKey() : 0,
                'old_values' => $oldValues !== null ? $this->redact($oldValues) : null,
                'new_values' => $newValues !== null ? $this->redact($newValues) : null,
                'ip_address' => Request::ip(),
                'user_agent' => substr((string) Request::userAgent(), 0, 1000),
                'url' => substr(Request::url(), 0, 1000),
            ];

            DB::transaction(function () use ($payload): void {
                $previous = AuditLog::query()
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->value('entry_hash');

                $prevHash = is_string($previous) && $previous !== '' ? $previous : self::GENESIS_HASH;
                $entryHash = $this->computeHash($prevHash, $payload);

                AuditLog::query()->create(array_merge($payload, [
                    'prev_hash' => $prevHash,
                    'entry_hash' => $entryHash,
                ]));
            });
        } catch (Throwable $exception) {
            Log::warning('Audit log write failed.', [
                'event' => $event,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Verifies the tamper-evident SHA-256 hash chain across all chained audit rows.
     *
     * @return array{valid: bool, checked: int, legacy_unhashed: int, broken_id: int|null, reason: string|null}
     */
    public function verifyChain(): array
    {
        $checked = 0;
        $legacyUnhashed = 0;
        $expectedPrev = self::GENESIS_HASH;

        $rows = AuditLog::query()->orderBy('id')->cursor();

        foreach ($rows as $row) {
            if ($row->entry_hash === null || $row->entry_hash === '') {
                $legacyUnhashed++;

                continue;
            }

            $storedPrev = (string) ($row->prev_hash ?? '');
            if (! hash_equals($expectedPrev, $storedPrev)) {
                return [
                    'valid' => false,
                    'checked' => $checked,
                    'legacy_unhashed' => $legacyUnhashed,
                    'broken_id' => (int) $row->id,
                    'reason' => 'Previous hash link mismatch.',
                ];
            }

            $payload = [
                'user_id' => $row->user_id !== null ? (int) $row->user_id : null,
                'event' => (string) $row->event,
                'auditable_type' => (string) $row->auditable_type,
                'auditable_id' => (int) $row->auditable_id,
                'old_values' => $row->old_values,
                'new_values' => $row->new_values,
                'ip_address' => $row->ip_address,
                'user_agent' => $row->user_agent,
                'url' => $row->url,
            ];

            $recomputed = $this->computeHash($storedPrev, $payload);

            if (! hash_equals($recomputed, (string) $row->entry_hash)) {
                return [
                    'valid' => false,
                    'checked' => $checked,
                    'legacy_unhashed' => $legacyUnhashed,
                    'broken_id' => (int) $row->id,
                    'reason' => 'Entry hash mismatch (record may have been altered).',
                ];
            }

            $expectedPrev = (string) $row->entry_hash;
            $checked++;
        }

        return [
            'valid' => true,
            'checked' => $checked,
            'legacy_unhashed' => $legacyUnhashed,
            'broken_id' => null,
            'reason' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function computeHash(string $prevHash, array $payload): string
    {
        $canonical = $this->canonicalize($payload);
        $encoded = json_encode($canonical, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return hash('sha256', $prevHash.'|'.($encoded === false ? '' : $encoded));
    }

    private function canonicalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $isAssoc = ! array_is_list($value);
        $normalized = [];

        foreach ($value as $key => $item) {
            $normalized[$key] = $this->canonicalize($item);
        }

        if ($isAssoc) {
            ksort($normalized);
        }

        return $normalized;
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
