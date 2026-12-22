<?php

namespace App\Support;

final class CsvSanitizer
{
    /** @var list<string> */
    private const FORMULA_PREFIXES = ['=', '+', '-', '@', "\t", "\r"];

    /**
     * Neutralises spreadsheet formula injection (OWASP CSV Injection).
     */
    public static function cell(mixed $value): string
    {
        if ($value === null || $value === false) {
            return '';
        }

        if ($value === true) {
            return '1';
        }

        $text = (string) $value;

        if ($text === '') {
            return '';
        }

        $trimmed = ltrim($text, " \t\r\n");

        if (
            in_array($text[0], self::FORMULA_PREFIXES, true)
            || ($trimmed !== '' && in_array($trimmed[0], self::FORMULA_PREFIXES, true))
        ) {
            return "'".$text;
        }

        return $text;
    }

    /**
     * @param  array<int, mixed>  $values
     * @return list<string>
     */
    public static function row(array $values): array
    {
        return array_values(array_map(self::cell(...), $values));
    }
}
