<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "fr-id-card": month of issue (1995 card) or mixed letters and digits (2021 card); no control digit. */
final class FrIdCard extends AbstractDetector
{
    public function id(): string
    {
        return 'fr-id-card';
    }

    public function pattern(): string
    {
        return '/[0-9]{4}[0-9A-Z]{3}[0-9]{5}|[0-9A-Z]{9}/';
    }

    public function policy(): Policy
    {
        return Policy::WithKeyword;
    }

    public function keywords(): array
    {
        return ["numéro de carte d'identité", "numéro de la carte d'identité", 'numéro cni', 'n° cni', 'no cni'];
    }

    public function valid(string $normalized): bool
    {
        switch (\strlen($normalized)) {
            case 12:
                $d = Check::digits(substr($normalized, 0, 4));
                if ($d === null || $d[2] * 10 + $d[3] < 1 || $d[2] * 10 + $d[3] > 12) {
                    return false;
                }

                return Check::digits(substr($normalized, 7)) !== null;
            case 9:
                return strpbrk($normalized, '0123456789') !== false && trim($normalized, '0123456789') !== '';
        }

        return false;
    }
}
