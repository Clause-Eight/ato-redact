<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "eu-vat": a member-state prefix, that state's VAT format and its check digit or check letter. */
final class EuVat extends AbstractDetector
{
    // The member states' published algorithms as collected by python-stdnum (https://arthurdejong.org/python-stdnum/).
    // Where a VAT number is a personal number (BG, CZ, ES, LV, SK) the personal number's own check applies.
    private const FORMATS = [
        'AT' => 'U\d{8}',
        'BE' => '[01]\d{9}',
        'BG' => '\d{9,10}',
        'CY' => '\d{8}[A-Z]',
        'CZ' => '\d{8,10}',
        'DE' => '\d{9}',
        'DK' => '\d{8}',
        'EE' => '10\d{7}',
        'EL' => '\d{9}',
        'ES' => '[A-Z0-9]\d{7}[A-Z0-9]',
        'FI' => '\d{8}',
        'FR' => '[A-HJ-NP-Z0-9]{2}\d{9}',
        'HR' => '\d{11}',
        'HU' => '\d{8}',
        'IE' => '\d{7}[A-W][A-I]?|\d[A-Z+*]\d{5}[A-W]',
        'IT' => '\d{11}',
        'LT' => '\d{9}|\d{12}',
        'LU' => '\d{8}',
        'LV' => '\d{11}',
        'MT' => '\d{8}',
        'NL' => '\d{9}B\d{2}',
        'PL' => '\d{10}',
        'PT' => '\d{9}',
        'RO' => '[1-9]\d{1,9}',
        'SE' => '\d{10}01',
        'SI' => '\d{8}',
        'SK' => '\d{10}',
        'XI' => '\d{9}|\d{12}|GD\d{3}|HA\d{3}',
    ];

    private const DNI_LETTERS = 'TRWAGMYFPDXBNJZSQVHLCKE';

    public function id(): string
    {
        return 'eu-vat';
    }

    public function pattern(): string
    {
        return '/\b(?:AT|BE|BG|CY|CZ|DE|DK|EE|EL|ES|FI|FR|HR|HU|IE|IT|LT|LU|LV|MT|NL|PL|PT|RO|SE|SI|SK|XI) ?[0-9A-Z+*]{2,13}/';
    }

    public function minDigits(): int
    {
        return 2;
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
        return ['vat', 'tva', 'cui', 'cif', 'nip', 'ust-id', 'ustid', 'iva', 'btw', 'moms', 'dic', 'dič', 'ddv', 'pdv', 'ддс'];
    }

    public function valid(string $normalized): bool
    {
        if (\strlen($normalized) < 4) {
            return false;
        }
        $prefix = substr($normalized, 0, 2);
        $body = substr($normalized, 2);
        $format = self::FORMATS[$prefix] ?? null;
        if ($format === null || preg_match('/^(?:'.$format.')$/D', $body) !== 1) {
            return false;
        }

        return match ($prefix) {
            'AT' => (16 - self::luhnSum(substr($body, 1, 7))) % 10 === (int) $body[8],
            'BE' => (int) $body > 0 && ((int) substr($body, 0, 8) + (int) substr($body, 8)) % 97 === 0,
            'BG' => self::bg($body),
            'CY' => self::cy($body),
            'CZ' => self::cz($body),
            'DE' => $body[0] !== '0' && Check::iso7064Mod1110(Check::digits($body)),
            'DK' => $body[0] !== '0' && self::weightedMod($body, [2, 7, 6, 5, 4, 3, 2, 1], 11) === 0,
            'EE' => self::weightedMod($body, [3, 7, 1, 3, 7, 1, 3, 7, 1], 10) === 0,
            'EL' => self::gr($body),
            'ES' => self::es($body),
            'FI' => self::weightedMod($body, [7, 9, 10, 5, 8, 4, 2, 1], 11) === 0,
            'FR' => self::fr($body),
            'HR' => Check::iso7064Mod1110(Check::digits($body)),
            'HU' => (10 - self::weightedMod($body, [9, 7, 3, 1, 9, 7, 3], 10)) % 10 === (int) $body[7],
            'IE' => self::ie($body),
            'IT' => self::it($body),
            'LT' => self::lt($body),
            'LU' => (int) substr($body, 0, 6) % 89 === (int) substr($body, 6),
            'LV' => self::lv($body),
            'MT' => $body[0] !== '0' && self::weightedMod($body, [3, 4, 6, 7, 8, 9, 10, 1], 37) === 0,
            'NL' => self::nl($body),
            'PL' => self::pl($body),
            'PT' => self::pt($body),
            'RO' => self::ro($body),
            'SE' => Check::luhn(substr($body, 0, 10)),
            'SI' => self::si($body),
            'SK' => self::birthNumber($body) || ($body[0] !== '0' && str_contains('234789', $body[2]) && (int) $body % 11 === 0),
            'XI' => self::xi($body),
        };
    }

