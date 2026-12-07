<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "gr-id-card": one Greek letter or two of the shared Greek/Latin series, then six digits; no control digit. */
final class GrIdCard extends AbstractDetector
{
    private const LOOK_ALIKE = [
        'Α' => 'A', 'Β' => 'B', 'Ε' => 'E', 'Ζ' => 'Z', 'Η' => 'H', 'Ι' => 'I', 'Κ' => 'K',
        'Μ' => 'M', 'Ν' => 'N', 'Ο' => 'O', 'Ρ' => 'P', 'Τ' => 'T', 'Υ' => 'Y', 'Χ' => 'X',
        '-' => '', ' ' => '',
    ];

    private const SERIES = 'ABEZHIKMNOPTYX';

    public function id(): string
    {
        return 'gr-id-card';
    }

    public function pattern(): string
    {
        return '/[A-ZΑ-Ω]{1,2}[- ]?[0-9]{6}/u';
    }

    public function minDigits(): int
    {
        return 6;
    }

    public function normalize(string $candidate): string
    {
        return strtr($candidate, self::LOOK_ALIKE);
    }

    public function policy(): Policy
    {
        return Policy::WithKeyword;
    }

    public function keywords(): array
    {
        return ['αριθμός αστυνομικής ταυτότητας', 'αρ. αστυνομικής ταυτότητας', 'αστυνομική ταυτότητα', 'αστυνομικής ταυτότητας', 'greek id card', 'greek identity card'];
    }

    public function valid(string $normalized): bool
    {
        $letters = rtrim($normalized, '0123456789');
        if (\strlen($normalized) - \strlen($letters) !== 6) {
            return false;
        }

        $runes = mb_str_split($letters);

        return match (\count($runes)) {
            1 => self::isGreekCapital($runes[0]) || str_contains(self::SERIES, $runes[0]),
            2 => str_contains(self::SERIES, $runes[0]) && str_contains(self::SERIES, $runes[1]),
            default => false,
        };
    }

    private static function isGreekCapital(string $r): bool
    {
        $cp = mb_ord($r);

        return $cp !== false && $cp >= 0x391 && $cp <= 0x3A9 && $cp !== 0x3A2;
    }
}
