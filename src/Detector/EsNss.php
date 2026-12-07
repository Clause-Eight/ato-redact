<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "es-nss": province code (01-53, 66) and mod-97 check digits. */
final class EsNss extends AbstractDetector
{
    public function id(): string
    {
        return 'es-nss';
    }

    public function pattern(): string
    {
        return '/\d{2}[ \/-]?\d{8}[ \/-]?\d{2}/';
    }

    public function minDigits(): int
    {
        return 12;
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
        return ['nss', 'naf', 'nuss', 'número de la seguridad social', 'número de afiliación', 'seguridad social'];
    }

    public function valid(string $normalized): bool
    {
        if (\strlen($normalized) !== 12 || ! ctype_digit($normalized)) {
            return false;
        }

        $province = (int) substr($normalized, 0, 2);
        if (! ($province >= 1 && $province <= 53 || $province === 66)) {
            return false;
        }

        // Sequences below 10,000,000 (older numbers) use province * 10,000,000 instead
        // (https://intervia.com/doc/validar-numeros-de-la-seguridad-social/).
        $seq = (int) substr($normalized, 2, 8);
        $n = $seq < 10_000_000 ? $province * 10_000_000 + $seq : $province * 100_000_000 + $seq;

        return $n % 97 === (int) substr($normalized, 10);
    }
}
