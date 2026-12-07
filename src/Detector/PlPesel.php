<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "pl-pesel": birth date with the century in the month (+80, +0, +20, +40, +60) and a 1,3,7,9 weighted mod-10 check. */
final class PlPesel extends AbstractDetector
{
    private const WEIGHTS = [1, 3, 7, 9, 1, 3, 7, 9, 1, 3];

    private const CENTURIES = [0 => 1900, 1 => 1900, 2 => 2000, 3 => 2000, 4 => 2100, 5 => 2100, 6 => 2200, 7 => 2200, 8 => 1800, 9 => 1800];

    private const MONTH_OFFSETS = [1900 => 0, 2000 => 20, 2100 => 40, 2200 => 60, 1800 => 80];

    public function id(): string
    {
        return 'pl-pesel';
    }

    public function pattern(): string
    {
        return '/\d{11}/';
    }

    public function minDigits(): int
    {
        return 11;
    }

    public function policy(): Policy
    {
        return Policy::UnlessReference;
    }

    public function keywords(): array
    {
        return ['pesel'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 11) {
            return false;
        }

        $month = $d[2] * 10 + $d[3];
        $century = self::CENTURIES[intdiv($month, 10)];
        $month -= self::MONTH_OFFSETS[$century];
        if (! Check::validBirthDate($century + $d[0] * 10 + $d[1], $month, $d[4] * 10 + $d[5])) {
            return false;
        }

        return (10 - Check::weightedSum($d, self::WEIGHTS) % 10) % 10 === $d[10];
    }
}
