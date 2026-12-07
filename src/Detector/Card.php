<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "card": a known brand prefix, a length the brand issues and the Luhn check. PCI DSS 3.4. */
final class Card extends AbstractDetector
{
    /** @var list<array{int, int, int, list<int>}> low, high, prefix digits, lengths */
    private const RANGES = [
        [4, 4, 1, [13, 16]],
        [51, 55, 2, [16]],
        [2221, 2720, 4, [16]],
        [34, 34, 2, [15]],
        [37, 37, 2, [15]],
        [6011, 6011, 4, [16, 19]],
        [644, 649, 3, [16, 19]],
        [65, 65, 2, [16, 19]],
        [3528, 3589, 4, [16, 17, 18, 19]],
        [50, 50, 2, [12, 13, 14, 15, 16, 17, 18, 19]],
        [56, 69, 2, [12, 13, 14, 15, 16, 17, 18, 19]],
    ];

    public function id(): string
    {
        return 'card';
    }

    public function pattern(): string
    {
        return '/\d{4}[ -]?\d{6}[ -]?\d{5}|\d{4}(?:[ -]?\d{4}){2}(?:[ -]?\d{1,4}){1,2}/';
    }

    public function minDigits(): int
    {
        return 12;
    }

    public function normalize(string $candidate): string
    {
        return Check::digitsOnly($candidate);
    }

    public function trimGroups(): bool
    {
        return true;
    }

    public function keywords(): array
    {
        return ['card', 'pan', 'cc_number', 'ccnumber', 'credit', 'debit', 'visa', 'mastercard', 'maestro', 'amex'];
    }

    public function valid(string $normalized): bool
    {
        $length = \strlen($normalized);
        if ($length < 12 || $length > 19 || ! ctype_digit($normalized) || ! Check::luhn($normalized)) {
            return false;
        }

        foreach (self::RANGES as [$low, $high, $digits, $lengths]) {
            $prefix = (int) substr($normalized, 0, $digits);
            if ($prefix >= $low && $prefix <= $high && \in_array($length, $lengths, true)) {
                return true;
            }
        }

        return false;
    }
}
