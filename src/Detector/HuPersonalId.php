<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "hu-personal-id": sex and century digit, birth date and mod-11 check digit. */
final class HuPersonalId extends AbstractDetector
{
    public function id(): string
    {
        return 'hu-personal-id';
    }

    public function pattern(): string
    {
        return '/[1-8][ -]?\d{6}[ -]?\d{4}/';
    }

    public function minDigits(): int
    {
        return 11;
    }

    public function normalize(string $candidate): string
    {
        return Check::digitsOnly($candidate);
    }

    public function policy(): Policy
    {
        return Policy::UnlessReference;
    }

    public function keywords(): array
    {
        return ['személyi azonosító', 'szemelyi azonosito', 'személyi szám', 'szemelyi szam', 'személyi azonosító jel', 'szig'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 11) {
            return false;
        }

        $year = match ($d[0]) {
            1, 2, 5, 6 => 1900,
            3, 4 => 2000,
            7, 8 => 1800,
            default => null,
        };
        if ($year === null) {
            return false;
        }

        $year += $d[1] * 10 + $d[2];
        if (! Check::validBirthDate($year, $d[3] * 10 + $d[4], $d[5] * 10 + $d[6])) {
            return false;
        }

        // Weighted by position (1 to 10) before 1997, 10 down to 1 from 1997 (Act LXVI of 1992, annex;
        // https://hu.wikipedia.org/wiki/Személyi_azonosító).
        $weights = $year >= 1997 ? [10, 9, 8, 7, 6, 5, 4, 3, 2, 1] : [1, 2, 3, 4, 5, 6, 7, 8, 9, 10];

        return Check::weightedSum($d, $weights) % 11 === $d[10];
    }
}
