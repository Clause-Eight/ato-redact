<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "es-cups": ES prefix and two check letters (sixteen digits mod 529, as two base-23 digits). */
final class EsCups extends AbstractDetector
{
    private const LETTERS = 'TRWAGMYFPDXBNJZSQVHLCKE';

    public function id(): string
    {
        return 'es-cups';
    }

    public function pattern(): string
    {
        return '/ES ?\d{4} ?\d{4} ?\d{4} ?\d{4} ?[A-Z]{2}(?: ?\d[FPRCXYZ])?/';
    }

    public function minDigits(): int
    {
        return 16;
    }

    public function needs(): ?string
    {
        return 'ES';
    }

    public function normalize(string $candidate): string
    {
        return str_replace(' ', '', $candidate);
    }

    public function keywords(): array
    {
        return ['cups', 'código cups', 'codigo cups', 'punto de suministro', 'código de suministro'];
    }

    public function valid(string $normalized): bool
    {
        $len = \strlen($normalized);
        if ($len !== 20 && $len !== 22 || ! str_starts_with($normalized, 'ES')) {
            return false;
        }

        $number = substr($normalized, 2, 16);
        if (! ctype_digit($number)) {
            return false;
        }

        $r = (int) $number % 529;

        return $normalized[18] === self::LETTERS[intdiv($r, 23)] && $normalized[19] === self::LETTERS[$r % 23];
    }
}
