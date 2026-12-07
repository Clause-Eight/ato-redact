<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/**
 * Finds candidates the way ATO's Go patterns do (leftmost-longest): at each start, the longest of the pattern's
 * top-level alternatives wins, where PCRE would take the first one that matches.
 *
 * @internal
 */
final class Matcher
{
    /** @var array<string, list<string>> */
    private static array $alternatives = [];

    /** @return list<array{0: string, 1: int}> non-overlapping matches and their byte offsets */
    public static function all(string $pattern, string $text): array
    {
        $any = preg_match($pattern, $text);
        if ($any === false) {
            throw new \RuntimeException(\sprintf('Pattern %s failed: %s.', $pattern, preg_last_error_msg()));
        }
        if ($any === 0) {
            return [];
        }

        $found = [];
        foreach (self::alternatives($pattern) as $alternative) {
            $count = preg_match_all($alternative, $text, $matches, \PREG_OFFSET_CAPTURE);
            if ($count === false) {
                // Never treat a failed match as "nothing found": the caller drops the record instead.
                throw new \RuntimeException(\sprintf('Pattern %s failed: %s.', $alternative, preg_last_error_msg()));
            }
            if ($count > 0) {
                foreach ($matches[0] as [$match, $offset]) {
                    if (\strlen($match) > \strlen($found[$offset] ?? '')) {
                        $found[$offset] = $match;
                    }
                }
            }
        }

        ksort($found);
        $out = [];
        $end = 0;
        foreach ($found as $offset => $match) {
            if ($offset >= $end) {
                $out[] = [$match, $offset];
                $end = $offset + \strlen($match);
            }
        }

        return $out;
    }

    /** @return list<string> */
    private static function alternatives(string $pattern): array
    {
        if (isset(self::$alternatives[$pattern])) {
            return self::$alternatives[$pattern];
        }

        $delimiter = $pattern[0];
        $close = strrpos($pattern, $delimiter);
        $body = substr($pattern, 1, $close - 1);
        $flags = substr($pattern, $close + 1);

        $parts = [];
        $current = '';
        $depth = 0;
        $inClass = false;
        for ($i = 0, $n = \strlen($body); $i < $n; ++$i) {
            $c = $body[$i];
            if ($c === '\\') {
                $current .= $c.($body[++$i] ?? '');
                continue;
            }
            if ($inClass) {
                $inClass = $c !== ']';
            } elseif ($c === '[') {
                $inClass = true;
            } elseif ($c === '(') {
                ++$depth;
            } elseif ($c === ')') {
                --$depth;
            } elseif ($c === '|' && $depth === 0) {
                $parts[] = $current;
                $current = '';
                continue;
            }
            $current .= $c;
        }
        $parts[] = $current;

        return self::$alternatives[$pattern] = array_map(static fn (string $p) => $delimiter.$p.$delimiter.$flags, $parts);
    }
}
