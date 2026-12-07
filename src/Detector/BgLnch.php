<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "bg-lnch": ten digits, check digit from weights 21,19,17,13,11,9,7,3,1 mod 10. */
final class BgLnch extends AbstractDetector
{
    private const WEIGHTS = [21, 19, 17, 13, 11, 9, 7, 3, 1];

    public function id(): string
    {
        return 'bg-lnch';
    }

    public function pattern(): string
    {
        return '/\d{10}/';
    }

    public function minDigits(): int
    {
        return 10;
    }

    public function policy(): Policy
    {
        return Policy::WithKeyword;
    }

    public function keywords(): array
    {
        return ['lnch', 'лнч'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 10) {
            return false;
        }

        return Check::weightedSum($d, self::WEIGHTS) % 10 === $d[9];
    }
}
