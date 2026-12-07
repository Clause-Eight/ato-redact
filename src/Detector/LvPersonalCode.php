<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "lv-personal-code": birth date DDMMYY, century digit and the check digit (1101 - weighted sum) mod 11. */
final class LvPersonalCode extends AbstractDetector
{
    // https://laacz.lv/2006/11/25/pk-parbaudes-algoritms (no official publication was found).
    private const WEIGHTS = [1, 6, 3, 7, 9, 10, 5, 8, 4, 2];

    public function id(): string
    {
        return 'lv-personal-code';
    }

    public function pattern(): string
    {
        return '/\d{6}-?\d{5}/';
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
        return ['personas kods', 'personas kodu', 'personas koda', 'personaskods'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 11 || $d[6] > 2) {
            return false;
        }

        if (! Check::validBirthDate(1800 + $d[6] * 100 + $d[4] * 10 + $d[5], $d[2] * 10 + $d[3], $d[0] * 10 + $d[1])) {
            return false;
        }

        $c = (1101 - Check::weightedSum($d, self::WEIGHTS)) % 11;

        return $c < 10 && $c === $d[10];
    }
}
