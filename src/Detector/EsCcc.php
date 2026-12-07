<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "es-ccc": both mod-11 check digits (bank and branch, then account number). */
final class EsCcc extends AbstractDetector
{
    public function id(): string
    {
        return 'es-ccc';
    }

    public function pattern(): string
    {
        return '/\d{4}[ -]?\d{4}[ -]?\d{2}[ -]?(?:\d{10}|\d{5}[ -]\d{5})/';
    }

    public function minDigits(): int
    {
        return 20;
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
        return ['ccc', 'código cuenta cliente', 'codigo cuenta cliente', 'cuenta corriente', 'número de cuenta', 'numero de cuenta', 'nº de cuenta'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 20) {
            return false;
        }

        return $d[8] === self::checkDigit([0, 0, ...\array_slice($d, 0, 8)]) && $d[9] === self::checkDigit(\array_slice($d, 10));
    }

    /** @param list<int> $d */
    private static function checkDigit(array $d): int
    {
        $sum = 0;
        $w = 1;
        foreach ($d as $x) {
            $sum += $x * $w;
            $w = $w * 2 % 11;
        }

        return match ($c = 11 - $sum % 11) {
            11 => 0,
            10 => 1,
            default => $c,
        };
    }
}
