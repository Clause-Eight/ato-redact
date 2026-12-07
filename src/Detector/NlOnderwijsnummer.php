<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "nl-onderwijsnummer": nine digits starting with 10 whose elfproef sum leaves 5 mod 11. */
final class NlOnderwijsnummer extends AbstractDetector
{
    public function id(): string
    {
        return 'nl-onderwijsnummer';
    }

    public function pattern(): string
    {
        return '/10\d{7}/';
    }

    public function minDigits(): int
    {
        return 9;
    }

    public function policy(): Policy
    {
        return Policy::UnlessReference;
    }

    public function keywords(): array
    {
        return ['onderwijsnummer', 'onderwijs nummer', 'onderwijs_nummer', 'leerlingnummer'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 9 || $d[0] !== 1 || $d[1] !== 0) {
            return false;
        }

        $sum = Check::weightedSum($d, [9, 8, 7, 6, 5, 4, 3, 2]) - $d[8];

        return ($sum % 11 + 11) % 11 === 5;
    }
}
