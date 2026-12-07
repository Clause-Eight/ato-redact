<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "lv-personal-code-new": eleven digits starting with 32 (codes since July 2017, no check digit). */
final class LvPersonalCodeNew extends AbstractDetector
{
    public function id(): string
    {
        return 'lv-personal-code-new';
    }

    public function pattern(): string
    {
        return '/32\d{4}-?\d{5}/';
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
        return Policy::WithKeyword;
    }

    public function keywords(): array
    {
        return ['personas kods', 'personas kodu', 'personas koda', 'personaskods'];
    }

    public function valid(string $normalized): bool
    {
        return Check::digits($normalized) !== null && \strlen($normalized) === 11 && str_starts_with($normalized, '32');
    }
}
