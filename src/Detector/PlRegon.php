<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "pl-regon": nine or fourteen digits with mod-11 check digits (10 written as 0) over the first nine and all thirteen. */
final class PlRegon extends AbstractDetector
{
    // Source: https://pl.wikipedia.org/wiki/REGON, describing the rules of the GUS business register.
    private const WEIGHTS_9 = [8, 9, 2, 3, 4, 5, 6, 7];

    private const WEIGHTS_14 = [2, 4, 8, 5, 0, 9, 7, 3, 6, 1, 2, 4, 8];

    public function id(): string
    {
        return 'pl-regon';
    }

    public function pattern(): string
    {
        return '/\d{9}(?:\d{5})?/';
    }

    public function minDigits(): int
    {
        return 9;
    }

    public function policy(): Policy
    {
        return Policy::WithKeyword;
    }

    public function keywords(): array
    {
        return ['regon', 'numer regon', 'nr regon'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 9 && \count($d) !== 14) {
            return false;
        }

        if (! self::checks($d, self::WEIGHTS_9)) {
            return false;
        }

        return \count($d) === 9 || self::checks($d, self::WEIGHTS_14);
    }

    /**
     * @param list<int> $d
     * @param list<int> $weights
     */
    private static function checks(array $d, array $weights): bool
    {
        return Check::weightedSum($d, $weights) % 11 % 10 === $d[\count($weights)];
    }
}
