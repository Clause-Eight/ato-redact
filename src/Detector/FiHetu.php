<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "fi-hetu": century sign, birth date, individual number and the mod-31 check character. */
final class FiHetu extends AbstractDetector
{
    private const CHECK_CHARS = '0123456789ABCDEFHJKLMNPRSTUVWXY';

    public function id(): string
    {
        return 'fi-hetu';
    }

    public function pattern(): string
    {
        return '/\d{6}[-+A-FU-Y]\d{3}[0-9A-FHJ-NPR-Y]/';
    }

    public function minDigits(): int
    {
        return 9;
    }

    public function keywords(): array
    {
        return ['hetu', 'personbeteckning'];
    }

    public function valid(string $normalized): bool
    {
        if (\strlen($normalized) !== 11) {
            return false;
        }

        // Century letters B-F and U-Y were added in 2023 (Government Decree 690/2022,
        // https://finlex.fi/api/media/statute/17253/mainPdf/main.pdf).
        $c = $normalized[6];
        $century = match (true) {
            $c === '+' => 1800,
            $c === '-' || $c >= 'U' && $c <= 'Y' => 1900,
            $c >= 'A' && $c <= 'F' => 2000,
            default => null,
        };
        if ($century === null) {
            return false;
        }

        $digits = substr($normalized, 0, 6).substr($normalized, 7, 3);
        $d = Check::digits($digits);
        if ($d === null) {
            return false;
        }

        if (! Check::validBirthDate($century + $d[4] * 10 + $d[5], $d[2] * 10 + $d[3], $d[0] * 10 + $d[1])
            || $d[6] * 100 + $d[7] * 10 + $d[8] < 2) {
            return false;
        }

        return self::CHECK_CHARS[(int) $digits % 31] === $normalized[10];
    }
}
