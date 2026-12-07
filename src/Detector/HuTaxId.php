<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "hu-tax-id": starts with 8, digits 2-6 are days since 1 January 1867, check digit mod 11. */
final class HuTaxId extends AbstractDetector
{
    public function id(): string
    {
        return 'hu-tax-id';
    }

    public function pattern(): string
    {
        return '/8\d{9}/';
    }

    public function minDigits(): int
    {
        return 10;
    }

    public function policy(): Policy
    {
        return Policy::UnlessReference;
    }

    public function keywords(): array
    {
        return ['adóazonosító', 'adoazonosito', 'tax_id', 'taxid', 'tax_number', 'taxnumber'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 10 || $d[0] !== 8) {
            return false;
        }

        $days = (int) substr($normalized, 1, 5);
        if ($days === 0 || $days > self::daysSinceEpoch()) {
            return false;
        }

        $check = Check::weightedSum($d, [1, 2, 3, 4, 5, 6, 7, 8, 9]) % 11;

        return $check !== 10 && $check === $d[9];
    }

    private static function daysSinceEpoch(): int
    {
        static $days = [];

        return $days[Check::today()] ??= (new \DateTimeImmutable('1867-01-01'))->diff(new \DateTimeImmutable((string) Check::today()))->days;
    }
}
