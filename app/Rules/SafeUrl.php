<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class SafeUrl implements ValidationRule
{
    public function __construct(
        private readonly bool $allowRelative = true,
        private readonly bool $requireHttpsInProduction = false,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! is_string($value)) {
            $fail("The {$attribute} must be a valid URL.");

            return;
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            return;
        }

        if (preg_match('/[\x00-\x1F\x7F]/', $trimmed) === 1) {
            $fail("The {$attribute} contains invalid control characters.");

            return;
        }

        if ($this->allowRelative) {
            if (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//')) {
                return;
            }

            if (str_starts_with($trimmed, '#')) {
                return;
            }
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            $fail("The {$attribute} must be a valid http or https URL.");

            return;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
        $allowed = ($this->requireHttpsInProduction && app()->isProduction())
            ? ['https']
            : ['http', 'https'];

        if (! in_array($scheme, $allowed, true)) {
            $fail("The {$attribute} must use an allowed URL scheme.");
        }
    }
}
