<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact;

use ClauseEight\AtoRedact\Detector\PatternFailed;

/**
 * Masking failed. The message says where, safe to log: it never holds the text being masked or the message of the
 * exception behind it, which may quote that text. The cause is not chained for the same reason.
 */
final class RedactionFailed extends \RuntimeException
{
    public static function inDetector(string $id, \Throwable $cause): self
    {
        return new self(\sprintf('detector %s: %s', $id, self::describe($cause)));
    }

    /** What went wrong, without the text: a pattern failure's own message, else the exception class and its place. */
    public static function describe(\Throwable $e): string
    {
        return match (true) {
            $e instanceof self, $e instanceof PatternFailed => $e->getMessage(),
            default => \sprintf('%s at %s:%d', $e::class, basename($e->getFile()), $e->getLine()),
        };
    }
}
