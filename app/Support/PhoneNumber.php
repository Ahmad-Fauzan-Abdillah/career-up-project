<?php

namespace App\Support;

class PhoneNumber
{
    public const VALIDATION_PATTERN = '/^8[1-9][0-9]{7,10}$/';

    public static function national(mixed $value): string
    {
        if (! is_string($value) && ! is_int($value)) {
            return '';
        }

        $digits = preg_replace('/\D+/', '', (string) $value) ?? '';

        if (str_starts_with($digits, '62')) {
            return substr($digits, 2);
        }

        return ltrim($digits, '0');
    }

    public static function normalize(mixed $value): ?string
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        $national = self::national($value);

        return $national === '' ? null : '62'.$national;
    }

    public static function display(mixed $value): string
    {
        $national = self::national($value);

        if ($national === '') {
            return '';
        }

        $groups = [
            substr($national, 0, 3),
            substr($national, 3, 4),
            substr($national, 7),
        ];

        return '+62 '.implode('-', array_filter($groups, fn (string $group): bool => $group !== ''));
    }
}
