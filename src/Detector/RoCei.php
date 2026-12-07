<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "ro-cei": two-letter series and seven digits; there is no control digit, so it needs a keyword. */
final class RoCei extends AbstractDetector
{
    public function id(): string
    {
        return 'ro-cei';
    }

    public function pattern(): string
    {
        return '/[A-Z]{2} ?\d{7}/';
    }

    public function minDigits(): int
    {
        return 7;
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
        return [
            'carte electronică de identitate', 'carte electronica de identitate', 'cartea electronică de identitate',
            'cartea electronica de identitate', 'nr. document', 'nr document', 'număr document', 'numar document', 'seria cei', 'serie cei', 'nr. cei', 'nr cei',
        ];
    }

    public function valid(string $normalized): bool
    {
        return \strlen($normalized) === 9
            && $normalized[0] >= 'A' && $normalized[0] <= 'Z'
            && $normalized[1] >= 'A' && $normalized[1] <= 'Z'
            && ctype_digit(substr($normalized, 2));
    }
}
