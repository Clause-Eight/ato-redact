<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "fr-spi": first digit 0-3 and the last three digits are the first ten mod 511. */
final class FrSpi extends AbstractDetector
{
    public function id(): string
    {
        return 'fr-spi';
    }

    public function pattern(): string
    {
        return '/[0-3]\d ?\d{2} ?\d{3} ?\d{3} ?\d{3}/';
    }

    public function minDigits(): int
    {
        return 13;
    }

    public function normalize(string $candidate): string
    {
        return str_replace(' ', '', $candidate);
    }

    public function policy(): Policy
    {
        return Policy::UnlessReference;
    }

    public function keywords(): array
    {
        return ['spi', 'numéro fiscal', 'numero fiscal de reference', 'n° fiscal', 'nif', "numéro d'identification fiscale"];
    }

    // https://www.impots.gouv.fr/sites/default/files/media/1_metier/3_partenaire/tiers_declarants/spi/algorithme_spi.pdf
    public function valid(string $normalized): bool
    {
        if (\strlen($normalized) !== 13 || $normalized[0] < '0' || $normalized[0] > '3' || ! ctype_digit($normalized)) {
            return false;
        }

        return (int) substr($normalized, 0, 10) % 511 === (int) substr($normalized, 10);
    }
}
