<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/**
 * Check-digit and date helpers for detectors.
 *
 * @api
 */
final class Check
{
    public static function digitsOnly(string $s): string
    {
        return preg_replace('/\D+/', '', $s);
    }

    /** @return list<int>|null */
    public static function digits(string $s): ?array
    {
        if ($s === '' || ! ctype_digit($s)) {
            return null;
        }

        return array_map('intval', str_split($s));
    }

    public static function validBirthDate(int $year, int $month, int $day): bool
    {
        if (! checkdate($month, $day, $year)) {
            return false;
        }

        return $year * 10000 + $month * 100 + $day <= self::today();
    }

    /** Today as YYYYMMDD, refreshed once a minute for long-running workers. */
    public static function today(): int
    {
        static $today = 0, $until = 0;

        if (time() >= $until) {
            $today = (int) date('Ymd');
            $until = time() + 60;
        }

        return $today;
    }

    public static function luhn(string $digits): bool
    {
        $sum = 0;
        $double = false;
        for ($i = \strlen($digits) - 1; $i >= 0; --$i) {
            $d = (int) $digits[$i];
            if ($double) {
                $d *= 2;
                if ($d > 9) {
                    $d -= 9;
                }
            }
            $sum += $d;
            $double = ! $double;
        }

        return $sum % 10 === 0;
    }

    /** @param list<int> $weights */
    public static function weightedSum(array $digits, array $weights): int
    {
        $sum = 0;
        foreach ($weights as $i => $w) {
            $sum += $digits[$i] * $w;
        }

        return $sum;
    }
}
