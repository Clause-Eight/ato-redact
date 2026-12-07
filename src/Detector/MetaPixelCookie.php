<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "meta-pixel-cookie": a _fbp or _fbc cookie fb.<index>.<creation ms>.<id> with a plausible creation time. */
final class MetaPixelCookie extends AbstractDetector
{
    // The creation time is a Unix time in milliseconds
    // (https://developers.facebook.com/docs/marketing-api/conversions-api/parameters/fbp-and-fbc/); the cookies date
    // from the first-party pixel of 2018.
    private const SINCE_MS = 1514764800000; // 2018-01-01T00:00:00Z

    public function id(): string
    {
        return 'meta-pixel-cookie';
    }

    public function pattern(): string
    {
        return '/fb\.\d\.\d{13}\.[A-Za-z0-9_-]{6,}/';
    }

    public function minDigits(): int
    {
        return 14;
    }

    public function needs(): ?string
    {
        return 'fb.';
    }

    public function keywords(): array
    {
        return ['fbp', 'fbc', 'fbclid', 'fb browser id', 'fb click id'];
    }

    /** A random number (_fbp) or an fbclid (_fbc), which carries letters. */
    public function valid(string $normalized): bool
    {
        $parts = explode('.', $normalized, 4);
        if (\count($parts) !== 4) {
            return false;
        }
        $ms = self::parseInt64($parts[2]);
        if ($ms === null || $ms < self::SINCE_MS || intdiv($ms, 1000) > self::latest()) {
            return false;
        }
        $last = $parts[3];
        if (Check::digitsOnly($last) === $last) {
            return \strlen($last) <= 20 && trim($last, '0') !== '';
        }

        return true;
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
