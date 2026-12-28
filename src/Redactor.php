<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact;

use ClauseEight\AtoRedact\Detector\Detector;
use ClauseEight\AtoRedact\Detector\Detectors;
use ClauseEight\AtoRedact\Detector\Matcher;
use ClauseEight\AtoRedact\Detector\Policy;

/**
 * Replaces EU personal data in strings and log context with tokens.
 *
 * GDPR Art. 5(1)(c) data minimisation and Art. 32 security of processing: values are masked in memory before a
 * record reaches any handler; nothing is stored or sent. Values under a key whose name says it holds personal data
 * are masked whatever they look like; other strings are masked where a detector's check confirms a value.
 */
final class Redactor
{
    public const DEFAULT_KEY_CATEGORIES = ['name', 'contact', 'address', 'government-identifier', 'financial', 'birth-date', 'special-category', Secrets::KIND];

    private const KEYWORD_REACH = 48;

    private const MAX_DEPTH = 10;

    private const REFERENCE_WORDS = [
        'order', 'invoice', 'request', 'trace', 'transaction', 'txn', 'shipment', 'tracking', 'awb', 'correlation',
        'session', 'receipt', 'timestamp', 'time', 'epoch', 'created', 'updated', 'expires', 'duration', 'ms',
    ];

    /** Reference words that count only in a key (payoutId): in text, "customer with BG id" labels the identifier. */
    private const KEY_REFERENCE_WORDS = ['id', 'uuid', 'ref', 'reference'];

    /** A quoted argument PHP cut short in a stack trace ('4271590271465...'), with a digit run or an @ in it. */
    private const TRACE_ARGUMENT = "/'(?=[^'\\n]*(?:\\d{6}|@))[^'\\n]{1,64}\\.\\.\\.'/";

    /** A URL parameter, or a stretch of text, with percent escapes in it. */
    private const PERCENT_ENCODED = '~(?:([A-Za-z0-9_.\[\]-]{1,64})=)?((?:[^\s"\'<>&=?#/%]|%(?![0-9A-Fa-f]{2}))*+%[0-9A-Fa-f]{2}[^\s"\'<>&=?#/]*+)~';

    /** How far around the place a long string is cut a value may reach. */
    private const CUT_REACH = 256;

    private const WORD_ENDS = " \t\r\n\"'=&";

    private const CACHE_SIZE = 4096;

    /** @var list<Detector> */
    private readonly array $detectors;

    /**
     * Detectors worth running on a string, by its digit count (the last entry for any count above), with the literal
     * the string must contain and, for those that need a keyword, the keywords without separators.
     *
     * @var list<list<array{Detector, ?string, ?list<string>}>>
     */
    private readonly array $byDigits;

    /** @var array<string, true> */
    private readonly array $keyCategories;

    /** @var array<string, true> */
    private readonly array $keepKeys;

    private readonly ?Secrets $secrets;

    private int $depth = 0;

    /** @var array<string, true> array keys known to hold nothing to mask */
    private array $cleanKeys = [];

    /**
     * @param list<Detector>|null $detectors     null for all
     * @param list<string>        $keyCategories data categories masked by key name, and "secret" for credentials and
     *                                           card verification codes; special categories are always masked
     * @param list<string>        $keepKeys      key names that are never masked by name, compared case-insensitively
     * @param Samples|null        $samples       published sample values to leave unmasked; null masks them too
     */
    public function __construct(
        ?array $detectors = null,
        private readonly ?KeyDictionary $keys = null,
        private readonly Masker $masker = new Masker(),
        array $keyCategories = self::DEFAULT_KEY_CATEGORIES,
        array $keepKeys = [],
        private readonly int $maxLength = 65536,
        private readonly ?Samples $samples = null,
    ) {
        $this->detectors = $detectors ?? Detectors::create();
        $this->byDigits = self::byDigits($this->detectors);
        $this->keyCategories = array_fill_keys([...$keyCategories, 'special-category'], true);
        $this->keepKeys = array_fill_keys(array_map('strtolower', $keepKeys), true);
        $this->secrets = \in_array(Secrets::KIND, $keyCategories, true) ? new Secrets() : null;
    }

