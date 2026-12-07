<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "se-personnummer": birth date (day +60 for coordination numbers), birth number 001-999 and a Luhn check over ten digits. */
final class SePersonnummer extends AbstractDetector
{
    // Source: Skatteverket SKV 704 "Personnummer", https://docs.swedenconnect.se/technical-framework/mirror/skv/skv704-8.pdf,
    // and https://skatteverket.se/samordningsnummer

    public function id(): string
    {
        return 'se-personnummer';
    }

    public function pattern(): string
    {
        return '/(?:\d{2})?\d{6}[-+]?\d{4}/';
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
        return ['personnummer', 'personnr', 'samordningsnummer'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 10 && \count($d) !== 12) {
            return false;
        }

        $centuries = [1900, 2000];
        if (\count($d) === 12) {
            $c = $d[0] * 10 + $d[1];
            if ($c < 18 || $c > 20) {
                return false;
            }
            $centuries = [$c * 100];
            $d = \array_slice($d, 2);
        }

        $yy = $d[0] * 10 + $d[1];
        $month = $d[2] * 10 + $d[3];
        $day = $d[4] * 10 + $d[5];
        if ($day > 60) {
            $day -= 60;
        }

        $dated = false;
        foreach ($centuries as $c) {
            $dated = $dated || Check::validBirthDate($c + $yy, $month, $day);
        }
        if (! $dated || $d[6] * 100 + $d[7] * 10 + $d[8] === 0) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 9; ++$i) {
            $p = $d[$i] * (2 - $i % 2);
            $sum += intdiv($p, 10) + $p % 10;
        }

        return (10 - $sum % 10) % 10 === $d[9];
    }
}