    /** Romanian CIF: padded to ten digits, weights 7,5,3,2,1,7,5,3,2; sum*10 mod 11, 10 read as 0. */
    private static function ro(string $s): bool
    {
        $d = Check::digits(str_repeat('0', 10 - \strlen($s)).$s);
        if ($d === null) {
            return false;
        }
        $c = Check::weightedSum($d, [7, 5, 3, 2, 1, 7, 5, 3, 2]) * 10 % 11;

        return ($c === 10 ? 0 : $c) === $d[9];
    }

    /** Nine digits use weights 1..8, then 3..10 when the remainder is 10. Ten digits are personal numbers (EGN, LNCh). */
    private static function bg(string $s): bool
    {
        $d = Check::digits($s);
        if ($d === null) {
            return false;
        }
        if (\count($d) === 10) {
            return self::egn($d) || Check::weightedSum($d, [21, 19, 17, 13, 11, 9, 7, 3, 1]) % 10 === $d[9];
        }
        $c = Check::weightedSum($d, [1, 2, 3, 4, 5, 6, 7, 8]) % 11;
        if ($c === 10) {
            $c = Check::weightedSum($d, [3, 4, 5, 6, 7, 8, 9, 10]) % 11 % 10;
        }

        return $c === $d[8];
    }

    /** @param list<int> $d */
    private static function egn(array $d): bool
    {
        $year = $d[0] * 10 + $d[1];
        $month = $d[2] * 10 + $d[3];
        if ($month >= 41 && $month <= 52) {
            [$year, $month] = [2000 + $year, $month - 40];
        } elseif ($month >= 21 && $month <= 32) {
            [$year, $month] = [1800 + $year, $month - 20];
        } else {
            $year += 1900;
        }
        if (! Check::validBirthDate($year, $month, $d[4] * 10 + $d[5])) {
            return false;
        }

        return Check::weightedSum($d, [2, 4, 8, 5, 10, 9, 7, 3, 6]) % 11 % 10 === $d[9];
    }

    /** Even positions are translated (0→1, 1→0, 2→5, ...), the sum mod 26 is the check letter; 12 is not issued. */
    private static function cy(string $s): bool
    {
        if (str_starts_with($s, '12')) {
            return false;
        }
        $tr = [1, 0, 5, 7, 9, 13, 15, 17, 19, 21];
        $sum = 0;
        for ($i = 0; $i < 8; ++$i) {
            $sum += $i % 2 === 0 ? $tr[(int) $s[$i]] : (int) $s[$i];
        }

        return $s[8] === \chr(65 + $sum % 26);
    }

    /** Eight digits for companies, nine starting 6 for special cases, otherwise a birth number. */
    private static function cz(string $s): bool
    {
        if (\strlen($s) === 8) {
            if ($s[0] === '9') {
                return false;
            }
            $c = (11 - self::weightedMod($s, [8, 7, 6, 5, 4, 3, 2], 11)) % 11;

            return ($c === 0 ? 1 : $c) % 10 === (int) $s[7];
        }
        if (\strlen($s) === 9 && $s[0] === '6') {
            $c = self::weightedMod(substr($s, 1), [8, 7, 6, 5, 4, 3, 2], 11);

            return ((8 - (10 - $c) % 11) % 10 + 10) % 10 === (int) $s[8];
        }

        return self::birthNumber($s);
    }

    /** Czech and Slovak birth number (rodné číslo). */
    private static function birthNumber(string $s): bool
    {
        $d = Check::digits($s);
        if ($d === null || (\count($d) !== 9 && \count($d) !== 10)) {
            return false;
        }
        $yy = $d[0] * 10 + $d[1];
        $month = $d[2] * 10 + $d[3];
        $day = $d[4] * 10 + $d[5];
        if ($month > 70) {
            $month -= 70;
        } elseif ($month > 50) {
            $month -= 50;
        } elseif ($month > 20) {
            $month -= 20;
        }
        $year = 1900 + $yy;
        if (\count($d) === 9) {
            if ($yy >= 54) {
                return false;
            }
        } elseif ($yy < 54) {
            $year = 2000 + $yy;
        }
        if (! Check::validBirthDate($year, $month, $day)) {
            return false;
        }
        if (\count($d) === 9) {
            return true;
        }
        $n = (int) $s;

        return $n % 11 === 0 || (intdiv($n, 10) % 11 === 10 && $d[9] === 0);
    }

