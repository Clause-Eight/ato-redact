<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "hr-oib": eleven digits with an ISO 7064 MOD 11,10 check digit. */
final class HrOib extends AbstractDetector
{
    public function id(): string
    {
        return 'hr-oib';
    }

    public function pattern(): string
    {
        return '/\d{11}/';
    }

    public function minDigits(): int
    {
        return 11;
    }

    /** About 9 in 100 random eleven-digit numbers pass the check, so an unlabelled one is more likely something else. */
    public function policy(): Policy
    {
        return Policy::WithKeyword;
    }

    public function keywords(): array
    {
        return ['oib'];
    }

    public function valid(string $normalized): bool
    {
        return \strlen($normalized) === 11 && Check::iso7064Mod1110(Check::digits($normalized));
    }
}
