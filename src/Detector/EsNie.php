<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "es-nie": X, Y or Z (read as 0, 1, 2), seven digits and the DNI mod-23 check letter. */
final class EsNie extends AbstractDetector
{
    public function id(): string
    {
        return 'es-nie';
    }

    public function pattern(): string
    {
        return '/[XYZ][- ]?\d{7}[- ]?[A-Z]/';
    }

    public function minDigits(): int
    {
        return 7;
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
        return ['nie', 'n.i.e.', 'número de identidad de extranjero', 'número de identificación de extranjero'];
    }

    public function valid(string $normalized): bool
    {
        if (\strlen($normalized) !== 9) {
            return false;
        }

        $i = strpos('XYZ', $normalized[0]);

        return $i !== false && EsDni::validDni($i.substr($normalized, 1));
    }
}
