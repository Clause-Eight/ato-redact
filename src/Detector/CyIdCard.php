<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "cy-id-card": six to eight digits next to a keyword naming the card; there is no check digit. */
final class CyIdCard extends AbstractDetector
{
    public function id(): string
    {
        return 'cy-id-card';
    }

    public function pattern(): string
    {
        return '/\d{6,8}/';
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
        return ['αριθμός δελτίου ταυτότητας', 'αρ. δελτίου ταυτότητας', 'αριθμός ταυτότητας', 'αρ. ταυτότητας', 'αδτ', 'α.δ.τ.', 'cyprus id', 'cypriot id', 'cyprus identity card', 'kimlik numarası', 'kimlik numarasi', 'kimlik no'];
    }

    public function valid(string $normalized): bool
    {
        return true;
    }
}
