<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "ro-id-card": an issued county series and six digits; there is no check digit, so it needs a keyword. */
final class RoIdCard extends AbstractDetector
{
    // County table in https://ro.wikipedia.org/wiki/Carte_de_identitate_românească (SIRUTA abbreviations).
    private const SERIES = [
        'DP', 'DR', 'DT', 'DX', 'RD', 'RR', 'RT', 'RX', 'RK', 'RZ', 'AX', 'AR', 'ZR', 'AS', 'AZ', 'XC', 'ZC', 'XH', 'ZH',
        'XB', 'XT', 'ZT', 'BV', 'ZV', 'XR', 'XZ', 'ZB', 'KS', 'KL', 'KX', 'CJ', 'KT', 'KZ', 'TX', 'KV', 'DD', 'ZD', 'DZ',
        'GL', 'ZL', 'GG', 'GZ', 'HR', 'HD', 'XD', 'SZ', 'MX', 'MZ', 'IZ', 'IF', 'XF', 'MM', 'XM', 'MH', 'ZS', 'MS', 'NT',
        'NZ', 'OT', 'SL', 'PH', 'PX', 'PK', 'SM', 'SX', 'SB', 'SR', 'SV', 'XV', 'TR', 'TM', 'TZ', 'TC', 'VS', 'XS', 'VX', 'VN',
    ];

    public function id(): string
    {
        return 'ro-id-card';
    }

    public function pattern(): string
    {
        return '/[A-Z]{2}(?: ?-? ?| ?(?:nr|NR|Nr)\.? ?)\d{6}/';
    }

    public function minDigits(): int
    {
        return 6;
    }

    public function normalize(string $candidate): string
    {
        if (\strlen($candidate) < 2) {
            return $candidate;
        }

        return substr($candidate, 0, 2).Check::digitsOnly(substr($candidate, 2));
    }

    public function policy(): Policy
    {
        return Policy::WithKeyword;
    }

    public function keywords(): array
    {
        return ['serie', 'seria', 'buletin', 'carte de identitate', 'ci', 'serie ci', 'seria ci', 'nr ci'];
    }

    public function valid(string $normalized): bool
    {
        return \strlen($normalized) === 8
            && \in_array(substr($normalized, 0, 2), self::SERIES, true)
            && ctype_digit(substr($normalized, 2));
    }
}
