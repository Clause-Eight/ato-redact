<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "hu-id-card": six digits and two letters in either order; there is no check digit. */
final class HuIdCard extends AbstractDetector
{
    public function id(): string
    {
        return 'hu-id-card';
    }

    public function pattern(): string
    {
        return '/[0-9]{6}[A-Z]{2}|[A-Z]{2}[0-9]{6}/';
    }

    public function minDigits(): int
    {
        return 6;
    }

    public function policy(): Policy
    {
        return Policy::WithKeyword;
    }

    public function keywords(): array
    {
        return ['okmányazonosító', 'személyi igazolvány száma', 'személyi igazolvány szám', 'személyi igazolványszám', 'szig szám', 'szigszám'];
    }

    public function valid(string $normalized): bool
    {
        return true;
    }
}
