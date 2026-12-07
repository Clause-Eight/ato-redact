<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "cz-bank-account": prefix and root pass the mod-11 check and the bank code is assigned by the ČNB. */
final class CzBankAccount extends AbstractDetector
{
    // Source: ČNB decree 169/2011 (https://www.cnb.cz/cs/platebni-styk/ucty-kody-bank/) and the bank code list,
    // https://www.cnb.cz/cs/platebni-styk/.galleries/ucty_kody_bank/download/kody_bank_CR.csv
    private const BANK_CODES = [
        '0100', '0300', '0600', '0710', '0800', '2010', '2020', '2060', '2070', '2100', '2200', '2220', '2250', '2260',
        '2275', '2600', '2700', '3030', '3050', '3060', '3500', '4000', '4300', '5500', '5800', '6000', '6100', '6200',
        '6210', '6300', '6700', '6800', '7910', '7950', '7960', '7970', '7990', '8030', '8040', '8060', '8090', '8150',
        '8190', '8198', '8199', '8200', '8220', '8230', '8240', '8250', '8255', '8265', '8270', '8280', '8293', '8299',
        '8500',
    ];

    private const WEIGHTS = [6, 3, 7, 9, 10, 5, 8, 4, 2, 1];

    public function id(): string
    {
        return 'cz-bank-account';
    }

    public function pattern(): string
    {
        return '/(?:\d{1,6}-)?\d{2,10}\/\d{4}/';
    }

    public function minDigits(): int
    {
        return 6;
    }

    public function policy(): Policy
    {
        return Policy::UnlessReference;
    }

    public function keywords(): array
    {
        return ['číslo účtu', 'cislo uctu', 'č. ú.', 'č.ú.', 'bankovní účet', 'bankovni ucet'];
    }

    public function valid(string $normalized): bool
    {
        $parts = explode('/', $normalized, 2);
        if (\count($parts) !== 2 || ! \in_array($parts[1], self::BANK_CODES, true)) {
            return false;
        }

        $number = explode('-', $parts[0], 2);
        [$prefix, $root] = \count($number) === 2 ? $number : ['', $parts[0]];

        return trim($root, '0') !== '' && self::part($prefix) && self::part($root);
    }

    private static function part(string $s): bool
    {
        if (\strlen($s) > \count(self::WEIGHTS)) {
            return false;
        }

        $d = Check::digits(str_pad($s, \count(self::WEIGHTS), '0', STR_PAD_LEFT));

        return $d !== null && Check::weightedSum($d, self::WEIGHTS) % 11 === 0;
    }
}
