<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "hu-taj": nine digits, weights 3 and 7, mod 10. One in ten numbers passes, so it needs a keyword. */
final class HuTaj extends AbstractDetector
{
    public function id(): string
    {
        return 'hu-taj';
    }

    public function pattern(): string
    {
        return '/\d{3}[ -]?\d{3}[ -]?\d{3}/';
    }

    public function minDigits(): int
    {
        return 9;
    }

    public function normalize(string $candidate): string
    {
        return Check::digitsOnly($candidate);
    }

    public function policy(): Policy
    {
        return Policy::WithKeyword;
    }

    public function keywords(): array
    {
        return ['taj', 'társadalombiztosítási', 'tarsadalombiztositasi', 'social_security', 'socialsecurity', 'health_insurance'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 9) {
            return false;
        }

        return Check::weightedSum($d, [3, 7, 3, 7, 3, 7, 3, 7]) % 10 === $d[8];
    }
}
