<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "nl-id-card": two letters, six letters or digits and a digit, never the letter O; no check digit. */
final class NlIdCard extends AbstractDetector
{
    public function id(): string
    {
        return 'nl-id-card';
    }

    public function pattern(): string
    {
        return '/[A-NP-Z]{2}[0-9A-NP-Z]{6}[0-9]/';
    }

    public function minDigits(): int
    {
        return 1;
    }

    public function policy(): Policy
    {
        return Policy::WithKeyword;
    }

    public function keywords(): array
    {
        return ['identiteitskaartnummer', 'nummer identiteitskaart', 'documentnummer identiteitskaart', 'id-kaartnummer'];
    }

    public function valid(string $normalized): bool
    {
        return true;
    }
}
