<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "de-tax-id": exactly one digit repeated (twice or thrice, never three in a row) and ISO 7064 MOD 11,10. */
final class DeTaxId extends AbstractDetector
{
    public function id(): string
    {
        return 'de-tax-id';
    }

    public function pattern(): string
    {
        return '/[1-9]\d(?: ?\d{3}){3}/';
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
        return ['steuerliche identifikationsnummer', 'steuer-identifikationsnummer', 'steueridentifikationsnummer', 'steuer-idnr', 'steueridnr', 'steuer-id', 'steuerid', 'idnr'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 11 || $d[0] === 0) {
            return false;
        }

        // Source: https://download.elster.de/download/schnittstellen/Pruefung_der_Steuer_und_Steueridentifikatsnummer.pdf
        $count = array_fill(0, 10, 0);
        foreach (\array_slice($d, 0, 10) as $x) {
            ++$count[$x];
        }
        $repeated = -1;
        foreach ($count as $digit => $n) {
            if ($n <= 1) {
                continue;
            }
            if ($n > 3 || $repeated >= 0) {
                return false;
            }
            $repeated = $digit;
        }
        if ($repeated < 0) {
            return false;
        }

        for ($i = 0; $i + 2 < 10; ++$i) {
            if ($d[$i] === $repeated && $d[$i + 1] === $repeated && $d[$i + 2] === $repeated) {
                return false;
            }
        }

        return Check::iso7064Mod1110($d);
    }
}
