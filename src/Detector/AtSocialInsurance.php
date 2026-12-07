<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "at-social-insurance": birth date (month 13-15 for unknown dates) and check digit (mod 11). */
final class AtSocialInsurance extends AbstractDetector
{
    // Weights 3, 7, 9 for the running number and 5, 8, 4, 2, 1, 6 for the date; the check digit itself weighs 0.
    // Source: https://www.parlament.gv.at/dokument/XXIII/AB/4690/fnameorig_136871.html
    private const WEIGHTS = [3, 7, 9, 0, 5, 8, 4, 2, 1, 6];

    public function id(): string
    {
        return 'at-social-insurance';
    }

    public function pattern(): string
    {
        return '/\d{4} ?\d{6}/';
    }

    public function minDigits(): int
    {
        return 10;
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
        return ['vsnr', 'sv-nr', 'sv-nummer', 'svnummer', 'e-card', 'ecard'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 10 || $d[0] === 0) {
            return false;
        }

        $day = $d[4] * 10 + $d[5];
        $month = $d[6] * 10 + $d[7];
        $yy = $d[8] * 10 + $d[9];
        if ($month >= 13 && $month <= 15) {
            if ($day < 1 || $day > 31) {
                return false;
            }
        } elseif (! Check::validBirthDate(1900 + $yy, $month, $day) && ! Check::validBirthDate(2000 + $yy, $month, $day)) {
            return false;
        }

        $check = Check::weightedSum($d, self::WEIGHTS) % 11;

        return $check !== 10 && $check === $d[3];
    }
}