    private static function gr(string $s): bool
    {
        $d = Check::digits($s);
        if ($d === null || \count($d) !== 9) {
            return false;
        }
        $sum = 0;
        $zero = true;
        for ($i = 0; $i < 8; ++$i) {
            $sum += $d[$i] << (8 - $i);
            $zero = $zero && $d[$i] === 0;
        }

        return ! $zero && $sum % 11 % 10 === $d[8];
    }

    /** A DNI, NIE, K/L/M with the DNI letter, or a company CIF with the Luhn digit of 2-8 or JABCDEFGHI at it. */
    private static function es(string $s): bool
    {
        $c = $s[0];
        if (ctype_digit($c)) {
            return self::dni($s);
        }
        if (str_contains('XYZ', $c)) {
            return self::dni(strpos('XYZ', $c).substr($s, 1));
        }
        $middle = substr($s, 1, 7);
        if (str_contains('KLM', $c)) {
            return ctype_digit($middle) && self::DNI_LETTERS[(int) $middle % 23] === $s[8];
        }
        if (str_contains('ABCDEFGHJNPQRSUVW', $c)) {
            if (! ctype_digit($middle)) {
                return false;
            }
            $check = (10 - self::luhnSum($middle.'0')) % 10;

            return $s[8] === (string) $check || $s[8] === 'JABCDEFGHI'[$check];
        }

        return false;
    }

    private static function dni(string $s): bool
    {
        return \strlen($s) === 9 && ctype_digit(substr($s, 0, 8)) && self::DNI_LETTERS[(int) substr($s, 0, 8) % 23] === $s[8];
    }

    /** A two-character key and the SIREN (Luhn unless it starts 000); a numeric key is (SIREN·100+12) mod 97. */
    private static function fr(string $s): bool
    {
        $alphabet = '0123456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $siren = substr($s, 2);
        if (! str_starts_with($siren, '000') && self::luhnSum($siren) !== 0) {
            return false;
        }
        $key = substr($s, 0, 2);
        if (ctype_digit($key)) {
            return (int) $key === ((int) $siren * 100 + 12) % 97;
        }
        $a = strpos($alphabet, $s[0]);
        $b = strpos($alphabet, $s[1]);
        $check = $a < 10 ? $a * 24 + $b - 10 : $a * 34 + $b - 100;

        return $check >= 0 && ((int) $siren + 1 + intdiv($check, 11)) % 11 === $check % 11;
    }

    /** Seven digits and a check letter (WABCDEFGHIJKLMNOPQRSTUV at the weighted sum mod 23); old numbers rearranged. */
    private static function ie(string $s): bool
    {
        $alphabet = 'WABCDEFGHIJKLMNOPQRSTUV';
        $body = substr($s, 0, 7);
        if (! ctype_digit($body)) {
            $body = '0'.substr($s, 2, 5).$s[0];
        }
        $sum = 0;
        for ($i = 0; $i < 7; ++$i) {
            $sum += (8 - $i) * (int) $body[$i];
        }
        if (\strlen($s) === 9) {
            $sum += 9 * strpos($alphabet, $s[8]);
        }

        return $s[7] === $alphabet[$sum % 23];
    }

    /** Partita IVA: first seven not all zero, a province office code at 8-10, Luhn over the whole number. */
    private static function it(string $s): bool
    {
        $office = (int) substr($s, 7, 3);
        if ((int) substr($s, 0, 7) === 0 || ! (($office >= 1 && $office <= 100) || \in_array($office, [120, 121, 888, 999], true))) {
            return false;
        }

        return self::luhnSum($s) === 0;
    }

    /** Weights 1-9 repeating mod 11; on 10 the weights shift by two; 10 again becomes 0. */
    private static function lt(string $s): bool
    {
        $n = \strlen($s);
        if (($n === 9 && $s[7] !== '1') || ($n === 12 && $s[10] !== '1')) {
            return false;
        }
        $sum = 0;
        for ($i = 0; $i < $n - 1; ++$i) {
            $sum += (1 + $i % 9) * (int) $s[$i];
        }
        $c = $sum % 11;
        if ($c === 10) {
            $sum = 0;
            for ($i = 0; $i < $n - 1; ++$i) {
                $sum += (1 + ($i + 2) % 9) * (int) $s[$i];
            }
            $c = $sum % 11;
        }

        return $c % 10 === (int) $s[$n - 1];
    }

