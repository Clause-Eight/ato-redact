<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "es-cadastral-reference": both check letters (weights 13 … 1, mod 23) of the parcel and property. */
final class EsCadastralReference extends AbstractDetector
{
    private const LETTERS = 'MQWERTYUIOPASDFGHJKLBZX';

    // Letters count from A = 1 with Ñ after N (https://www.catastro.hacienda.gob.es/documentos/05042010_P.pdf).
    private const ALPHABET = 'ABCDEFGHIJKLMNÑOPQRSTUVWXYZ';

    private const WEIGHTS = [13, 15, 12, 5, 4, 17, 9, 21, 3, 7, 1];

    public function id(): string
    {
        return 'es-cadastral-reference';
    }

    public function pattern(): string
    {
        return '/\d{7} ?[A-Z]{2}\d{4}[A-Z] ?\d{4} ?[A-Z]{2}|\d{5}[A-Z]\d{8} ?\d{4} ?[A-Z]{2}/';
    }

    public function minDigits(): int
    {
        return 15;
    }

    public function normalize(string $candidate): string
    {
        return str_replace(' ', '', $candidate);
    }

    public function policy(): Policy
    {
        return Policy::UnlessReference;
    }

    public function keywords(): array
    {
        return ['referencia catastral', 'ref. catastral', 'ref catastral', 'refcatastral', 'catastro'];
    }

    public function valid(string $normalized): bool
    {
        if (\strlen($normalized) !== 20) {
            return false;
        }

        $property = substr($normalized, 14, 4);

        return $normalized[18] === self::letter(substr($normalized, 0, 7).$property)
            && $normalized[19] === self::letter(substr($normalized, 7, 7).$property);
    }

    private static function letter(string $part): string
    {
        $sum = 0;
        foreach (mb_str_split($part) as $i => $c) {
            $pos = mb_strpos(self::ALPHABET, $c);
            $v = ctype_digit($c) ? (int) $c : ($pos === false ? 0 : $pos + 1);
            $sum += self::WEIGHTS[$i] * $v;
        }

        return self::LETTERS[$sum % 23];
    }
}
