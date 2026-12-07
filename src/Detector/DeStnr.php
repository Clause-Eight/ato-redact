<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "de-stnr": a state's Steuernummer layout, and the state code of the thirteen-digit federal form. */
final class DeStnr extends AbstractDetector
{
    // Two-digit state codes of the federal form; Bayern (9) and Nordrhein-Westfalen (5) use one digit.
    // Sources: https://de.wikipedia.org/wiki/Steuernummer and
    // https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/de/stnr.py
    private const STATES = ['10', '11', '21', '22', '23', '24', '26', '27', '28', '30', '31', '32', '40', '41'];

    public function id(): string
    {
        return 'de-stnr';
    }

    public function pattern(): string
    {
        return '/\d{2,3}\/\d{3}\/\d{5}|\d{3}\/\d{4}\/\d{4}|\d{5}\/\d{5}|\d{13}|\d{10,11}/';
    }

    public function minDigits(): int
    {
        return 10;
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
        return ['st.-nr', 'st.nr', 'stnr', 'steuer-nr', 'steuernr', 'german tax number'];
    }

    public function valid(string $normalized): bool
    {
        if ($normalized !== '' && ! ctype_digit($normalized)) {
            return false;
        }

        return match (\strlen($normalized)) {
            10, 11 => true,
            13 => $normalized[4] === '0'
                && ($normalized[0] === '9' || $normalized[0] === '5' || \in_array(substr($normalized, 0, 2), self::STATES, true)),
            default => false,
        };
    }
}
