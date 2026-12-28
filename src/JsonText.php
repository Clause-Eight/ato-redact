<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact;

use ClauseEight\AtoRedact\Detector\PatternFailed;

/**
 * Finds JSON inside a longer text ("payload: {...}") in one pass over it: whole objects and arrays are decoded, and
 * the "key": value pairs of what does not decode (a body cut short, a fragment, JSON escaped inside a string) are
 * handed over one by one.
 *
 * @internal
 */
final class JsonText
{
    private const ESCAPE = '/\\\\u[0-9a-fA-F]{4}/';

    /** Anything written as a key, with plain or escaped quotes. */
    private const KEY = '/"((?:[^"\\\\]|\\\\[^"]){1,128}+)\\\\?"\s*:/';

    private const MAX_NESTING = 512;

    /** A key, then a string (closed, or cut at the end of the text), a flat array or object, or a number. */
    private const PAIR = '/"((?:[^"\\\\]|\\\\.){1,128}+)"(\s*:\s*)(?:"((?:[^"\\\\]++|\\\\.)*+)(?:"|\\\\?\z)|(\[[^\[\]{}]*+\]?|\{[^\[\]{}]*+\}?|-?[0-9][0-9.eE+-]*+))/s';

    /** The same with escaped quotes, \"key\": \"value\", at any depth of escaping. */
    private const ESCAPED_PAIR = '/(\\\\++)"([^"\\\\]{1,128}+)\1"(\s*:\s*)(?:\1"((?:(?!(?<!\\\\)\1").)*+)(?:\1"|\z)|(-?[0-9][0-9.eE+-]*+))/s';

    /**
     * @param \Closure(string): bool                                          $personal whether a key names something to mask
     * @param \Closure(array<array-key, mixed>, bool): array<array-key, mixed> $redact   masks a decoded object or array
     * @param \Closure(string, string, bool): ?string                          $pair     the mask for a key's value, or null
     *
     * The last argument of $redact and $pair says whether the text held Unicode escapes.
     */
    public static function rewrite(string $text, \Closure $personal, \Closure $redact, \Closure $pair): string
    {
        if (! str_contains($text, '"')) {
            return $text;
        }
        $escaped = str_contains($text, '\\u') && preg_match(self::ESCAPE, $text) === 1;
        if (! $escaped && ! self::hasPersonalKey($text, $personal)) {
            return $text;
        }

        $out = '';
        $done = 0;
        foreach (self::segments($text) as [$start, $end]) {
            $decoded = json_decode(substr($text, $start, $end - $start), true, self::MAX_NESTING);
            if (! \is_array($decoded)) {
                continue;
            }
            $redacted = $redact($decoded, $escaped);
            $out .= self::pairs(substr($text, $done, $start - $done), $pair, $escaped)
                .($redacted === $decoded ? substr($text, $start, $end - $start) : self::encode($redacted));
            $done = $end;
        }

        return $out.self::pairs(substr($text, $done), $pair, $escaped);
    }

    private static function hasPersonalKey(string $text, \Closure $personal): bool
    {
        if (preg_match_all(self::KEY, $text, $keys) === false) {
            throw PatternFailed::last('json key');
        }
        foreach (array_unique($keys[1]) as $key) {
            if ($personal(self::unescape($key))) {
                return true;
            }
        }

        return false;
    }

    public static function encode(mixed $value): string
    {
        return json_encode($value, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_PRESERVE_ZERO_FRACTION | \JSON_INVALID_UTF8_SUBSTITUTE | \JSON_THROW_ON_ERROR, 1024);
    }

    /**
     * Outermost balanced brackets that may be JSON. One that never closes ends the search, so the scan stays linear.
     *
     * @return iterable<array{int, int}>
     */
    private static function segments(string $text): iterable
    {
        $length = \strlen($text);
        $i = strcspn($text, '{[');
        while ($i < $length) {
            $start = $i;
            $depth = 0;
            do {
                $c = $text[$i];
                if ($c === '"') {
                    ++$i;
                    while (($i += strcspn($text, '"\\', $i)) < $length && $text[$i] === '\\') {
                        $i += 2;
                    }
                } else {
                    $depth += $c === '{' || $c === '[' ? 1 : -1;
                }
                ++$i;
                if ($depth === 0) {
                    break;
                }
                $i += $i < $length ? strcspn($text, '{[]}"', $i) : 0;
            } while ($i < $length);

            if ($depth !== 0) {
                return;
            }
            $first = $text[$start + 1 + strspn($text, " \t\r\n", $start + 1)] ?? '';
            if ($first === '"' || $first === '{' || $first === '[') {
                yield [$start, $i];
            }
            $i += $i < $length ? strcspn($text, '{[', $i) : 0;
        }
    }

    /** @param \Closure(string, string, bool): ?string $pair */
    private static function pairs(string $text, \Closure $pair, bool $escaped): string
    {
        if (! str_contains($text, '"')) {
            return $text;
        }

        $text = preg_replace_callback(self::PAIR, static function (array $m) use ($pair, $escaped): string {
            $bare = isset($m[4]) && $m[4] !== '';
            $mask = $pair(self::unescape($m[1]), $bare ? $m[4] : self::unescape($m[3]), $escaped);

            return $mask === null ? $m[0] : '"'.$m[1].'"'.$m[2].self::encode($mask);
        }, $text) ?? throw PatternFailed::last('json pair');

        if (! str_contains($text, '\\"')) {
            return $text;
        }

        return preg_replace_callback(self::ESCAPED_PAIR, static function (array $m) use ($pair, $escaped): string {
            $mask = $pair($m[2], ($m[5] ?? '') !== '' ? $m[5] : $m[4], $escaped);

            return $mask === null ? $m[0] : $m[1].'"'.$m[2].$m[1].'"'.$m[3].$m[1].'"'.$mask.$m[1].'"';
        }, $text) ?? throw PatternFailed::last('escaped json pair');
    }

    private static function unescape(string $string): string
    {
        if (! str_contains($string, '\\')) {
            return $string;
        }
        $decoded = json_decode('"'.$string.'"');

        return \is_string($decoded) ? $decoded : $string;
    }
}
