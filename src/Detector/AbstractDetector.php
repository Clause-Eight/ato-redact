<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/**
 * Base for a detector, built-in or custom: implement id(), pattern() and valid(), override the rest as needed.
 *
 * @api
 */
abstract class AbstractDetector implements Detector
{
    public function minDigits(): int
    {
        return 0;
    }

    public function needs(): ?string
    {
        return null;
    }

    public function normalize(string $candidate): string
    {
        return $candidate;
    }

    public function policy(): Policy
    {
        return Policy::Always;
    }

    public function keywords(): array
    {
        return [];
    }

    public function trimGroups(): bool
    {
        return false;
    }
}
