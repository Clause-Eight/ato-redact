<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "what3words": three words after /// or in a w3w.co or what3words.com link. */
final class What3words extends AbstractDetector
{
    // Words are letters and combining marks in any script, the stop may be the full-width or ideographic one
    // (https://developer.what3words.com/tutorial/detecting-if-text-is-in-the-format-of-a-3-word-address).
    private const WORD = '[\p{Ll}\p{Lo}\p{M}]+';

    private const STOP = '[.｡。･・]';

    private const WORDS = self::WORD.self::STOP.self::WORD.self::STOP.self::WORD;

    /** Endings of host and file names, which no address ends with. */
    private const NOT_LAST = ['com', 'net', 'org', 'io', 'dev', 'eu', 'json', 'yaml', 'yml', 'txt', 'html', 'go', 'internal', 'local', 'svc', 'cluster'];

    public function id(): string
    {
        return 'what3words';
    }

    public function pattern(): string
    {
        return '~(?:[A-Za-z][A-Za-z0-9+.-]*:)?/*///'.self::WORDS.'(?:[.:][\p{L}\p{N}_-]+)*'
            .'|(?:https?://)?(?:www\.)?(?:w3w\.co|what3words\.com)/'.self::WORDS.'~u';
    }

    public function keywords(): array
    {
        return ['what3words', 'w3w', '3 word address', 'three word address'];
    }

    public function valid(string $normalized): bool
    {
        if (str_starts_with($normalized, '///') && ! str_starts_with($normalized, '////')) {
            $rest = substr($normalized, 3);
        } else {
            $s = $normalized;
            foreach (['https://', 'http://', 'www.'] as $prefix) {
                if (str_starts_with($s, $prefix)) {
                    $s = substr($s, \strlen($prefix));
                }
            }
            if (str_starts_with($s, 'w3w.co/')) {
                $rest = substr($s, 7);
            } elseif (str_starts_with($s, 'what3words.com/')) {
                $rest = substr($s, 15);
            } else {
                return false;
            }
        }

        if (preg_match('/^'.self::WORDS.'$/Du', $rest) !== 1) {
            return false;
        }
        $parts = preg_split('/'.self::STOP.'/u', $rest, -1, \PREG_SPLIT_NO_EMPTY);

        return ! \in_array(end($parts), self::NOT_LAST, true);
    }
}
