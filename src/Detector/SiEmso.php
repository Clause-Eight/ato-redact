<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "si-emso": DDMMYYY birth date, Slovenian register 50-59 and a mod-11 check digit (remainder 1 never issued). */
final class SiEmso extends AbstractDetector
{
    // Sources: Uradni list RS 8/1999, https://www.uradni-list.si/glasilo-uradni-list-rs/vsebina/1999-01-0345 and
    // article 8 of ZCRP as amended by ZCRP-B, Uradni list RS 32/2024 (registers 50-59).
    private const WEIGHTS = [7, 6, 5, 4, 3, 2, 7, 6, 5, 4, 3, 2];

    public function id(): string
    {
        return 'si-emso';
    }

    public function pattern(): string
    {
        return '/\d{13}/';
    }

    public function minDigits(): int
    {
        return 13;
    }

    public function policy(): Policy
    {
        return Policy::UnlessReference;
    }

    public function keywords(): array
    {
        return ['emšo', 'emso', 'enotna matična številka', 'enotna maticna stevilka'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 13) {
            return false;
        }

        $yyy = $d[4] * 100 + $d[5] * 10 + $d[6];
        $year = match ($d[4]) {
            9 => 1000 + $yyy,
            0 => 2000 + $yyy,
            default => null,
        };
        if ($year === null || ! Check::validBirthDate($year, $d[2] * 10 + $d[3], $d[0] * 10 + $d[1]) || $d[7] !== 5) {
            return false;
        }

        $rem = Check::weightedSum($d, self::WEIGHTS) % 11;

        return $rem !== 1 && (11 - $rem) % 11 === $d[12];
    }
}
