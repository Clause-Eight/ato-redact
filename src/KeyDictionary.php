<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact;

/**
 * Says what a field name holds, using ATO's dictionary of personal-data field names in all 24 EU languages
 * (resources/keys.json, exported with `ato-export keys`). Matches ATO's classify.Field: a phrase matches when its
 * words appear in the name, word by word or written together, and the longest phrase wins.
 */
final class KeyDictionary
{
    private const CACHE_SIZE = 4096;

    private const FOLDS = [
        'ß' => 'ss', 'æ' => 'ae', 'œ' => 'oe', 'ø' => 'o', 'đ' => 'd', 'ł' => 'l', 'ħ' => 'h', 'ı' => 'i', 'ς' => 'σ',
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'ā' => 'a', 'ă' => 'a', 'ą' => 'a',
        'ç' => 'c', 'ć' => 'c', 'č' => 'c', 'ċ' => 'c', 'ď' => 'd',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ē' => 'e', 'ė' => 'e', 'ę' => 'e', 'ě' => 'e', 'ĕ' => 'e',
        'ğ' => 'g', 'ġ' => 'g', 'ģ' => 'g', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ī' => 'i', 'į' => 'i',
        'ĭ' => 'i', 'ķ' => 'k', 'ĺ' => 'l', 'ļ' => 'l', 'ľ' => 'l', 'ñ' => 'n', 'ń' => 'n', 'ņ' => 'n', 'ň' => 'n',
        'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ō' => 'o', 'ő' => 'o', 'ŏ' => 'o', 'ŕ' => 'r',
        'ř' => 'r', 'ś' => 's', 'š' => 's', 'ş' => 's', 'ș' => 's', 'ť' => 't', 'ţ' => 't', 'ț' => 't',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ū' => 'u', 'ů' => 'u', 'ű' => 'u', 'ų' => 'u', 'ŭ' => 'u',
        'ý' => 'y', 'ÿ' => 'y', 'ź' => 'z', 'ż' => 'z', 'ž' => 'z',
        'ά' => 'α', 'έ' => 'ε', 'ή' => 'η', 'ί' => 'ι', 'ϊ' => 'ι', 'ΐ' => 'ι', 'ό' => 'ο', 'ύ' => 'υ', 'ϋ' => 'υ',
        'ΰ' => 'υ', 'ώ' => 'ω',
    ];

    /** @var array<string, array{0: int, 1: string, 2: ?string}> joined phrase => [length, category, special] */
    private array $special = [];

    /** @var array<string, array{0: int, 1: string}> joined phrase => [order, category] */
    private array $plain = [];

    /** @var array<string, true> */
    private array $excluded = [];

    /** @var array<string, KeyClass|false> */
    private array $cache = [];

    /** @param array{entries: list<array{tokens: list<string>, category: string, special?: string}>, excluded: list<list<string>>} $dictionary */
    public function __construct(array $dictionary)
    {
        foreach ($dictionary['entries'] as $order => $entry) {
            $joined = implode('', $entry['tokens']);
            if (isset($entry['special'])) {
                $this->special[$joined] ??= [$order, $entry['category'], $entry['special']];
            } else {
                $this->plain[$joined] ??= [$order, $entry['category']];
            }
        }

        foreach ($dictionary['excluded'] as $tokens) {
            $this->excluded[implode('', $tokens)] = true;
        }
    }

    public static function default(): self
    {
        static $default;

        return $default ??= new self(json_decode(
            file_get_contents(__DIR__.'/../resources/keys.json'),
            true,
            flags: \JSON_THROW_ON_ERROR,
        ));
    }

    public function classify(string $name): ?KeyClass
    {
        if (isset($this->cache[$name])) {
            return $this->cache[$name] ?: null;
        }

        if (\count($this->cache) >= self::CACHE_SIZE) {
            $this->cache = [];
        }

        $class = $this->lookup($name);
        $this->cache[$name] = $class ?? false;

        return $class;
    }

    /** Whether a kind is one of the special categories (GDPR Art. 9 and 10) the dictionary knows. */
    public function isSpecial(string $kind): bool
    {
        return \in_array($kind, array_column($this->special, 2), true);
    }

    private function lookup(string $name): ?KeyClass
    {
        $tokens = self::tokenize($name);
        $runs = [];
        for ($i = 0, $n = \count($tokens); $i < $n; ++$i) {
            $joined = '';
            for ($j = $i; $j < $n; ++$j) {
                $joined .= $tokens[$j];
                $runs[$joined] = true;
            }
        }

        if (array_intersect_key($this->excluded, $runs) !== []) {
            return null;
        }

        $best = null;
        foreach (array_intersect_key($this->special, $runs) as $joined => [$order, $category, $special]) {
            if ($best === null || \strlen($joined) > \strlen($best[0]) || \strlen($joined) === \strlen($best[0]) && $order < $best[1]) {
                $best = [$joined, $order, $category, $special];
            }
        }

        if ($best === null) {
            foreach (array_intersect_key($this->plain, $runs) as $joined => [$order, $category]) {
                if ($best === null || \strlen($joined) > \strlen($best[0]) || \strlen($joined) === \strlen($best[0]) && $order < $best[1]) {
                    $best = [$joined, $order, $category, null];
                }
            }
        }

        return $best === null ? null : new KeyClass($best[2], $best[3]);
    }

    /**
     * Splits a name into folded words at underscores, dashes, dots, spaces and camelCase humps.
     *
     * @return list<string>
     */
    public static function tokenize(string $name): array
    {
        $chars = preg_split('//u', $name, -1, \PREG_SPLIT_NO_EMPTY) ?: [];
        $words = [];
        $current = '';
        $flush = static function () use (&$current, &$words): void {
            if ($current !== '') {
                $words[] = self::fold($current);
                $current = '';
            }
        };

        foreach ($chars as $i => $c) {
            if (! preg_match('/^[\p{L}\p{Nd}]$/u', $c)) {
                $flush();
            } elseif ($i > 0 && self::isUpper($c) && (self::isLower($chars[$i - 1]) || isset($chars[$i + 1]) && self::isLower($chars[$i + 1]) && self::isUpper($chars[$i - 1]))) {
                $flush();
                $current .= $c;
            } else {
                $current .= $c;
            }
        }
        $flush();

        return $words;
    }

    private static function fold(string $word): string
    {
        return strtr(mb_strtolower(trim($word), 'UTF-8'), self::FOLDS);
    }

    private static function isUpper(string $c): bool
    {
        return preg_match('/^\p{Lu}$/u', $c) === 1;
    }

    private static function isLower(string $c): bool
    {
        return preg_match('/^\p{Ll}$/u', $c) === 1;
    }
}
