<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "hr-mbo": nine digits, not all the same; there is no published control digit. */
final class HrMbo extends AbstractDetector
{
    public function id(): string
    {
        return 'hr-mbo';
    }

    public function pattern(): string
    {
        return '/\d{9}/';
    }

    public function minDigits(): int
    {
        return 9;
    }

    public function policy(): Policy
    {
        return Policy::WithKeyword;
    }

    public function keywords(): array
    {
        return ['mbo', 'matični broj osigurane osobe', 'maticni broj osigurane osobe', 'matični broj osiguranika', 'maticni broj osiguranika'];
    }

    public function valid(string $normalized): bool
    {
        return \strlen($normalized) === 9 && ctype_digit($normalized) && $normalized !== str_repeat($normalized[0], 9);
    }
}
