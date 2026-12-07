<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "pl-nrb": 26 digits that form a valid IBAN (mod 97) once prefixed with PL. */
final class PlNrb extends AbstractDetector
{
    public function id(): string
    {
        return 'pl-nrb';
    }

    public function pattern(): string
    {
        return '/\d{2}(?: ?\d{4}){6}/';
    }

    public function minDigits(): int
    {
        return 26;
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
        return ['nrb', 'numer rachunku', 'nr rachunku', 'rachunek bankowy', 'numer konta', 'nr konta'];
    }

    public function valid(string $normalized): bool
    {
        if (\strlen($normalized) !== 26 || ! ctype_digit($normalized)) {
            return false;
        }

        // PL is 25 21 in the IBAN letter values.
        $rearranged = substr($normalized, 2).'2521'.substr($normalized, 0, 2);
        $remainder = 0;
        for ($i = 0, $n = \strlen($rearranged); $i < $n; ++$i) {
            $remainder = ($remainder * 10 + (int) $rearranged[$i]) % 97;
        }

        return $remainder === 1;
    }
}
