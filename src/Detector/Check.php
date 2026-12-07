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

    /** ISO 7064 MOD 11,10: whether the last digit is the check digit of the others. */
    public static function iso7064Mod1110(?array $digits): bool
    {
        if ($digits === null || \count($digits) < 2) {
            return false;
        }

        $product = 10;
        foreach (\array_slice($digits, 0, -1) as $x) {
            $sum = ($x + $product) % 10;
            $product = ($sum === 0 ? 10 : $sum) * 2 % 11;
        }
        $check = 11 - $product;

        return ($check === 10 ? 0 : $check) === $digits[\count($digits) - 1];
    }

    /** ICAO 9303 check digit: weights 7, 3, 1; letters count 10 to 35, anything else 0. */
    public static function icaoCheckDigit(string $s): int
    {
        $weights = [7, 3, 1];
        $sum = 0;
        for ($i = 0, $n = \strlen($s); $i < $n; ++$i) {
            $c = $s[$i];
            $sum += $weights[$i % 3] * match (true) {
                $c >= '0' && $c <= '9' => (int) $c,
                $c >= 'A' && $c <= 'Z' => \ord($c) - 55,
                default => 0,
            };
        }

        return $sum % 10;
    }

    /**
     * Estonian and Lithuanian personal code check digit: mod 11 with weights 1-9,1, else 3-9,1,2,3, else 0
     * (EVS 585:2007, https://et.wikipedia.org/wiki/Isikukood).
     *
     * @param list<int> $digits
     */
    public static function balticCheckDigit(array $digits): int
    {
        foreach ([[1, 2, 3, 4, 5, 6, 7, 8, 9, 1], [3, 4, 5, 6, 7, 8, 9, 1, 2, 3]] as $weights) {
            $r = self::weightedSum($digits, $weights) % 11;
            if ($r !== 10) {
                return $r;
            }
        }

        return 0;
    }
}
