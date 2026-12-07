<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "bg-id-card": nine digits next to a keyword naming the card; there is no check digit. */
final class BgIdCard extends AbstractDetector
{
    public function id(): string
    {
        return 'bg-id-card';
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
        return ['номер на лична карта', 'номер на личната карта', 'лична карта №', 'лична карта номер'];
    }

    public function valid(string $normalized): bool
    {
        return true;
    }
}
