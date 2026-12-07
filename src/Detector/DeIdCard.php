<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "de-id-card": Personalausweis document number alphabet and ICAO 9303 check digit (weights 7, 3, 1). */
final class DeIdCard extends AbstractDetector
{
    private const FIRST = 'LMNPRTVWXY';

    private const ALPHABET = '0123456789CFGHJKLMNPRTVWXYZ';

    public function id(): string
    {
        return 'de-id-card';
    }

    public function pattern(): string
    {
        return '/[LMNPRTVWXY][0-9CFGHJKLMNPRTVWXYZ]{8}\d/';
    }

    public function minDigits(): int
    {
        return 1;
    }

    public function policy(): Policy
    {
        return Policy::UnlessReference;
    }

    public function keywords(): array
    {
        return ['personalausweisnummer', 'ausweisnr', 'ausweis-nr', 'perso-nr'];
    }

    public function valid(string $normalized): bool
    {
        if (\strlen($normalized) !== 10 || ! str_contains(self::FIRST, $normalized[0])) {
            return false;
        }
        for ($i = 1; $i < 9; ++$i) {
            if (! str_contains(self::ALPHABET, $normalized[$i])) {
                return false;
            }
        }
        if (! ctype_digit($normalized[9])) {
            return false;
        }

        return Check::icaoCheckDigit(substr($normalized, 0, 9)) === (int) $normalized[9];
    }
}
