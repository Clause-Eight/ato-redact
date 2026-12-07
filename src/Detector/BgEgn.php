<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "bg-egn": birth date (months +20 for the 1800s, +40 for the 2000s) and check digit (mod 11). */
final class BgEgn extends AbstractDetector
{
    private const WEIGHTS = [2, 4, 8, 5, 10, 9, 7, 3, 6];

    public function id(): string
    {
        return 'bg-egn';
    }

    public function pattern(): string
    {
        return '/\d{10}/';
    }

    public function minDigits(): int
    {
        return 10;
    }

    public function policy(): Policy
    {
        return Policy::UnlessReference;
    }

    public function keywords(): array
    {
        return ['egn', 'егн', 'personal_number', 'personalnumber', 'national_id', 'nationalid'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 10) {
            return false;
        }

        $year = $d[0] * 10 + $d[1];
        $month = $d[2] * 10 + $d[3];
        [$year, $month] = match (true) {
            $month >= 41 && $month <= 52 => [2000 + $year, $month - 40],
            $month >= 21 && $month <= 32 => [1800 + $year, $month - 20],
            default => [1900 + $year, $month],
        };

        if (! Check::validBirthDate($year, $month, $d[4] * 10 + $d[5])) {
            return false;
        }

        $check = Check::weightedSum($d, self::WEIGHTS) % 11;

        return ($check === 10 ? 0 : $check) === $d[9];
    }
}
