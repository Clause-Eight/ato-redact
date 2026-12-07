<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "passport": fits an issuing state's passport number layout; a German check digit is verified. */
final class Passport extends AbstractDetector
{
    // Layouts from Microsoft Purview's sensitive information type reference
    // (https://learn.microsoft.com/en-us/purview/sit-defn-<country>-passport-number), the German serial alphabet
    // from "Die alphanumerische Seriennummer im neuen Personalausweis", NL from RvIG "Kenmerken paspoorten en
    // identiteitskaarten model 2014", CH (2010 passport only) from fedpol via travelnews.ch, 21 March 2024.
    private const LAYOUTS = [
        'AT EE SK' => '[A-Z][0-9]{7}',
        'PT' => '[A-Z][0-9]{6}',
        'CY' => '[A-Z][0-9]{6,8}',
        'BE' => '[A-Z]{2}[0-9]{6}',
        'FI GR PL' => '[A-Z]{2}[0-9]{7}',
        'HU SK' => '[A-Z]{2}[0-9]{6,7}',
        'SI' => 'P[A-Z][0-9]{7}',
        'IE IT LV' => '[A-Z0-9]{2}[0-9]{7}',
        'ES' => '[A-Z0-9]{2,3}[0-9]{6}',
        'FR' => '[0-9]{2}[A-Z]{2}[0-9]{5}',
        'LT' => '[A-Z0-9]{8}',
        'GB' => '[A-Z0-9][0-9]{8}',
        'BG DK HR RO' => '[0-9]{9}',
        'CZ SE RO' => '[0-9]{8}',
        'MT' => '[0-9]{7}',
        'DE' => '[CFGHJK][0-9CFGHJKLMNPRTVWXYZ]{8}',
        'NL' => '[A-NP-Z]{2}[0-9A-NP-Z]{6}[0-9]',
        'CH' => 'X[0-9]{7}',
    ];

    private const DE_FIRST = 'CFGHJK';

    private const DE_ALPHABET = '0123456789CFGHJKLMNPRTVWXYZ';

    public function id(): string
    {
        return 'passport';
    }

    public function pattern(): string
    {
        return '/[A-Z] [0-9]{7}|[A-Z0-9]{7,10}/';
    }

    public function minDigits(): int
    {
        return 1;
    }

    public function normalize(string $candidate): string
    {
        return str_replace(' ', '', $candidate);
    }

    public function policy(): Policy
    {
        return Policy::WithKeyword;
    }

    public function keywords(): array
    {
        return ['passport no', 'passportno', 'passportnumber', 'passportnr', 'passnr', 'pass nr', 'reisepassnr', 'reisepass nr', 'n° de passeport', 'nr paszportu', 'číslo cestovního pasu', 'номер на паспорта', 'αρ. διαβατηρίου'];
    }

    public function valid(string $normalized): bool
    {
        $length = \strlen($normalized);
        if ($length < 7 || $length > 10 || strpbrk($normalized, '0123456789') === false) {
            return false;
        }

        if ($length === 10) {
            return self::validGermanWithCheck($normalized);
        }

        return preg_match('/^(?:'.implode('|', self::LAYOUTS).')$/D', $normalized) === 1;
    }

    private static function validGermanWithCheck(string $s): bool
    {
        if (! str_contains(self::DE_FIRST, $s[0]) || ! ctype_digit($s[9])) {
            return false;
        }
        for ($i = 1; $i < 9; ++$i) {
            if (! str_contains(self::DE_ALPHABET, $s[$i])) {
                return false;
            }
        }

        return Check::icaoCheckDigit(substr($s, 0, 9)) === (int) $s[9];
    }
}
