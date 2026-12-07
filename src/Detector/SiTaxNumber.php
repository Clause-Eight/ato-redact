<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "si-tax-number": eight digits, the first seven weighted 8 down to 2; check is 11 minus the sum mod 11 (10 as 0, remainder 0 not issued). */
final class SiTaxNumber extends AbstractDetector
{
    // Sources: https://www.oecd.org/tax/automatic-exchange/crs-implementation-and-assistance/tax-identification-numbers/Slovenia-TIN.pdf
    // and the European Commission's TIN-on-the-Web checkTinService,
    // https://taxation-customs.ec.europa.eu/online-services/online-services-and-databases-taxation/taxpayer-identification-number-tin_en
    private const WEIGHTS = [8, 7, 6, 5, 4, 3, 2];

    public function id(): string
    {
        return 'si-tax-number';
    }

    public function pattern(): string
    {
        return '/[1-9]\d{7}/';
    }

    public function minDigits(): int
    {
        return 8;
    }

    /** About 10 in 100 random eight-digit numbers pass the check, so an unlabelled one is more likely something else. */
    public function policy(): Policy
    {
        return Policy::WithKeyword;
    }

    public function keywords(): array
    {
        return ['davčna številka', 'davcna stevilka', 'davčna št.', 'davcna st.'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 8 || $d[0] === 0) {
            return false;
        }

        $rem = Check::weightedSum($d, self::WEIGHTS) % 11;

        return $rem !== 0 && (11 - $rem) % 10 === $d[7];
    }
}
