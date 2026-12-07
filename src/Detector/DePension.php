<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "de-pension": area number, birth date and check digit (weights 2,1,2,5,7,1,2,1,2,1,2,1, digit sums mod 10). */
final class DePension extends AbstractDetector
{
    // Source: VKVV § 2 and its annex of area numbers, https://www.gesetze-im-internet.de/vkvv/__2.html and
    // https://www.gesetze-im-internet.de/vkvv/anlage.html
    private const REGIONAL_AREAS = [2, 3, 4, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 23, 24, 25, 26, 28, 29];

    private const OTHER_AREAS = [38, 39, 40, 80, 81, 82, 89];

    private const WEIGHTS = [2, 1, 2, 5, 7, 1, 2, 1, 2, 1, 2, 1];

    public function id(): string
    {
        return 'de-pension';
    }

    public function pattern(): string
    {
        return '/\d{2} ?\d{6} ?[A-Z] ?\d{2} ?\d/';
    }

    public function minDigits(): int
    {
        return 11;
    }

    public function normalize(string $candidate): string
    {
        return str_replace(' ', '', $candidate);
    }

    public function keywords(): array
    {
        return ['rentenversicherungsnummer', 'rentenversicherungs-nr', 'rv-nummer', 'rvnr', 'rv-nr'];
    }

    public function valid(string $normalized): bool
    {
        if (\strlen($normalized) !== 12 || ! ctype_digit($normalized[11])) {
            return false;
        }

        $check = self::checkDigit(substr($normalized, 0, 11));
        if ($check === null) {
            return false;
        }

        $d = Check::digits(substr($normalized, 0, 8));
        $day = $d[2] * 10 + $d[3];
        $month = $d[4] * 10 + $d[5];
        $yy = $d[6] * 10 + $d[7];
        if (! self::isArea($d[0] * 10 + $d[1])
            || ! Check::validBirthDate(1900 + $yy, $month, $day) && ! Check::validBirthDate(2000 + $yy, $month, $day)) {
            return false;
        }

        return $check === (int) $normalized[11];
    }

    private static function isArea(int $n): bool
    {
        return \in_array($n, self::OTHER_AREAS, true)
            || \in_array($n, self::REGIONAL_AREAS, true)
            || \in_array($n - 40, self::REGIONAL_AREAS, true);
    }

    /** Check digit of eight digits, a letter (as 01-26) and two digits; null if the shape is wrong. */
    private static function checkDigit(string $s): ?int
    {
        if (\strlen($s) !== 11 || $s[8] < 'A' || $s[8] > 'Z') {
            return null;
        }

        $head = Check::digits(substr($s, 0, 8));
        $serial = Check::digits(substr($s, 9));
        if ($head === null || $serial === null) {
            return null;
        }

        $letter = \ord($s[8]) - \ord('A') + 1;
        $digits = [...$head, intdiv($letter, 10), $letter % 10, $serial[0], $serial[1]];
        $sum = 0;
        foreach (self::WEIGHTS as $i => $w) {
            $p = $digits[$i] * $w;
            $sum += intdiv($p, 10) + $p % 10;
        }

        return $sum % 10;
    }
}
