<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "lu-national-id": birth date, Luhn check digit and Verhoeff check digit of the first eleven digits. */
final class LuNationalId extends AbstractDetector
{
    /** Verhoeff's base permutation (1 5 8 9 4 2 7 0)(3 6), https://en.wikipedia.org/wiki/Verhoeff_algorithm. */
    private const VERHOEFF_PERM = [1, 5, 7, 6, 2, 8, 3, 0, 9, 4];

    public function id(): string
    {
        return 'lu-national-id';
    }

    public function pattern(): string
    {
        return '/(?:19|20)\d{2} ?\d{4} ?\d{3} ?\d{2}/';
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
        return ['matricule', 'numéro matricule', 'numéro de matricule', 'matricule national', "numéro d'identification national", 'nationale identifikationsnummer'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 13) {
            return false;
        }

        $year = $d[0] * 1000 + $d[1] * 100 + $d[2] * 10 + $d[3];
        if ($year < 1900 || $year > 2099 || ! Check::validBirthDate($year, $d[4] * 10 + $d[5], $d[6] * 10 + $d[7])) {
            return false;
        }

        // C2 is the Verhoeff digit of the first eleven digits, not of the twelve (OECD Luxembourg TIN sheet).
        return Check::luhn(substr($normalized, 0, 12)) && self::verhoeffDigit(substr($normalized, 0, 11)) === $d[12];
    }

    /**
     * Product in the dihedral group of order 10: 0-4 are the rotations r^k and 5-9 the reflections r^k s;
     * since s r = r^-1 s, (r^a s^f)(r^b s^g) = r^(a ± b) s^(f xor g).
     */
    private static function d5(int $x, int $y): int
    {
        $a = $x % 5;
        $f = intdiv($x, 5);
        $b = $y % 5;
        $g = intdiv($y, 5);
        if ($f === 1) {
            $b = 5 - $b;
        }

        return ($a + $b) % 5 + 5 * ($f ^ $g);
    }

    private static function verhoeffDigit(string $body): int
    {
        $len = \strlen($body);
        $c = 0;
        for ($i = $len - 1; $i >= 0; --$i) {
            $n = (int) $body[$i];
            for ($k = 0; $k < ($len - $i) % 8; ++$k) {
                $n = self::VERHOEFF_PERM[$n];
            }
            $c = self::d5($c, $n);
        }

        return $c < 5 ? (5 - $c) % 5 : $c;
    }
}
