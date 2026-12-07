<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "eu-phone": an international number that fits its member state's numbering plan, or a RO/BG national mobile. */
final class EuPhone extends AbstractDetector
{
    // E.164 country codes of the 27 member states; they are prefix-free, so a number has at most one reading.
    private const CALLING_CODES = '(?:3[0-469]|35[1-36-9]|37[0-2]|38[56]|42[01]|4[035689])';

    // National significant number (after the country code, without the trunk 0) of mobile and geographic numbers:
    // leading digits and lengths, not every allocated block. From the national numbering plans notified to ITU-T
    // under Recommendation E.129 (https://www.itu.int/oth/T0202.aspx?parent=T0202), cross-checked with
    // https://en.wikipedia.org/wiki/Telephone_numbers_in_Europe. DE, AT, FI and SE have open plans with variable
    // lengths, so only their ranges are checked.
    private const PLANS = [
        '43' => '1\d{5,12}|[2-7]\d{6,12}',
        '32' => '4[5-9]\d{7}|[1-9]\d{7}',
        '359' => '(?:8[7-9]|98)\d{7}|2\d{6,7}|[3-9]\d{6,7}',
        '385' => '9[1-9]\d{6,7}|[1-5]\d{6,7}',
        '357' => '2[2-6]\d{6}|9[4-9]\d{6}',
        '420' => '[2-7]\d{8}',
        '45' => '[2-9]\d{7}',
        '372' => '5\d{6,7}|8[1-7]\d{6}|[3467]\d{6}',
        '358' => '(?:4\d|50)\d{7,8}|1[3-9]\d{4,8}|[235689]\d{5,9}',
        '33' => '[1-79]\d{8}',
        '49' => '1[5-7]\d{8,9}|[2-9]\d{5,10}',
        '30' => '2\d{9}|69\d{8}',
        '36' => '(?:20|30|31|50|70)\d{7}|1\d{7}|[2-9]\d{7}',
        '353' => '8[3-9]\d{7}|1\d{7}|[2-9]\d{6,8}',
        '39' => '0\d{5,10}|3\d{8,9}',
        '371' => '[26]\d{7}',
        '370' => '[3-6]\d{7}',
        '352' => '6[2-9]1\d{6}|2\d{5,10}|[3-9]\d{5}',
        '356' => '[25789]\d{7}',
        '31' => '6[1-8]\d{7}|[1-57]\d{8}',
        '48' => '[1-9]\d{8}',
        '351' => '2\d{8}|9[1236]\d{7}',
        '40' => '7\d{8}|[23]\d{8}',
        '421' => '[2-59]\d{8}',
        '386' => '[1-7]\d{7}',
        '34' => '[6-9]\d{8}',
        '46' => '7[02369]\d{7}|[1-689]\d{6,8}',
    ];

    public function id(): string
    {
        return 'eu-phone';
    }

    public function pattern(): string
    {
        return '/(?:\+|\b00)'.self::CALLING_CODES.'(?:[ .-]?\(0\))?(?:[ .-]?\(?\d{1,4}\)?){2,7}'
            .'|\b0(?:7\d{2}|8[789]\d)[ .-]?\d{3}[ .-]?\d{3}\b/';
    }

    public function minDigits(): int
    {
        return 4;
    }

    /** Keeps the digits and a leading +, turns a 00 prefix into +, drops a "(0)" trunk prefix after the country code. */
    public function normalize(string $candidate): string
    {
        $at = strpos($candidate, '(0)');
        if ($at !== false) {
            $candidate = substr_replace($candidate, '', $at, 3);
        }
        $out = preg_replace('/[^+0-9]+/', '', $candidate);

        return str_starts_with($out, '00') ? '+'.substr($out, 2) : $out;
    }

    public function policy(): Policy
    {
        return Policy::UnlessReference;
    }

    public function keywords(): array
    {
        return ['phone', 'tel', 'telefon', 'telephone', 'mobile', 'mobil', 'gsm', 'телефон'];
    }

    public function trimGroups(): bool
    {
        return true;
    }

    public function valid(string $normalized): bool
    {
        if (! str_starts_with($normalized, '+')) {
            return preg_match('/^0(?:7\d{8}|8[789]\d{7})$/D', $normalized) === 1;
        }

        $digits = substr($normalized, 1);
        for ($n = 2; $n <= 3 && $n < \strlen($digits); ++$n) {
            $plan = self::PLANS[substr($digits, 0, $n)] ?? null;
            if ($plan !== null) {
                return preg_match('/^(?:'.$plan.')$/D', substr($digits, $n)) === 1;
            }
        }

        return false;
    }
}
