<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "pt-niss": eleven digits starting with 1 or 2; the last is 9 minus the weighted sum (29 … 2) mod 10. */
final class PtNiss extends AbstractDetector
{
    // Unpublished rule, as implemented by https://github.com/masterzdran/document-number-validator and
    // https://gist.github.com/dreispt/024dd11c160af58268e2b44019080bbf
    private const WEIGHTS = [29, 23, 19, 17, 13, 11, 7, 5, 3, 2];

    public function id(): string
    {
        return 'pt-niss';
    }

    public function pattern(): string
    {
        return '/[12]\d{10}/';
    }

    public function minDigits(): int
    {
        return 11;
    }

    public function policy(): Policy
    {
        return Policy::UnlessReference;
    }

    public function keywords(): array
    {
        return ['niss', 'número de identificação de segurança social', 'numero de identificacao de seguranca social', 'n.º de segurança social', 'nº segurança social', 'número da segurança social', 'numero da seguranca social'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 11 || $d[0] !== 1 && $d[0] !== 2) {
            return false;
        }

        return 9 - Check::weightedSum($d, self::WEIGHTS) % 10 === $d[10];
    }
}
