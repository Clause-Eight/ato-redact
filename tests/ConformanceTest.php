<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Tests;

use ClauseEight\AtoRedact\Detector\Detectors;
use ClauseEight\AtoRedact\Detector\Matcher;
use ClauseEight\AtoRedact\KeyDictionary;
use PHPUnit\Framework\TestCase;

/**
 * Checks the PHP ports against ATO's own verdicts, exported with `ato-export`. All values are synthetic.
 */
final class ConformanceTest extends TestCase
{
    public function testDetectorsAgreeWithAto(): void
    {
        $detectors = [];
        foreach (Detectors::create() as $detector) {
            $detectors[$detector->id()] = $detector;
        }

        $failures = [];
        $count = 0;
        foreach (self::lines('conformance.jsonl') as $case) {
            $detector = $detectors[$case['detector']];
            $found = (Matcher::all($detector->pattern(), $case['value'])[0] ?? null) === [$case['value'], 0];
            $valid = $detector->valid($detector->normalize($case['value']));
            ++$count;

            if ($found !== $case['found'] || $valid !== $case['valid']) {
                $failures[] = \sprintf('%s %s: found %s/%s, valid %s/%s', $case['detector'], $case['value'], json_encode($found), json_encode($case['found']), json_encode($valid), json_encode($case['valid']));
            }
        }

        self::assertGreaterThan(1000, $count);
        self::assertSame([], \array_slice($failures, 0, 20), \count($failures).' disagreements');
    }

    public function testKeyDictionaryAgreesWithAto(): void
    {
        $keys = KeyDictionary::default();
        $failures = [];
        $count = 0;
        foreach (self::lines('key-cases.jsonl') as $case) {
            $class = $keys->classify($case['name']);
            $got = [$class?->category ?? '', $class?->special ?? ''];
            $want = [$case['category'] ?? '', $case['special'] ?? ''];
            ++$count;

            if ($got !== $want) {
                $failures[] = \sprintf('%s: %s, want %s', $case['name'], implode('/', $got), implode('/', $want));
            }
        }

        self::assertGreaterThan(5000, $count);
        self::assertSame([], \array_slice($failures, 0, 20), \count($failures).' disagreements');
    }

    /** @return \Generator<array<string, mixed>> */
    private static function lines(string $file): \Generator
    {
        foreach (file(__DIR__.'/Fixtures/'.$file, \FILE_IGNORE_NEW_LINES | \FILE_SKIP_EMPTY_LINES) as $line) {
            yield json_decode($line, true, flags: \JSON_THROW_ON_ERROR);
        }
    }
}
