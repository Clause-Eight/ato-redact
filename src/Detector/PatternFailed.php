<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** A detector pattern could not run (PCRE backtrack or JIT stack limit, bad UTF-8). Names the pattern, never the text. */
final class PatternFailed extends \RuntimeException
{
    public static function last(string $pattern): self
    {
        return new self(\sprintf('pattern %s failed: %s', $pattern, preg_last_error_msg()));
    }
}
