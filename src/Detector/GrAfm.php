<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "gr-afm": nine digits, the first eight weighted 2^8 … 2^1, sum mod 11 mod 10 is the ninth. */
final class GrAfm extends AbstractDetector
{
    public function id(): string
    {
        return 'gr-afm';
    }

    public function pattern(): string
    {
        return '/\d{9}/';
    }

    public function minDigits(): int
    {
        return 9;
    }

    /** About 10 in 100 random nine-digit numbers pass the check, so an unlabelled one is more likely something else. */
    public function policy(): Policy
    {
        return Policy::WithKeyword;
    }

    public function keywords(): array
    {
        return ['αφμ', 'α.φ.μ.', 'afm', 'αριθμός φορολογικού μητρώου'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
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
}
