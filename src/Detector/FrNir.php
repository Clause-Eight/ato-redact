<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "fr-nir": sex, month, place of birth and the mod-97 check key (2A read as 19, 2B as 18). */
final class FrNir extends AbstractDetector
{
    public function id(): string
    {
        return 'fr-nir';
    }

    public function pattern(): string
    {
        return '/[1278] ?\d{2} ?\d{2} ?(?:\d{2}|2[AB]) ?\d{3} ?\d{3} ?\d{2}/';
    }

    public function minDigits(): int
    {
        return 14;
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
        return ['nir', 'numéro de sécurité sociale', 'n° de sécurité sociale', 'numéro sécu', 'num secu', 'numéro insee', 'carte vitale'];
    }

    public function valid(string $normalized): bool
    {
        $s = $normalized;
        if (\strlen($s) !== 15) {
            return false;
        }

        $body = match (substr($s, 5, 2)) {
            '2A' => substr($s, 0, 5).'19'.substr($s, 7, 6),
            '2B' => substr($s, 0, 5).'18'.substr($s, 7, 6),
            default => substr($s, 0, 13),
        };
        $d = Check::digits($body.substr($s, 13));
        if ($d === null || ! \in_array($d[0], [1, 2, 7, 8], true)) {
            return false;
        }

        $month = $d[3] * 10 + $d[4];
        if ($month > 12 && $month < 20 || $month > 42 && $month < 50) {
            return false;
        }

        if (! self::validPlace(substr($s, 5, 5)) || substr($s, 10, 3) === '000') {
            return false;
        }

        return 97 - (int) $body % 97 === $d[13] * 10 + $d[14];
    }

    private static function validPlace(string $p): bool
    {
        $dept = substr($p, 0, 2);
        if ($dept === '2A' || $dept === '2B') {
            return substr($p, 2) !== '000';
        }

        $unit = $p[2];
        $rest = substr($p, 3);

        return match ((int) $dept) {
            0 => false,
            97 => $unit >= '1' && $unit <= '8' && $rest !== '00',
            98 => str_contains('4678', $unit) && $rest !== '00',
            99 => $unit >= '1' && $unit <= '5' && $rest !== '00',
            default => substr($p, 2) !== '000',
        };
    }
}
