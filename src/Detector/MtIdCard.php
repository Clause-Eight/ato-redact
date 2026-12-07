<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "mt-id-card": up to seven digits and a group letter; L and H must end in a year that has come. */
final class MtIdCard extends AbstractDetector
{
    public function id(): string
    {
        return 'mt-id-card';
    }

    public function pattern(): string
    {
        return '/\d{3,7} ?[MGAPLHBZ]/';
    }

    public function minDigits(): int
    {
        return 3;
    }

    public function normalize(string $candidate): string
    {
        $len = \strlen($candidate);
        if ($len > 1 && $candidate[$len - 2] === ' ') {
            return substr($candidate, 0, $len - 2).$candidate[$len - 1];
        }

        return $candidate;
    }

    public function policy(): Policy
    {
        return Policy::WithKeyword;
    }

    public function keywords(): array
    {
        return ['karta tal-identità', 'karta tal-identita', 'numru tal-identità', 'numru tal-identita', 'maltese id', 'malta id', 'identity malta'];
    }

    public function valid(string $normalized): bool
    {
        $len = \strlen($normalized);
        if ($len < 4 || $len > 8) {
            return false;
        }

        $d = Check::digits(substr($normalized, 0, -1));
        if ($d === null) {
            return false;
        }

        $n = \count($d);

        // L and H are births registered from 2000 (https://identita.gov.mt/identity-cards-unit/useful-info/).
        return match ($normalized[$len - 1]) {
            'L', 'H' => $d[$n - 2] * 10 + $d[$n - 1] <= intdiv(Check::today(), 10000) % 100,
            'M', 'G', 'A', 'P', 'B', 'Z' => true,
            default => false,
        };
    }
}
