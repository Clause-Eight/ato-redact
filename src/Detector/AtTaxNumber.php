<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "at-tax-number": nine digits (tax office, taxpayer, check digit) passing the Luhn check. */
final class AtTaxNumber extends AbstractDetector
{
    public function id(): string
    {
        return 'at-tax-number';
    }

    public function pattern(): string
    {
        return '/\d{2}[- ]?\d{3}\/?\d{4}/';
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
        return ['abgabenkontonummer', 'abgabenkonto', 'stnr', 'st.nr.', 'st.-nr.'];
    }

    public function valid(string $normalized): bool
    {
        return \strlen($normalized) === 9 && ctype_digit($normalized) && $normalized !== '000000000' && Check::luhn($normalized);
    }
}
