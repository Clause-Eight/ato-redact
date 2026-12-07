<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/**
 * One kind of identifier, ported from the ATO detector of the same id and tested against ATO's verdicts.
 */
interface Detector
{
    public function id(): string;

    /** PCRE pattern for candidates. Matches inside a longer token are discarded by the redactor. */
    public function pattern(): string;

    /** Digits a string needs before the pattern is worth running. */
    public function minDigits(): int;

    /** A literal the string must contain, or null. */
    public function needs(): ?string;

    public function normalize(string $candidate): string;

    public function valid(string $normalized): bool;

    public function policy(): Policy;

    /** @return list<string> lower-case words that label this identifier */
    public function keywords(): array;

    /** Retry a failed candidate without its last space- or dash-separated group. */
    public function trimGroups(): bool;
}
