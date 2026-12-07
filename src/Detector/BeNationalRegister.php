<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "be-national-register": serial, mod-97 check (with 2 in front from 2000) and birth date, bis numbers included. */
final class BeNationalRegister extends AbstractDetector
{
    public function id(): string
    {
        return 'be-national-register';
    }

    public function pattern(): string
    {
        return '/\d{2}\.?\d{2}\.?\d{2}[-. ]?\d{3}[-. ]?\d{2}/';
    }

    public function minDigits(): int
    {
        return 11;
    }

    public function normalize(string $candidate): string
    {
        return Check::digitsOnly($candidate);
    }

    public function policy(): Policy
    {
        return Policy::UnlessReference;
    }

    public function keywords(): array
    {
        return ['rijksregisternummer', 'rijksregister', 'registre national', 'numéro de registre national',
            'numéro national', 'nationaal nummer', 'nationalregisternummer', 'insz', 'niss', 'inss', 'ssin',
            'bisnummer', 'bis-nummer', 'numéro bis', 'rrn'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 11) {
            return false;
        }

        $serial = $d[6] * 100 + $d[7] * 10 + $d[8];
        if ($serial === 0 || $serial === 999) {
            return false;
        }

        // Sources: National Register instruction IT000,
        // https://www.rijksregister.fgov.be/sites/default/files/documents/nl/rijksregister/onderrichtingen/IT-lijst/IT000_Rijksregisternummer.pdf
        // and the KSZ-BCSS IdentifyPerson user guide (bis numbers add 40 or 20 to the month).
        $body = (int) substr($normalized, 0, 9);
        $check = $d[9] * 10 + $d[10];
        $year = match ($check) {
            97 - $body % 97 => 1900,
            97 - (2_000_000_000 + $body) % 97 => 2000,
            default => null,
        };
        if ($year === null) {
            return false;
        }

        $year += $d[0] * 10 + $d[1];
        $month = $d[2] * 10 + $d[3];
        $day = $d[4] * 10 + $d[5];
        if ($month >= 40) {
            $month -= 40;
        } elseif ($month >= 20) {
            $month -= 20;
        }
        if ($month > 12 || $day > 31) {
            return false;
        }
        if ($month === 0 || $day === 0) {
            return true;
        }

        return Check::validBirthDate($year, $month, $day);
    }
}
