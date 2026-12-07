<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "mrz": the TD3 lower or TD1 middle MRZ line, with valid dates and ICAO 9303 check digits. */
final class Mrz extends AbstractDetector
{
    // ICAO Doc 9303 parts 3, 4 and 5 (https://www.icao.int/publications/pages/publication.aspx?docnum=9303).
    // TD3 lower line (passport): document number 1-9 and check 10, nationality 11-13, birth date 14-19 and check 20,
    // sex 21, expiry 22-27 and check 28, optional data 29-42 and check 43 (0 or < when the optional data is all
    // filler), composite 44 over 1-10, 14-20 and 22-43. TD1 middle line (ID card): birth date 1-6 and check 7,
    // sex 8, expiry 9-14 and check 15, nationality 16-18, optional data 19-29; the composite also covers the upper
    // line, so it cannot be checked here.
    private const TD3_LOWER = '[A-Z0-9<]{9}[0-9][A-Z<]{3}[0-9]{7}[MFX<][0-9]{7}[A-Z0-9<]{14}[0-9<][0-9]';

    private const TD1_MIDDLE = '[0-9]{7}[MFX<][0-9]{7}[A-Z<]{3}[A-Z0-9<]{11}[0-9]';

    public function id(): string
    {
        return 'mrz';
    }

    public function pattern(): string
    {
        return '/(?:\\\\r)?(?:\\\\n)?(?:'.self::TD3_LOWER.'|'.self::TD1_MIDDLE.')/';
    }

    public function minDigits(): int
    {
        return 15;
    }

    /** Drops a literal \n or \r\n written before the line, as in a string constant holding a whole MRZ. */
    public function normalize(string $candidate): string
    {
        if (str_starts_with($candidate, '\\r')) {
            $candidate = substr($candidate, 2);
        }

        return str_starts_with($candidate, '\\n') ? substr($candidate, 2) : $candidate;
    }

    public function keywords(): array
    {
        return ['mrz', 'machine readable zone'];
    }

    public function valid(string $normalized): bool
    {
        return match (\strlen($normalized)) {
            44 => self::validTd3Lower($normalized),
            30 => self::validTd1Middle($normalized),
            default => false,
        };
    }

    private static function validTd3Lower(string $s): bool
    {
        if (preg_match('/^'.self::TD3_LOWER.'$/D', $s) !== 1) {
            return false;
        }
        if (! self::check(substr($s, 0, 9), $s[9]) || ! self::date(substr($s, 13, 6)) || ! self::check(substr($s, 13, 6), $s[19])
            || ! self::date(substr($s, 21, 6)) || ! self::check(substr($s, 21, 6), $s[27])) {
            return false;
        }
        if ($s[42] === '<') {
            if (trim(substr($s, 28, 14), '<') !== '') {
                return false;
            }
        } elseif (! self::check(substr($s, 28, 14), $s[42])) {
            return false;
        }

        return self::check(substr($s, 0, 10).substr($s, 13, 7).substr($s, 21, 22), $s[43]);
    }

    private static function validTd1Middle(string $s): bool
    {
        if (preg_match('/^'.self::TD1_MIDDLE.'$/D', $s) !== 1 || ! str_contains(substr($s, 15, 14), '<') || trim(substr($s, 15, 3), '<') === '') {
            return false;
        }

        return self::date(substr($s, 0, 6)) && self::check(substr($s, 0, 6), $s[6])
            && self::date(substr($s, 8, 6)) && self::check(substr($s, 8, 6), $s[14]);
    }

    /** The ICAO 7-3-1 check digit: digits as is, A-Z 10-35, the filler < 0. */
    private static function check(string $field, string $check): bool
    {
        if (! ctype_digit($check)) {
            return false;
        }
        $weights = [7, 3, 1];
        $sum = 0;
        for ($i = 0, $n = \strlen($field); $i < $n; ++$i) {
            $c = $field[$i];
            $v = match (true) {
                $c >= '0' && $c <= '9' => (int) $c,
                $c >= 'A' && $c <= 'Z' => \ord($c) - 55,
                $c === '<' => 0,
                default => null,
            };
            if ($v === null) {
                return false;
            }
            $sum += $v * $weights[$i % 3];
        }

        return $sum % 10 === (int) $check;
    }

    /** YYMMDD; the century is not written, so a date valid in either the 1900s or the 2000s passes. */
    private static function date(string $s): bool
    {
        $d = Check::digits($s);
        if ($d === null || \count($d) !== 6) {
            return false;
        }
        $yy = $d[0] * 10 + $d[1];
        $mm = $d[2] * 10 + $d[3];
        $dd = $d[4] * 10 + $d[5];

        return checkdate($mm, $dd, 1900 + $yy) || checkdate($mm, $dd, 2000 + $yy);
    }
}
