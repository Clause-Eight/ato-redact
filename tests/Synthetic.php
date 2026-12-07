<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Tests;

/** Synthetic values from ATO's generators (tests/Fixtures/conformance.jsonl); they belong to nobody. */
final class Synthetic
{
    public static function valid(string $detector, int $nth = 0): string
    {
        foreach (file(__DIR__.'/Fixtures/conformance.jsonl', \FILE_IGNORE_NEW_LINES) as $line) {
            $case = json_decode($line, true, flags: \JSON_THROW_ON_ERROR);
            if ($case['detector'] === $detector && $case['found'] && $case['valid'] && $nth-- === 0) {
                return $case['value'];
            }
        }

        throw new \LogicException("No synthetic {$detector} value");
    }

    public static function invalid(string $detector): string
    {
        foreach (file(__DIR__.'/Fixtures/conformance.jsonl', \FILE_IGNORE_NEW_LINES) as $line) {
            $case = json_decode($line, true, flags: \JSON_THROW_ON_ERROR);
            if ($case['detector'] === $detector && $case['found'] && ! $case['valid']) {
                return $case['value'];
            }
        }

        throw new \LogicException("No invalid {$detector} value");
    }
}