    /** A first digit above 3 is a company (weights giving 3 mod 11); otherwise the personal code. */
    private static function lv(string $s): bool
    {
        if ($s[0] > '3') {
            return self::weightedMod($s, [9, 1, 4, 8, 3, 10, 2, 5, 7, 6, 1], 11) === 3;
        }
        $d = Check::digits($s);
        if ($d === null || \count($d) !== 11 || $d[6] > 2) {
            return false;
        }
        if (! Check::validBirthDate(1800 + $d[6] * 100 + $d[4] * 10 + $d[5], $d[2] * 10 + $d[3], $d[0] * 10 + $d[1])) {
            return false;
        }
        $c = (1101 - Check::weightedSum($d, [1, 6, 3, 7, 9, 10, 5, 8, 4, 2])) % 11;

        return $c < 10 && $c === $d[10];
    }

    /** The BSN eleven-test, or, for sole traders since 2020, NL plus the number passes ISO 7064 mod 97-10. */
    private static function nl(string $s): bool
    {
        if ((int) substr($s, 0, 9) === 0 || (int) substr($s, 10) === 0) {
            return false;
        }
        $d = Check::digits(substr($s, 0, 9));
        $sum = -$d[8];
        $nonzero = $d[8] !== 0;
        for ($i = 0; $i < 8; ++$i) {
            $sum += $d[$i] * (9 - $i);
            $nonzero = $nonzero || $d[$i] !== 0;
        }
        if ($nonzero && $sum % 11 === 0) {
            return true;
        }
        $rem = 0;
        foreach (str_split('NL'.$s) as $c) {
            $v = \ord($c) - 48;
            if ($c >= 'A' && $c <= 'Z') {
                $v = \ord($c) - 55;
                $rem = $rem * 10 % 97;
            }
            $rem = ($rem * 10 + $v) % 97;
        }

        return $rem === 1;
    }

    /** NIP: weights 6,5,7,2,3,4,5,6,7, mod 11; a remainder of 10 is never issued. */
    private static function pl(string $s): bool
    {
        $c = self::weightedMod($s, [6, 5, 7, 2, 3, 4, 5, 6, 7], 11);

        return $c !== 10 && $c === (int) $s[9];
    }

    /** NIF: no leading 0; 11 minus the weighted sum mod 11, 10 or 11 read as 0. */
    private static function pt(string $s): bool
    {
        if ($s[0] === '0') {
            return false;
        }
        $c = 11 - self::weightedMod($s, [9, 8, 7, 6, 5, 4, 3, 2], 11);

        return ($c >= 10 ? 0 : $c) === (int) $s[8];
    }

    private static function si(string $s): bool
    {
        if ($s[0] === '0') {
            return false;
        }
        $rem = self::weightedMod($s, [8, 7, 6, 5, 4, 3, 2], 11);

        return $rem !== 0 && (11 - $rem) % 10 === (int) $s[7];
    }

    /** Northern Ireland: weights 8..2,10,1 mod 97 give 0, or 42 or 55 from 100 upwards; GD below 500, HA from 500. */
    private static function xi(string $s): bool
    {
        if (str_starts_with($s, 'GD')) {
            return (int) substr($s, 2) < 500;
        }
        if (str_starts_with($s, 'HA')) {
            return (int) substr($s, 2) >= 500;
        }
        $c = self::weightedMod($s, [8, 7, 6, 5, 4, 3, 2, 10, 1], 97);

        return $c === 0 || ((int) substr($s, 0, 3) >= 100 && ($c === 42 || $c === 55));
    }

    /** @param list<int> $weights the leading digits of $s (which must be digits) times the weights, mod $m */
    private static function weightedMod(string $s, array $weights, int $m): int
    {
        $sum = 0;
        foreach ($weights as $i => $w) {
            $sum += (int) $s[$i] * $w;
        }

        return $sum % $m;
    }

    /** Luhn checksum: 0 when the digit string is Luhn-valid. */
    private static function luhnSum(string $s): int
    {
        $sum = 0;
        for ($i = \strlen($s) - 1; $i >= 0; --$i) {
            $x = (int) $s[$i];
            if ((\strlen($s) - 1 - $i) % 2 === 1) {
                $x *= 2;
                $x = intdiv($x, 10) + $x % 10;
            }
            $sum += $x;
        }

        return $sum % 10;
    }
}