    public static function default(#[\SensitiveParameter] ?string $tokenKey = null): self
    {
        return new self(keys: KeyDictionary::default(), masker: new Masker($tokenKey), samples: Samples::default());
    }

    /** Redacts a value of any shape: strings, numbers, arrays, objects, exceptions. */
    public function redact(mixed $value, ?string $key = null): mixed
    {
        $value = $this->unwrap($value);
        if ($key !== null && self::maskable($value) && ($class = $this->classifyKey($key)) !== null) {
            return $this->maskByKey($class, self::text($class, $value));
        }

        return match (true) {
            \is_string($value) => $this->redactJson($value = self::utf8($value)) ?? $this->redactString($value, $key),
            \is_int($value) => $this->redactInt($value, $key),
            \is_float($value) => $this->redactFloat($value, $key),
            \is_array($value) => $this->redactArray($value, $key),
            $value instanceof \Throwable => (new ThrowableRedactor($this))->redact($value),
            \is_object($value) => $this->redactObject($value, $key),
            default => $value,
        };
    }

    /**
     * @param array<array-key, mixed> $values
     *
     * @return array<array-key, mixed>
     */
    public function redactArray(array $values, ?string $parentKey = null): array
    {
        if ($this->depth >= self::MAX_DEPTH) {
            return ['…' => 'over '.self::MAX_DEPTH.' levels, not logged'];
        }

        $class = $parentKey === null ? null : $this->classifyKey($parentKey);

        $redacted = [];
        $renamed = false;
        ++$this->depth;
        try {
            foreach ($values as $key => $value) {
                $value = $this->unwrap($value);
                $name = $this->redactKey($key, $parentKey);
                $renamed = $renamed || $name !== $key;
                $redacted[$renamed ? self::unused($name, $redacted) : $name] = $class !== null && self::maskable($value)
                    ? $this->maskByKey($class, self::text($class, $value))
                    : $this->redact($value, \is_string($key) ? $key : $parentKey);
            }
        } finally {
            --$this->depth;
        }

        return $redacted;
    }

    /** @param string|null $label the key or text that labels the string, for keyword and reference checks */
    public function redactString(string $text, ?string $label = null): string
    {
        $text = self::utf8($text);
        if (\strlen($text) > $this->maxLength) {
            $text = $this->cut($text).'…[truncated]';
        }

        $text = $this->redactJsonInText($text);

        // PHP shortens string arguments in a trace to 15 characters, too few for any check to confirm a value.
        if (str_contains($text, '#0 ') && str_contains($text, "...'")) {
            $text = preg_replace(self::TRACE_ARGUMENT, "'[trace-argument]'", $text) ?? $text;
        }

        $digits = \strlen($text) - \strlen(preg_replace('/\d+/', '', $text) ?? $text);
        $squashed = null;
        foreach ($this->byDigits[min($digits, \count($this->byDigits) - 1)] as [$detector, $needs, $keywords]) {
            if ($needs !== null && ! str_contains($text, $needs)) {
                continue;
            }
            // A detector that needs its keyword cannot mask anything in a string that does not contain one.
            if ($keywords !== null && ! self::containsAny($squashed ??= self::squash(($label ?? '').' '.$text), $keywords)) {
                continue;
            }
            $text = $this->apply($detector, $text, $label);
        }

        if (str_contains($text, '%')) {
            $text = $this->redactPercentEncoded($text, $label);
        }

        // After the detectors, so a JWT that carries personal data keeps its own token.
        return $this->secrets?->redactString($text) ?? $text;
    }

    /** Masks a JSON object or array logged as a string key by key, as if it were context. */
    private function redactJson(string $value): ?string
    {
        $start = ltrim(substr($value, 0, 16));
        if ($start === '' || ($start[0] !== '{' && $start[0] !== '[') || \strlen($value) > $this->maxLength) {
            return null;
        }

        $decoded = json_decode($value, true);

        return \is_array($decoded) ? JsonText::encode($this->redactArray($decoded)) : null;
    }

    /** Masks JSON inside a longer text key by key. The detectors see the values afterwards, with the rest of the text. */
    private function redactJsonInText(string $text): string
    {
        return JsonText::rewrite(
            $text,
            fn (string $key): bool => $this->classifyKey($key) !== null,
            fn (array $decoded, bool $escaped): array => $this->redactDecoded($decoded, null, $escaped),
            function (string $key, string $value, bool $escaped): ?string {
                $class = $this->classifyKey($key);
                $redacted = $class !== null ? $this->maskInText($class, $value) : ($escaped ? $this->redactString($value, $key) : $value);

                return $redacted === $value ? null : $redacted;
            },
        );
    }

    /**
     * @param array<array-key, mixed> $values
     * @param bool                    $escaped whether the text held escapes, which hide a value from the detectors
     *
     * @return array<array-key, mixed>
     */
    private function redactDecoded(array $values, ?string $parentKey, bool $escaped): array
    {
        $parent = $parentKey === null ? null : $this->classifyKey($parentKey);
        $redacted = [];
        foreach ($values as $key => $value) {
            $label = \is_string($key) ? $key : $parentKey;
            $class = $parent ?? (\is_string($key) ? $this->classifyKey($key) : null);
            $name = $escaped ? self::unused($this->redactKey($key, $parentKey), $redacted) : $key;
            $redacted[$name] = match (true) {
                \is_array($value) => $this->redactDecoded($value, $label, $escaped),
                $class !== null && self::maskable($value) => $this->maskInText($class, (string) $value),
                $escaped && \is_string($value) => $this->redactString($value, $label),
                default => $value,
            };
        }

        return $redacted;
    }

    /** Like maskByKey(), but a token stays as it is: a logger and a handler may both redact the same text. */
    private function maskInText(KeyClass $class, string $value): string
    {
        return preg_match('/^\[[a-z0-9-]+(?::[0-9a-f]{8})?\]$/D', $value) && $this->isToken($value) ? $value : $this->maskByKey($class, $value);
    }

    /** Masks values written with percent escapes, as in a URL: ?to=name%40domain.eu. The rest stays as it was. */
    private function redactPercentEncoded(string $text, ?string $label): string
    {
        return preg_replace_callback(self::PERCENT_ENCODED, function (array $m) use ($label): string {
            $prefix = $m[1] === '' ? '' : $m[1].'=';
            $decoded = $m[2];
            for ($i = 0; $i < 3 && preg_match('/%[0-9A-Fa-f]{2}/', $decoded); ++$i) {
                $decoded = rawurldecode($decoded);
            }
            // Escapes are decoded already; a percent sign left over is text.
            foreach (array_unique([$decoded, strtr($decoded, '+', ' ')]) as $plain) {
                $plain = $prefix.self::utf8(str_replace('%', '', $plain));
                $redacted = $this->redactString($plain, $label);
                if ($redacted !== $plain) {
                    return $prefix.preg_replace_callback(
                        '~[\x00-\x20%"\'<>&=?#/\\\\\x7f-\xff]~',
                        static fn (array $c) => rawurlencode($c[0]),
                        str_starts_with($redacted, $prefix) ? substr($redacted, \strlen($prefix)) : $redacted,
                    );
                }
            }

            return $m[0];
        }, $text) ?? throw Detector\PatternFailed::last('percent-encoded');
    }

    /** The start of a string that is too long, without a value that the cut would leave in half. */
    private function cut(string $text): string
    {
        $from = max(0, $this->maxLength - self::CUT_REACH);
        $window = mb_strcut($text, $from, 2 * self::CUT_REACH, 'UTF-8');
        // mb_strcut moves back to the start of a character.
        while ($from > 0 && (\ord($text[$from]) & 0xC0) === 0x80) {
            --$from;
        }

        $cut = $this->maxLength;
        foreach ($this->detectors as $detector) {
            foreach (Matcher::all($detector->pattern(), $window) as [$candidate, $start]) {
                $start += $from;
                if ($start < $cut && $start + \strlen($candidate) > $this->maxLength && $this->validInPart($detector, $candidate, $this->maxLength - $start)) {
                    $cut = $start;
                }
            }
        }

        // Half of a JWT or of an escaped value can be decoded, but no longer recognised.
        $word = $cut;
        while ($word > 0 && ! str_contains(self::WORD_ENDS, $text[$word - 1])) {
            --$word;
        }
        $around = substr($text, $word, $cut - $word + strcspn($text, self::WORD_ENDS, $cut));
        if (preg_match('/eyJ|%[0-9A-Fa-f]{2}|\\\\u[0-9a-fA-F]{4}/', $around)) {
            $cut = $word;
        }

        return mb_strcut($text, 0, $cut, 'UTF-8');
    }

    /** Whether a candidate, or the part left after trailing groups are taken off, is valid and longer than $length. */
    private function validInPart(Detector $detector, string $candidate, int $length): bool
    {
        while (\strlen($candidate) > $length) {
            if ($detector->valid($detector->normalize($candidate))) {
                return true;
            }
            $cut = max((int) strrpos($candidate, ' '), (int) strrpos($candidate, '-'));
            if (! $detector->trimGroups() || $cut <= 0) {
                return false;
            }
            $candidate = substr($candidate, 0, $cut);
        }

        return false;
    }

    private function redactInt(int $value, ?string $key): int|string
    {
        $text = (string) $value;
        $redacted = $this->redactString($text, $key);

        return $redacted === $text ? $value : $redacted;
    }

    private function redactFloat(float $value, ?string $key): float|string
    {
        if (floor($value) !== $value || abs($value) >= 1e18) {
            return $value;
        }
        $text = \sprintf('%.0F', $value);
        $redacted = $this->redactString($text, $key);

        return $redacted === $text ? $value : $redacted;
    }

    /** Masks an array key that is itself a value, such as an email address that indexes a list. */
    private function redactKey(int|string $key, ?string $parentKey): int|string
    {
        if (\is_int($key)) {
            return $key > -10000 && $key < 10000 ? $key : $this->redactInt($key, $parentKey);
        }

        $known = $parentKey."\0".$key;
        if (isset($this->cleanKeys[$known])) {
            return $key;
        }

        $redacted = $this->redactString($key, $parentKey);
        if ($redacted === $key && \strlen($known) <= 128) {
            if (\count($this->cleanKeys) >= self::CACHE_SIZE) {
                $this->cleanKeys = [];
            }
            $this->cleanKeys[$known] = true;
        }

        return $redacted;
    }

    /**
     * Two values can get the same token, so later ones are numbered: [email], [email] (2).
     *
     * @param array<array-key, mixed> $taken
     */
    private static function unused(int|string $key, array $taken): int|string
    {
        for ($name = $key, $n = 2; \array_key_exists($name, $taken); ++$n) {
            $name = "{$key} ({$n})";
        }

        return $name;
    }

    /**
     * An object that stands for a plain value (a UUID, a money amount, a name) as that value. One whose own code fails
     * is replaced by a note, so that it costs its value and not the record.
     */
    private function unwrap(mixed $value): mixed
    {
        for ($i = 0; \is_object($value) && ! $value instanceof \Throwable && ! $value instanceof \DateTimeInterface && ! $value instanceof \UnitEnum; ++$i) {
            if (! $value instanceof \JsonSerializable && ! $value instanceof \Stringable) {
                return $value;
            }
            if ($i >= self::MAX_DEPTH) {
                return self::unreadable($value);
            }
            try {
                $value = $value instanceof \JsonSerializable ? $value->jsonSerialize() : (string) $value;
            } catch (\Throwable) {
                return self::unreadable($value);
            }
        }

        return $value;
    }

    /** @return array<string, string> */
    private static function unreadable(object $value): array
    {
        return ['@class' => $value::class, '…' => 'could not be read, not logged'];
    }

    /** @return array<array-key, mixed>|object */
    private function redactObject(object $value, ?string $key): array|object
    {
        if ($value instanceof \DateTimeInterface || $value instanceof \UnitEnum || $value instanceof \Closure) {
            return $value;
        }

        try {
            $properties = get_object_vars($value);
        } catch (\Throwable) {
            return self::unreadable($value);
        }

        return ['@class' => $value::class] + $this->redactArray($properties, $key);
    }

    /** Whether a value under a personal key is masked as one: anything that holds a plain value, except true and false. */
    private static function maskable(mixed $value): bool
    {
        return \is_string($value) || \is_int($value) || \is_float($value) || $value instanceof \DateTimeInterface || $value instanceof \UnitEnum;
    }

    /** A date of birth reads as in text (1990-01-01), so that it gets the same token. */
    private static function text(KeyClass $class, mixed $value): string
    {
        return match (true) {
            $value instanceof \DateTimeInterface => $value->format($class->category === 'birth-date' ? 'Y-m-d' : \DATE_ATOM),
            $value instanceof \BackedEnum => (string) $value->value,
            $value instanceof \UnitEnum => $value->name,
            default => (string) $value,
        };
    }

    /** One invalid byte would make every Unicode pattern fail: such bytes become "?". */
    private static function utf8(string $text): string
    {
        return mb_check_encoding($text, 'UTF-8') ? $text : mb_scrub($text, 'UTF-8');
    }

    private function classifyKey(string $key): ?KeyClass
    {
        $key = self::utf8($key);
        if (isset($this->keepKeys[strtolower($key)])) {
            return null;
        }

        if ($this->secrets?->isSecretKey($key)) {
            return new KeyClass(Secrets::KIND);
        }

        if ($this->keys === null) {
            return null;
        }

        $class = $this->keys->classify($key);

        return $class !== null && isset($this->keyCategories[$class->category]) ? $class : null;
    }

    /**
     * Masks a value under a personal-data key. A value a detector confirms whole gets that detector's token, made from
     * its normalized form, so an address under "email" and the same address in a message share one token.
     */
    private function maskByKey(KeyClass $class, string $value): string
    {
        if ($class->category === Secrets::KIND) {
            return '['.Secrets::KIND.']';
        }

        if ($class->special === null && ($whole = $this->wholeValue($value)) !== null) {
            return $this->token(...$whole);
        }

        return $this->masker->mask($class->kind(), $value);
    }

    /** Whether a value is a token this redactor may have written, so that redacting a text twice changes nothing. */
    private function isToken(string $value): bool
    {
        $kind = explode(':', trim($value, '[]'))[0];
        foreach ($this->detectors as $detector) {
            if ($detector->id() === $kind) {
                return true;
            }
        }

        return $kind === Secrets::KIND || isset($this->keyCategories[$kind]) || (bool) $this->keys?->isSpecial($kind);
    }

    /** Email addresses are case-insensitive, so Ana@x.ro and ana@x.ro get one token. */
    private function token(string $kind, string $value): string
    {
        return $this->masker->mask($kind, $kind === 'email' ? mb_strtolower($value, 'UTF-8') : $value);
    }

    /** @return array{0: string, 1: string}|null the detector id and normalized value, when one detector confirms all of it */
    private function wholeValue(string $value): ?array
    {
        $value = trim(self::utf8($value));
        if ($value === '' || \strlen($value) > 64) {
            return null;
        }

        $digits = \strlen($value) - \strlen(preg_replace('/\d+/', '', $value) ?? $value);
        foreach ($this->byDigits[min($digits, \count($this->byDigits) - 1)] as [$detector]) {
            $needs = $detector->needs();
            if ($needs !== null && ! str_contains($value, $needs)) {
                continue;
            }
            foreach (Matcher::all($detector->pattern(), $value) as [$candidate, $start]) {
                if ($start === 0 && \strlen($candidate) === \strlen($value) && $detector->valid($normalized = $detector->normalize($candidate))) {
                    return [$detector->id(), $normalized];
                }
            }
        }

        return null;
    }

    private function apply(Detector $detector, string $text, ?string $label): string
    {
        try {
            return $this->mask($detector, $text, $label);
        } catch (\Throwable $e) {
            throw RedactionFailed::inDetector($detector->id(), $e);
        }
    }

    private function mask(Detector $detector, string $text, ?string $label): string
    {
        $matches = Matcher::all($detector->pattern(), $text);
        if ($matches === []) {
            return $text;
        }

        $out = '';
        $done = 0;
        foreach ($matches as [$candidate, $start]) {
            if ($start < $done) {
                continue;
            }

            $candidate = $this->confirm($detector, $text, $candidate, $start, $label);
            if ($candidate === null) {
                continue;
            }

            $normalized = $detector->normalize($candidate);
            if ($this->samples?->contains($detector->id(), $normalized)) {
                continue;
            }

            $out .= substr($text, $done, $start - $done).$this->token($detector->id(), $normalized);
            $done = $start + \strlen($candidate);
        }

        return $out.substr($text, $done);
    }

    /** Returns the part of the candidate to mask, or null. */
    private function confirm(Detector $detector, string $text, string $candidate, int $start, ?string $label): ?string
    {
        while (true) {
            if (self::bounded($text, $start, $start + \strlen($candidate)) && $detector->valid($detector->normalize($candidate))) {
                return $this->allowed($detector, $text, $start, $label) ? $candidate : null;
            }

            $cut = max((int) strrpos($candidate, ' '), (int) strrpos($candidate, '-'));
            if (! $detector->trimGroups() || $cut <= 0) {
                return null;
            }

            $candidate = substr($candidate, 0, $cut);
        }
    }

    private function allowed(Detector $detector, string $text, int $start, ?string $label): bool
    {
        if ($detector->policy() === Policy::Always) {
            return true;
        }

        // The keyword may end up to KEYWORD_REACH bytes before the value, so the window also holds the longest one.
        $reach = self::KEYWORD_REACH + max([0, ...array_map('strlen', $detector->keywords())]);
        $before = ($label ?? '').' '.substr($text, max(0, $start - $reach), min($start, $reach));
        $keyword = self::containsWord($before, $detector->keywords());

        return match ($detector->policy()) {
            Policy::WithKeyword => $keyword,
            Policy::UnlessReference => $keyword || ! self::containsWord($before, self::REFERENCE_WORDS)
                && ($label === null || ! self::containsWord($label, self::KEY_REFERENCE_WORDS)),
        };
    }

    /**
     * @param list<Detector> $detectors
     *
     * @return list<list<array{Detector, ?string, ?list<string>}>>
     */
    private static function byDigits(array $detectors): array
    {
        $entries = array_map(static fn (Detector $d) => [
            $d->minDigits(),
            [$d, $d->needs(), $d->policy() === Policy::WithKeyword ? array_map(self::squash(...), $d->keywords()) : null],
        ], $detectors);
        $most = max([0, ...array_column($entries, 0)]);

        $byDigits = [];
        for ($digits = 0; $digits <= $most; ++$digits) {
            $byDigits[] = array_values(array_column(array_filter($entries, static fn ($e) => $e[0] <= $digits), 1));
        }

        return $byDigits;
    }

    /** Lower case without separators: a cheap test that a string may hold a keyword, before the exact one. */
    private static function squash(string $text): string
    {
        if (! preg_match('/[\x80-\xff]/', $text)) {
            return strtolower(preg_replace('/[^A-Za-z0-9]+/', '', $text) ?? $text);
        }

        return mb_strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '', mb_scrub($text, 'UTF-8')) ?? '', 'UTF-8');
    }

    /** @param list<string> $needles */
    private static function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }

    /** @param list<string> $words */
    private static function containsWord(string $haystack, array $words): bool
    {
        $haystack = ' '.mb_strtolower(preg_replace('/[^\p{L}\p{N}]+|(?<=\p{Ll})(?=\p{Lu})/u', ' ', mb_scrub($haystack, 'UTF-8')) ?? '', 'UTF-8').' ';
        foreach ($words as $word) {
            $word = ' '.trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $word) ?? $word);
            if (str_contains($haystack, $word.' ') || str_contains($haystack, $word.'id ') || str_contains($haystack, $word.'no ')) {
                return true;
            }
        }

        return false;
    }

    /** ATO's rule: a candidate that is part of a longer token, or of a decimal number, is not a value. */
    private static function bounded(string $text, int $start, int $end): bool
    {
        if ($start > 0) {
            $c = $text[$start - 1];
            if (ctype_alnum($c) || ($c === '.' || $c === ',') && $start > 1 && ctype_digit($text[$start - 2])) {
                return false;
            }
        }

        if ($end < \strlen($text)) {
            $c = $text[$end];
            if (ctype_alnum($c) || ($c === '.' || $c === ',') && $end + 1 < \strlen($text) && ctype_digit($text[$end + 1])) {
                return false;
            }
        }

        return true;
    }
}
