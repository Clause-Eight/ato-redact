<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "ro-cnp": birth date, county code and the weighted check digit (279146358279, mod 11). */
final class RoCnp extends AbstractDetector
{
    private const WEIGHTS = [2, 7, 9, 1, 4, 6, 3, 5, 8, 2, 7, 9];

    public function id(): string
    {
        return 'ro-cnp';
    }

    public function pattern(): string
    {
        $groups = static fn (string $sep) => '[1-9]'.$sep.'\d{6}'.$sep.'\d{6}|[1-9]\d{2}'.$sep.'\d{4}'.$sep.'\d{6}|[1-9]\d{2}'.$sep.'\d{3}'.$sep.'\d{3}'.$sep.'\d{4}';

        return '/[1-9]\d{12}|'.$groups(' ').'|'.$groups('-').'/';
    }

    public function minDigits(): int
    {
        return 13;
    }

    public function normalize(string $candidate): string
    {
        return Check::digitsOnly($candidate);
    }

    public function keywords(): array
    {
        return ['cnp', 'cod numeric', 'codnumeric', 'personal_code', 'personalcode', 'national_id', 'nationalid'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 13) {
            return false;
        }

        $yy = $d[1] * 10 + $d[2];
        $month = $d[3] * 10 + $d[4];
        $day = $d[5] * 10 + $d[6];
        $born = match ($d[0]) {
            1, 2 => Check::validBirthDate(1900 + $yy, $month, $day),
            3, 4 => Check::validBirthDate(1800 + $yy, $month, $day),
            5, 6 => Check::validBirthDate(2000 + $yy, $month, $day),
            default => Check::validBirthDate(1900 + $yy, $month, $day) || Check::validBirthDate(2000 + $yy, $month, $day),
        };

        $county = $d[7] * 10 + $d[8];
        if (! $born || ! ($county >= 1 && $county <= 48 || $county === 51 || $county === 52)) {
            return false;
        }

        $check = Check::weightedSum($d, self::WEIGHTS) % 11;

        return ($check === 10 ? 1 : $check) === $d[12];
    }
}
