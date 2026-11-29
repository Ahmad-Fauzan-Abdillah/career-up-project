<?php

namespace App\Support;

class EmailHelper
{
    /**
     * Common email provider domains used for typo suggestion.
     *
     * @var list<string>
     */
    public const POPULAR_DOMAINS = [
        'gmail.com',
        'yahoo.com',
        'yahoo.co.id',
        'hotmail.com',
        'outlook.com',
        'icloud.com',
        'live.com',
        'ymail.com',
        'proton.me',
        'protonmail.com',
    ];

    /**
     * Mask an email address for safe display on verification pages.
     */
    public static function mask(string $email): string
    {
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) {
            return $email;
        }

        [$local, $domain] = $parts;
        $length = mb_strlen($local);

        if ($length <= 1) {
            return $local.'***@'.$domain;
        }

        if ($length === 2) {
            return mb_substr($local, 0, 1).'***@'.$domain;
        }

        return mb_substr($local, 0, 2).'***@'.$domain;
    }

    /**
     * Suggest a corrected email address when the domain is within edit distance 1 of a popular domain.
     */
    public static function suggestEmail(?string $email): ?string
    {
        if (! is_string($email)) {
            return null;
        }

        $normalized = strtolower(trim($email));
        if ($normalized === '' || substr_count($normalized, '@') !== 1) {
            return null;
        }

        [$local, $domain] = explode('@', $normalized, 2);
        if ($local === '' || $domain === '') {
            return null;
        }

        if (in_array($domain, self::POPULAR_DOMAINS, true)) {
            return null;
        }

        foreach (self::POPULAR_DOMAINS as $popularDomain) {
            if (self::damerauLevenshtein($domain, $popularDomain) <= 1) {
                return "{$local}@{$popularDomain}";
            }
        }

        return null;
    }

    /**
     * Compute Optimal String Alignment (Damerau-Levenshtein) distance between two ASCII/UTF-8 strings.
     */
    private static function damerauLevenshtein(string $source, string $target): int
    {
        $sourceLength = strlen($source);
        $targetLength = strlen($target);

        if ($sourceLength === 0) {
            return $targetLength;
        }

        if ($targetLength === 0) {
            return $sourceLength;
        }

        $matrix = [];
        for ($i = 0; $i <= $sourceLength; $i++) {
            $matrix[$i][0] = $i;
        }
        for ($j = 0; $j <= $targetLength; $j++) {
            $matrix[0][$j] = $j;
        }

        for ($i = 1; $i <= $sourceLength; $i++) {
            for ($j = 1; $j <= $targetLength; $j++) {
                $cost = $source[$i - 1] === $target[$j - 1] ? 0 : 1;

                $matrix[$i][$j] = min(
                    $matrix[$i - 1][$j] + 1,
                    $matrix[$i][$j - 1] + 1,
                    $matrix[$i - 1][$j - 1] + $cost,
                );

                if (
                    $i > 1
                    && $j > 1
                    && $source[$i - 1] === $target[$j - 2]
                    && $source[$i - 2] === $target[$j - 1]
                ) {
                    $matrix[$i][$j] = min($matrix[$i][$j], $matrix[$i - 2][$j - 2] + $cost);
                }
            }
        }

        return $matrix[$sourceLength][$targetLength];
    }
}
