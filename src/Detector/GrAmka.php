<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "gr-amka": DDMMYY birth date (1900s or 2000s) and a Luhn check digit. */
final class GrAmka extends AbstractDetector
{
    public function id(): string
    {
        return 'gr-amka';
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
        return ['αμκα', 'α.μ.κ.α.', 'amka'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 11) {
            return false;
        }

        [$day, $month, $yy] = [$d[0] * 10 + $d[1], $d[2] * 10 + $d[3], $d[4] * 10 + $d[5]];
        if (! Check::validBirthDate(1900 + $yy, $month, $day) && ! Check::validBirthDate(2000 + $yy, $month, $day)) {
            return false;
        }

        return Check::luhn($normalized);
    }
}
