<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "es-dni": eight digits and the mod-23 check letter. */
final class EsDni extends AbstractDetector
{
    private const LETTERS = 'TRWAGMYFPDXBNJZSQVHLCKE';

    public function id(): string
    {
        return 'es-dni';
    }

    public function pattern(): string
    {
        return '/\d{8}[- ]?[A-Z]/';
    }

    public function minDigits(): int
    {
        return 8;
    }

    public function normalize(string $candidate): string
    {
        return str_replace(['-', ' '], '', $candidate);
    }

    public function policy(): Policy
    {
        return Policy::UnlessReference;
    }

    public function keywords(): array
    {
        return ['dni', 'd.n.i.', 'nif', 'documento nacional de identidad'];
    }

    public function valid(string $normalized): bool
    {
        return self::validDni($normalized);
    }

    public static function validDni(string $s): bool
    {
        if (\strlen($s) !== 9 || ! ctype_digit(substr($s, 0, 8))) {
            return false;
        }

        return self::LETTERS[(int) substr($s, 0, 8) % 23] === $s[8];
    }
}
