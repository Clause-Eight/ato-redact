<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "cy-tic": eight digits starting 0, 6 or 9 and a check letter (odd places substituted, sum mod 26). */
final class CyTic extends AbstractDetector
{
    // Source: European Commission TIN-on-the-Web syntax check, checkTinService,
    // https://taxation-customs.ec.europa.eu/online-services/online-services-and-databases-taxation/taxpayer-identification-number-tin_en
    private const ODD = [1, 0, 5, 7, 9, 13, 15, 17, 19, 21];

    public function id(): string
    {
        return 'cy-tic';
    }

    public function pattern(): string
    {
        return '/[069]\d{7}[A-Z]/';
    }

    public function minDigits(): int
    {
        return 8;
    }

    public function policy(): Policy
    {
        return Policy::UnlessReference;
    }

    public function keywords(): array
    {
        return ['tic', 'tax identification code', 'αριθμός φορολογικής ταυτότητας', 'αρ. φορολογικής ταυτότητας', 'φορολογική ταυτότητα', 'αφτ', 'α.φ.τ.'];
    }

    public function valid(string $normalized): bool
    {
        if (\strlen($normalized) !== 9 || $normalized[8] < 'A' || $normalized[8] > 'Z') {
            return false;
        }

        $d = Check::digits(substr($normalized, 0, 8));
        if ($d === null || ! \in_array($d[0], [0, 6, 9], true)) {
            return false;
        }

        $sum = 0;
        foreach ($d as $i => $x) {
            $sum += $i % 2 === 0 ? self::ODD[$x] : $x;
        }

        return \ord($normalized[8]) - \ord('A') === $sum % 26;
    }
}
