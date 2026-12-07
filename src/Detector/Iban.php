<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "iban": country length, national account layout and the mod-97 check. */
final class Iban extends AbstractDetector
{
    private const LENGTHS = [
        'AD' => 24, 'AT' => 20, 'BE' => 16, 'BG' => 22, 'CH' => 21, 'CY' => 28, 'CZ' => 24, 'DE' => 22, 'DK' => 18,
        'EE' => 20, 'ES' => 24, 'FI' => 18, 'FO' => 18, 'FR' => 27, 'GB' => 22, 'GI' => 23, 'GL' => 18, 'GR' => 27,
        'HR' => 21, 'HU' => 28, 'IE' => 22, 'IS' => 26, 'IT' => 27, 'LI' => 21, 'LT' => 20, 'LU' => 20, 'LV' => 21,
        'MC' => 27, 'MD' => 24, 'ME' => 22, 'MK' => 19, 'MT' => 31, 'NL' => 18, 'NO' => 15, 'PL' => 28, 'PT' => 25,
        'RO' => 24, 'RS' => 22, 'SE' => 24, 'SI' => 19, 'SK' => 24, 'SM' => 27, 'UA' => 29, 'VA' => 22, 'AL' => 28,
        'BA' => 20, 'TR' => 26,
    ];

    private const BBAN = [
        'AD' => '4n4n12c', 'AT' => '5n11n', 'BE' => '3n7n2n', 'BG' => '4a4n2n8c', 'CH' => '5n12c', 'CY' => '3n5n16c',
        'CZ' => '4n6n10n', 'DE' => '8n10n', 'DK' => '4n9n1n', 'EE' => '2n2n11n1n', 'ES' => '4n4n1n1n10n',
        'FI' => '3n11n', 'FO' => '4n9n1n', 'FR' => '5n5n11c2n', 'GB' => '4a6n8n', 'GI' => '4a15c', 'GL' => '4n9n1n',
        'GR' => '3n4n16c', 'HR' => '7n10n', 'HU' => '3n4n1n15n1n', 'IE' => '4a6n8n', 'IS' => '4n2n6n10n',
        'IT' => '1a5n5n12c', 'LI' => '5n12c', 'LT' => '5n11n', 'LU' => '3n13c', 'LV' => '4a13c', 'MC' => '5n5n11c2n',
        'MD' => '2c18c', 'ME' => '3n13n2n', 'MK' => '3n10c2n', 'MT' => '4a5n18c', 'NL' => '4a10n', 'NO' => '4n6n1n',
        'PL' => '8n16n', 'PT' => '4n4n11n2n', 'RO' => '4a16c', 'RS' => '3n13n2n', 'SE' => '3n16n1n', 'SI' => '5n8n2n',
        'SK' => '4n6n10n', 'SM' => '1a5n5n12c', 'UA' => '6n19c', 'VA' => '3n15n', 'AL' => '8n16c', 'BA' => '3n3n8n2n',
        'TR' => '5n1n16c',
    ];

    /** @var array<string, string> */
    private static array $layouts = [];

    public function id(): string
    {
        return 'iban';
    }

    public function pattern(): string
    {
        return '/[a-z]{2}\d{2}(?:[ -]?[a-z0-9]{4}){2,7}(?:[ -]?[a-z0-9]{1,3})?/i';
    }

    public function minDigits(): int
    {
        return 10;
    }

    public function normalize(string $candidate): string
    {
        return strtoupper(str_replace([' ', '-'], '', $candidate));
    }

    public function trimGroups(): bool
    {
        return true;
    }

    public function valid(string $normalized): bool
    {
        $country = substr($normalized, 0, 2);
        if (\strlen($normalized) !== (self::LENGTHS[$country] ?? -1) || ! preg_match(self::layout($country), substr($normalized, 4))) {
            return false;
        }

        $remainder = 0;
        $rearranged = substr($normalized, 4).substr($normalized, 0, 4);
        for ($i = 0, $n = \strlen($rearranged); $i < $n; ++$i) {
            $c = $rearranged[$i];
            $remainder = ctype_digit($c)
                ? ($remainder * 10 + (int) $c) % 97
                : ($remainder * 100 + \ord($c) - 55) % 97;
        }

        return $remainder === 1;
    }

    private static function layout(string $country): string
    {
        return self::$layouts[$country] ??= '/^'.preg_replace_callback(
            '/(\d+)([nac])/',
            static fn (array $m) => ['n' => '[0-9]', 'a' => '[A-Z]', 'c' => '[A-Z0-9]'][$m[2]].'{'.$m[1].'}',
            self::BBAN[$country],
        ).'$/';
    }
}
