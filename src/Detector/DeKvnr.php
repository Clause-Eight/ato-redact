<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "de-kvnr": capital letter (as 01-26), eight digits and a Luhn-style check digit (weights 1, 2). */
final class DeKvnr extends AbstractDetector
{
    public function id(): string
    {
        return 'de-kvnr';
    }

    public function pattern(): string
    {
        return '/[A-Z]\d{9}/';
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
        return ['krankenversichertennummer', 'versichertennummer', 'versicherten-nr', 'versichertennr', 'kvnr', 'kv-nr', 'krankenversicherungsnummer'];
    }

    public function valid(string $normalized): bool
    {
        if (\strlen($normalized) !== 10 || $normalized[0] < 'A' || $normalized[0] > 'Z') {
            return false;
        }

        $d = Check::digits(substr($normalized, 1));
        if ($d === null) {
            return false;
        }

        // Source: https://de.wikipedia.org/wiki/Krankenversichertennummer (the check digit, with a worked example).
        $letter = \ord($normalized[0]) - \ord('A') + 1;
        $digits = [intdiv($letter, 10), $letter % 10, ...\array_slice($d, 0, 8)];
        $sum = 0;
        foreach ($digits as $i => $x) {
            $p = $x * (1 + $i % 2);
            $sum += intdiv($p, 10) + $p % 10;
        }

        return $sum % 10 === $d[8];
    }
}
