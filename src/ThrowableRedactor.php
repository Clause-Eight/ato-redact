<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact;

/**
 * Returns a copy of an exception whose message, and those of its previous exceptions, are redacted, with call
 * arguments removed from its trace. The original is left untouched, so code that rethrows it is not affected.
 *
 * GDPR: exception messages are a common way personal data reaches logs ("Duplicate entry 'name@domain.eu' for
 * key ..."), and trace arguments can carry whole request bodies. Subclass properties (a failed query and its
 * parameters, for example) are not copied.
 */
final class ThrowableRedactor
{
    public function __construct(
        private readonly Redactor $redactor,
    ) {
    }

    public function redact(\Throwable $e): \Throwable
    {
        $message = $this->redactor->redactString($e->getMessage());
        $previous = $e->getPrevious() === null ? null : $this->redact($e->getPrevious());
        $trace = array_map(static function (array $frame): array {
            unset($frame['args']);

            return $frame;
        }, $e->getTrace());

        if ($message === $e->getMessage() && $previous === $e->getPrevious() && $trace === $e->getTrace()) {
            return $e;
        }

        try {
            $copy = (new \ReflectionClass($e))->newInstanceWithoutConstructor();
        } catch (\ReflectionException) {
            $copy = new \RuntimeException('', (int) $e->getCode());
            $message = $e::class.': '.$message;
        }

        $base = $copy instanceof \Exception ? \Exception::class : \Error::class;
        foreach (['message' => $message, 'code' => $e->getCode(), 'file' => $e->getFile(), 'line' => $e->getLine(), 'trace' => $trace, 'previous' => $previous] as $property => $value) {
            (new \ReflectionProperty($base, $property))->setValue($copy, $value);
        }

        return $copy;
    }
}
