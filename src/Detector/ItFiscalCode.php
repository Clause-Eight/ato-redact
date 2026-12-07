<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "it-fiscal-code": birth date, place code range and the odd/even check letter (mod 26), omocodia allowed. */
final class ItFiscalCode extends AbstractDetector
{
    /** Value of 0-9 and A-Z in an odd position (https://fiscomania.com/carattere-controllo). */
    private const ODD = [1, 0, 5, 7, 9, 13, 15, 17, 19, 21, 2, 4, 18, 20, 11, 3, 6, 8, 12, 14, 16, 10, 22, 25, 24, 23];

    /** Letters standing for 0-9 in the digit positions of codes shared by two people (https://fiscomania.com/omocodia). */
    private const OMOCODE_LETTERS = 'LMNPQRSTUV';

    private const MONTHS = 'ABCDEHLMPRST';

    public function id(): string
    {
        return 'it-fiscal-code';
    }

    public function pattern(): string
    {
        return '/[A-Z]{6}[0-9LMNP-V]{2}[ABCDEHLMPRST][0-9LMNP-V]{2}[A-Z][0-9LMNP-V]{3}[A-Z]/';
    }

    public function keywords(): array
    {
        return ['codice fiscale', 'codicefiscale', 'cod fisc', 'cod. fisc.', 'c.f.', 'cf'];
    }

    public function valid(string $normalized): bool
    {
        if (\strlen($normalized) !== 16) {
            return false;
        }

        $plain = $normalized;
        foreach ([6, 7, 9, 10, 12, 13, 14] as $i) {
            $j = strpos(self::OMOCODE_LETTERS, $plain[$i]);
            if ($j !== false) {
                $plain[$i] = (string) $j;
            }
        }

        $d = Check::digits(substr($plain, 6, 2).substr($plain, 9, 2).substr($plain, 12, 3));
        if ($d === null) {
            return false;
        }

        $place = $d[4] * 100 + $d[5] * 10 + $d[6];
        if ($place === 0 || $normalized[11] === 'Z' && $place < 100) {
            return false;
        }

        $month = strpos(self::MONTHS, $normalized[8]);
        $day = $d[2] * 10 + $d[3];
        if ($day > 40) {
            $day -= 40;
        }
        if ($month === false || ! checkdate($month + 1, $day, 2000)) {
            return false;
        }

        $c = $normalized[11];
        if (! ($c >= 'A' && $c <= 'M' || $c === 'Z')) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 15; ++$i) {
            $c = $normalized[$i];
            $v = $c >= '0' && $c <= '9' ? (int) $c : \ord($c) - \ord('A');
            if ($v < 0 || $v > 25) {
                return false;
            }
            $sum += $i % 2 === 0 ? self::ODD[$v] : $v;
        }

        return $normalized[15] === \chr(\ord('A') + $sum % 26);
    }
}
