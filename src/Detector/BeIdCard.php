<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "be-id-card": twelve digits whose last two are the first ten mod 97 (97 for 0). */
final class BeIdCard extends AbstractDetector
{
    public function id(): string
    {
        return 'be-id-card';
    }

    public function pattern(): string
    {
        return '/\d{3}-?\d{7}-?\d{2}/';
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
        return Policy::WithKeyword;
    }

    public function keywords(): array
    {
        return ['eid-kaartnummer', 'kaartnummer identiteitskaart', "numéro de la carte d'identité électronique", 'numéro de carte eid', 'carte eid', 'eid-kaart', 'eid card number', 'belgian eid'];
    }

    public function valid(string $normalized): bool
    {
        $d = Check::digits($normalized);
        if ($d === null || \count($d) !== 12) {
            return false;
        }

        $rem = (int) substr($normalized, 0, 10) % 97;

        return ($rem === 0 ? 97 : $rem) === $d[10] * 10 + $d[11];
    }
}
