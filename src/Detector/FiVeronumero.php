<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "fi-veronumero": twelve digits; there is no control digit, so a keyword is required. */
final class FiVeronumero extends AbstractDetector
{
    public function id(): string
    {
        return 'fi-veronumero';
    }

    public function pattern(): string
    {
        return '/\d{12}/';
    }

    public function minDigits(): int
    {
        return 12;
    }

    public function policy(): Policy
    {
        return Policy::WithKeyword;
    }

    public function keywords(): array
    {
        return ['veronumero', 'veronro', 'vero numero', 'individual tax number', 'finnish tax number', 'skattenummer'];
    }

    public function valid(string $normalized): bool
    {
        return \strlen($normalized) === 12 && ctype_digit($normalized);
    }
}
