<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "ga-client-id": a _ga cookie GA1.<depth>.<random>.<first visit> with a plausible first-visit time. */
final class GaClientId extends AbstractDetector
{
    // The random part is an unsigned 31-bit integer and the first visit a Unix time in seconds
    // (https://www.bounteous.com/insights/2019/12/23/how-google-analytics-uses-cookies-identify-users/). The _ga
    // cookie came with Universal Analytics in 2012.
    private const SINCE = 1325376000; // 2012-01-01T00:00:00Z

    public function id(): string
    {
        return 'ga-client-id';
    }

    public function pattern(): string
    {
        return '/GA1\.\d\.\d{1,10}\.\d{10}/';
    }

    public function minDigits(): int
    {
        return 13;
    }

    public function needs(): ?string
    {
        return 'GA1.';
    }

    public function keywords(): array
    {
        return ['ga cookie', 'ga client id', 'client id', 'clientid', 'cid'];
    }

    public function valid(string $normalized): bool
    {
        $parts = explode('.', $normalized);
        if (\count($parts) !== 4 || $parts[1] === '0') {
            return false;
        }
        $random = self::parseInt64($parts[2]);
        $secs = self::parseInt64($parts[3]);
        if ($random === null || $secs === null || $random < 1 || $random > 2147483647) {
            return false;
        }

        return $secs >= self::SINCE && $secs <= self::latest();
    }

    /** Go's strconv.ParseInt(s, 10, 64): an optional sign and decimal digits that fit in 64 bits. */
    private static function parseInt64(string $s): ?int
    {
        if (preg_match('/^([+-]?)0*(\d+)$/D', $s, $m) !== 1) {
            return null;
        }
        $limit = $m[1] === '-' ? '9223372036854775808' : '9223372036854775807';
        if (\strlen($m[2]) > 19 || (\strlen($m[2]) === 19 && strcmp($m[2], $limit) > 0)) {
            return null;
        }

        return $m[1] === '-' ? -(int) $m[2] : (int) $m[2];
    }

    /** "No later than a day from now", to the day: the end of tomorrow, UTC. */
    private static function latest(): int
    {
        static $latest = [];

        return $latest[Check::today()] ??= (new \DateTimeImmutable((string) Check::today(), new \DateTimeZone('UTC')))->modify('+2 days')->getTimestamp() - 1;
    }
}
