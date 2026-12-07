<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "ie-ppsn": seven digits weighted 8 to 2 plus the second letter weighted 9, mod 23 check letter. */
final class IePpsn extends AbstractDetector
{
    public function id(): string
    {
        return 'ie-ppsn';
    }

    public function pattern(): string
    {
        return '/\d{7}[A-W][ABHWTX]?/';
    }

    public function minDigits(): int
    {
        return 7;
    }

    public function policy(): Policy
    {
        return Policy::UnlessReference;
    }

    public function keywords(): array
    {
        return ['ppsn', 'pps', 'pps no', 'pps number', 'ppsno', 'personal public service', 'uimhir phearsanta seirbhíse poiblí'];
    }

    public function valid(string $normalized): bool
    {
        $len = \strlen($normalized);
        if ($len !== 8 && $len !== 9) {
            return false;
        }

        $d = Check::digits(substr($normalized, 0, 7));
        if ($d === null) {
            return false;
        }

        $sum = Check::weightedSum($d, [8, 7, 6, 5, 4, 3, 2]);
        if ($len === 9) {
            // W, T and X (older numbers) do not count in the check; A, B and H do, by their place in the alphabet.
            $second = $normalized[8];
            if ($second === 'A' || $second === 'B' || $second === 'H') {
                $sum += (\ord($second) - \ord('A') + 1) * 9;
            } elseif ($second !== 'W' && $second !== 'T' && $second !== 'X') {
                return false;
            }
        }

        $rem = $sum % 23;

        return ($rem === 0 ? 'W' : \chr(\ord('A') + $rem - 1)) === $normalized[7];
    }
}
