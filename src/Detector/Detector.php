<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/**
 * One kind of identifier. The built-in ones are ports of the ATO detectors of the same id, tested against ATO's
 * verdicts; apps add their own by implementing this interface, usually through AbstractDetector.
 *
 * @api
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
