<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "imei": 15 digits, a GSMA reporting body, Luhn, and not also a valid payment card number. */
final class Imei extends AbstractDetector
{
    // Reporting body identifiers allocated by the GSMA (TS.06 Annex A, current and retired); test ranges 00-09 are
    // not. 50 is left out: every Luhn-valid 15-digit number starting 50 is also a Maestro card number.
    // Sources: https://www.3gpp.org/ftp/Specs/archive/23_series/23.003/ and
    // https://en.wikipedia.org/wiki/Reporting_Body_Identifier
    private const REPORTING_BODIES = ['01', '10', '30', '33', '35', '44', '45', '49', '51', '52', '53', '54', '86', '91', '99'];

    public function id(): string
    {
        return 'imei';
    }

    public function pattern(): string
    {
        return '/\d{2}[ -]?\d{6}[ -]?\d{6}[ -]?\d/';
    }

    public function minDigits(): int
    {
        return 15;
    }

    public function normalize(string $candidate): string
    {
        return Check::digitsOnly($candidate);
    }

    public function policy(): Policy
    {
        return Policy::UnlessReference;
    }

    public function keywords(): array
    {
        return ['imei', 'imeisv'];
    }

    public function valid(string $normalized): bool
    {
        if (\strlen($normalized) !== 15 || ! \in_array(substr($normalized, 0, 2), self::REPORTING_BODIES, true)
            || ! ctype_digit($normalized) || ! Check::luhn($normalized)) {
            return false;
        }

        return ! (new Card())->valid($normalized);
    }
}
