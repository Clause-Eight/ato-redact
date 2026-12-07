<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "pl-nip": ten digits, the first nine weighted 6,5,7,2,3,4,5,6,7 mod 11 give the tenth (10 is never issued). */
final class PlNip extends AbstractDetector
{
    // Source: https://www.oecd.org/tax/automatic-exchange/crs-implementation-and-assistance/tax-identification-numbers/Poland-TIN.pdf
    private const WEIGHTS = [6, 5, 7, 2, 3, 4, 5, 6, 7];

    public function id(): string
    {
        return 'pl-nip';
    }

    public function pattern(): string
    {
        return '/\d{3}-?\d{3}-?\d{2}-?\d{2}|\d{3}-\d{2}-\d{2}-\d{3}/';
    }

    public function minDigits(): int
    {
        return 10;
    }

    public function normalize(string $candidate): string
    {
        return Check::digitsOnly($candidate);
    }

    /** About 9 in 100 random ten-digit numbers pass the check, so an unlabelled one is more likely something else. */
    public function policy(): Policy
    {
        return Policy::WithKeyword;
    }

    public function keywords(): array
    {
        return ['nip', 'numer nip', 'nr nip', 'numer identyfikacji podatkowej'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 10 || $normalized === '0000000000') {
            return false;
        }

        $check = Check::weightedSum($d, self::WEIGHTS) % 11;

        return $check !== 10 && $check === $d[9];
    }
}
