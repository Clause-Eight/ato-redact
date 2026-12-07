<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "iccid": SIM card number (ITU-T E.118), 89 then a European calling code, 19 or 20 digits, Luhn. */
final class Iccid extends AbstractDetector
{
    public function id(): string
    {
        return 'iccid';
    }

    public function pattern(): string
    {
        return '/89[34]\d{16,17}/';
    }

    public function minDigits(): int
    {
        return 19;
    }

    public function policy(): Policy
    {
        return Policy::UnlessReference;
    }

    public function keywords(): array
    {
        return ['iccid', 'sim card', 'sim number', 'sim serial', 'simcard', 'sim_serial', 'sim-nummer', 'numéro sim'];
    }

    public function valid(string $normalized): bool
    {
        $length = \strlen($normalized);

        return ($length === 19 || $length === 20) && ctype_digit($normalized) && Check::luhn($normalized);
    }
}
