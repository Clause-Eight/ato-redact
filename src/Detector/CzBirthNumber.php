<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "cz-birth-number": birth date (month +50, +20 or +70) and, for ten digits, divisibility by 11. */
final class CzBirthNumber extends AbstractDetector
{
    public function id(): string
    {
        return 'cz-birth-number';
    }

    public function pattern(): string
    {
        return '/\d{6}\/?\d{3,4}/';
    }

    public function minDigits(): int
    {
        return 9;
    }

    public function normalize(string $candidate): string
    {
        return Check::digitsOnly($candidate);
    }

    /** About 7 in 100 random nine-digit numbers pass the check, so an unlabelled one is more likely something else. */
    public function policy(): Policy
    {
        return Policy::WithKeyword;
    }

    public function keywords(): array
    {
        return ['rodné číslo', 'rodne cislo', 'rodne_cislo', 'rodnecislo', 'birth_number', 'birthnumber', 'rč'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        $n = $d === null ? 0 : \count($d);
        if ($n !== 9 && $n !== 10) {
            return false;
        }

        $yy = $d[0] * 10 + $d[1];
        $month = $d[2] * 10 + $d[3];
        $day = $d[4] * 10 + $d[5];
        $month -= match (true) {
            $month > 70 => 70,
            $month > 50 => 50,
            $month > 20 => 20,
            default => 0,
        };

        // Nine-digit numbers predate 1954; ten-digit numbers below 54 are from the 2000s.
        $year = 1900 + $yy;
        if ($n === 9) {
            if ($yy >= 54) {
                return false;
            }
        } elseif ($yy < 54) {
            $year = 2000 + $yy;
        }

        if (! Check::validBirthDate($year, $month, $day)) {
            return false;
        }
        if ($n === 9) {
            return true;
        }

        $number = (int) $normalized;

        return $number % 11 === 0 || intdiv($number, 10) % 11 === 10 && $d[9] === 0;
    }
}
