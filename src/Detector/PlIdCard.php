<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "pl-id-card": three-letter series and six digits, weights 7,3,1,9,7,3,1,7,3 (A=10) mod 10; series AAA is not issued. */
final class PlIdCard extends AbstractDetector
{
    // Source: https://pl.wikipedia.org/wiki/Dowód_osobisty_w_Polsce (section on the number's check digit).
    private const WEIGHTS = [7, 3, 1, 9, 7, 3, 1, 7, 3];

    public function id(): string
    {
        return 'pl-id-card';
    }

    public function pattern(): string
    {
        return '/[A-Z]{3} ?\d{6}/';
    }

    public function minDigits(): int
    {
        return 6;
    }

    public function normalize(string $candidate): string
    {
        return str_replace(' ', '', $candidate);
    }

    public function policy(): Policy
    {
        return Policy::WithKeyword;
    }

    public function keywords(): array
    {
        return ['dowód osobisty', 'dowod osobisty', 'numer dowodu', 'nr dowodu', 'seria dowodu', 'dowód', 'dowod'];
    }

    public function valid(string $normalized): bool
    {
        if (\strlen($normalized) !== 9 || substr($normalized, 0, 3) === 'AAA') {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 9; ++$i) {
            $c = $normalized[$i];
            if ($i < 3 && $c >= 'A' && $c <= 'Z') {
                $v = \ord($c) - 55;
            } elseif ($i >= 3 && $c >= '0' && $c <= '9') {
                $v = (int) $c;
            } else {
                return false;
            }
            $sum += $v * self::WEIGHTS[$i];
        }

        return $sum % 10 === 0;
    }
}
