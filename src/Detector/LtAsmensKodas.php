<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "lt-asmens-kodas": century digit, birth date and the Baltic mod-11 check digit (as Estonia's). */
final class LtAsmensKodas extends AbstractDetector
{
    public function id(): string
    {
        return 'lt-asmens-kodas';
    }

    public function pattern(): string
    {
        return '/[1-6]\d{10}/';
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
        return ['asmens kodas', 'asmens kodą', 'asmens kodo', 'asmenskodas'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 11 || $d[0] < 1 || $d[0] > 6) {
            return false;
        }

        $year = 1800 + intdiv($d[0] - 1, 2) * 100 + $d[1] * 10 + $d[2];
        if (! Check::validBirthDate($year, $d[3] * 10 + $d[4], $d[5] * 10 + $d[6])) {
            return false;
        }

        return Check::balticCheckDigit($d) === $d[10];
    }
}
