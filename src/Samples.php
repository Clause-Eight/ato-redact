<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact;

/**
 * Published sample values (test card numbers, specimen documents, worked examples in specifications), which are
 * nobody's data. Left unmasked, as ATO lowers them, so test logs stay readable. From ATO via `ato-export samples`.
 */
final class Samples
{
    /** @param array<string, array<string, true>> $byDetector */
    private function __construct(private readonly array $byDetector)
    {
    }

    public static function default(): self
    {
        static $default = null;

        return $default ??= self::fromJson((string) file_get_contents(__DIR__.'/../resources/samples.json'));
    }

    public static function fromJson(string $json): self
    {
        /** @var array<string, list<string>> $lists */
        $lists = json_decode($json, true, flags: \JSON_THROW_ON_ERROR);

        return new self(array_map(static fn (array $values) => array_fill_keys($values, true), $lists));
    }

    /** @param string $normalized the value as the detector normalizes it */
    public function contains(string $detector, string $normalized): bool
    {
        return isset($this->byDetector[$detector][$normalized]);
    }
}
