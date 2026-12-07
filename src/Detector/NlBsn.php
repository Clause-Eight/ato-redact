<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "nl-bsn": nine digits passing the elfproef (9..2 weights, last digit -1, sum divisible by 11). */
final class NlBsn extends AbstractDetector
{
    public function id(): string
    {
        return 'nl-bsn';
    }

    public function pattern(): string
    {
        return '/\d{9}|\d{4}\.\d{2}\.\d{3}/';
    }

    public function minDigits(): int
    {
        return 9;
    }

    public function normalize(string $candidate): string
    {
        return Check::digitsOnly($candidate);
    }

    /** About 10 in 100 random nine-digit numbers pass the check, so an unlabelled one is more likely something else. */
    public function policy(): Policy
    {
        return Policy::WithKeyword;
    }

    public function keywords(): array
    {
        return ['bsn', 'burgerservicenummer', 'sofinummer', 'sofi-nummer'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 9 || $normalized === '000000000') {
            return false;
        }

        // RvIG, Logisch Ontwerp BSN 2025.Q4, II.2.3,
        // https://rvig.nl/sites/default/files/2025-11/Logisch%20Ontwerp%20BSN%202025.Q4.pdf
        return (Check::weightedSum($d, [9, 8, 7, 6, 5, 4, 3, 2]) - $d[8]) % 11 === 0;
    }
}
