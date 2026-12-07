<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "jwt-personal": a JWT whose decoded payload holds a personal claim, or a claim value another detector confirms. */
final class JwtPersonal extends AbstractDetector
{
    // Personal claims are the OpenID Connect standard claims about a person (OpenID Connect Core 1.0 section 5.1,
    // https://openid.net/specs/openid-connect-core-1_0.html#StandardClaims) with a real value.

    /** Names documentation and test tokens use. */
    private const PLACEHOLDER_NAMES = [
        'john doe', 'jane doe', 'john smith', 'jane smith', 'max mustermann', 'erika mustermann', 'test user', 'test',
        'user', 'admin', 'example', 'foo', 'bar', 'john', 'jane', 'doe', 'smith', 'alice', 'bob', 'max', 'erika',
        'mustermann', 'string', 'name', 'first', 'last', 'null', 'undefined',
    ];

    /**
     * ATO detectors that confirm a claim value on their own: on by default, with a check, no keyword or context
     * needed, and medium or high base confidence (plus email and eu-phone).
     */
    private const CLAIM_DETECTORS = [
        'card', 'de-pension', 'email', 'es-cups', 'eu-phone', 'fi-hetu', 'ga-client-id', 'iban', 'it-fiscal-code',
        'jwt-personal', 'linkedin-profile', 'lu-national-id', 'meta-pixel-cookie', 'mrz', 'pt-citizen-card', 'ro-cnp',
        'si-emso', 'what3words',
    ];

    /** Published sample values of those detectors, which do not confirm anything. */
    private const SAMPLES = [
        'card' => ['4242424242424242', '4012888888881881', '5555555555554444', '371449635398431', '6011111111111117',
            '4111111111111111', '4000056655665556', '5105105105105100', '2223003122003222', '378282246310005', '3530111333300000'],
        'iban' => ['DE89370400440532013000', 'GB82WEST12345698765432', 'GB29NWBK60161331926819', 'FR1420041010050500013M02606',
            'RO49AAAA1B31007593840000', 'NL91ABNA0417164300', 'BE68539007547034'],
        'mrz' => ['L898902C36UTO7408122F1204159ZE184226B<<<<<10', 'HA672242<6YTO5802254M9601086<<<<<<<<<<<<<<08',
            '7408122F1204159UTO<<<<<<<<<<<6', '3407127M9507122YTO<<<<<<<<<<<2'],
        'pt-citizen-card' => ['000000000ZZ4'],
        'si-emso' => ['2902932505526'],
    ];

    /** @var list<Detector>|null */
    private static ?array $claimDetectors = null;

    public function id(): string
    {
        return 'jwt-personal';
    }

    public function pattern(): string
    {
        return '/eyJ[A-Za-z0-9_-]{8,}\.eyJ[A-Za-z0-9_-]{8,}\.[A-Za-z0-9_-]*/';
    }

    public function needs(): ?string
    {
        return 'eyJ';
    }

    public function keywords(): array
    {
        return ['jwt', 'id_token', 'idtoken', 'access_token', 'accesstoken', 'bearer'];
    }

    public function valid(string $normalized): bool
    {
        $claims = self::claims($normalized);
        if ($claims === null) {
            return false;
        }
        foreach ($claims as $key => $value) {
            if (self::personalClaim(mb_strtolower((string) $key, 'UTF-8'), $value)) {
                return true;
            }
        }

        return self::confirmedValue($claims, 0);
    }

    /** @return array<string, mixed>|null the payload's claims, null when it is not a base64url JSON object */
    private static function claims(string $token): ?array
    {
        $parts = explode('.', $token);
        if (\count($parts) !== 3) {
            return null;
        }
        $payload = str_replace(["\r", "\n"], '', rtrim($parts[1], '='));
        if (preg_match('/^[A-Za-z0-9_-]*$/D', $payload) !== 1) {
            return null;
        }
        $raw = base64_decode(strtr($payload, '-_', '+/'), true);
        if ($raw === false) {
            return null;
        }
        try {
            $claims = json_decode($raw, false, 512, \JSON_THROW_ON_ERROR | \JSON_INVALID_UTF8_SUBSTITUTE);
        } catch (\JsonException) {
            return null;
        }

        return match (true) {
            $claims instanceof \stdClass => get_object_vars($claims),
            $claims === null => [],
            default => null,
        };
    }

    private static function personalClaim(string $key, mixed $value): bool
    {
        $isString = \is_string($value);
        $s = $isString ? self::trimSpace($value) : '';

        return match ($key) {
            'email' => $isString && str_contains($s, '@') && (new Email())->valid($s),
            'name' => $isString && str_contains($s, ' ') && self::realName($s),
            'given_name', 'family_name', 'middle_name' => $isString && self::realName($s),
            'phone_number' => $isString && \strlen(Check::digitsOnly($s)) >= 6,
            'birthdate' => $isString && \strlen(Check::digitsOnly($s)) >= 4,
            'address' => $value instanceof \stdClass ? get_object_vars($value) !== [] : $isString && \strlen($s) > 3,
            default => false,
        };
    }

    private static function realName(string $s): bool
    {
        if (\strlen($s) < 2 || \in_array(mb_strtolower($s, 'UTF-8'), self::PLACEHOLDER_NAMES, true)) {
            return false;
        }

        return strpbrk($s, '0123456789{$<') === false;
    }

    /**
     * Whether a string claim, at any depth, is wholly a value that a claim detector confirms, or an email address
     * or phone number under any claim name.
     */
    private static function confirmedValue(mixed $value, int $depth): bool
    {
        if ($depth > 4) {
            return false;
        }
        if ($value instanceof \stdClass) {
            $value = get_object_vars($value);
        }
        if (\is_array($value)) {
            foreach ($value as $x) {
                if (self::confirmedValue($x, $depth + 1)) {
                    return true;
                }
            }

            return false;
        }
        if (! \is_string($value)) {
            return false;
        }

        $s = self::trimSpace($value);
        if (\strlen($s) < 6 || \strlen($s) > 64) {
            return false;
        }
        foreach (self::claimDetectors() as $d) {
            if ((Matcher::all($d->pattern(), $s)[0] ?? null) !== [$s, 0]) {
                continue;
            }
            $n = $d->normalize($s);
            if ($d->valid($n) && ! \in_array($n, self::SAMPLES[$d->id()] ?? [], true)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<Detector> */
    private static function claimDetectors(): array
    {
        if (self::$claimDetectors === null) {
            $available = Detectors::available();
            self::$claimDetectors = array_map(static fn (string $id): Detector => new $available[$id](), self::CLAIM_DETECTORS);
        }

        return self::$claimDetectors;
    }

    /** Go's strings.TrimSpace: Unicode white space at both ends. */
    private static function trimSpace(string $s): string
    {
        return preg_replace('/^[\s\x{85}\x{A0}\p{Z}]+|[\s\x{85}\x{A0}\p{Z}]+$/u', '', $s) ?? trim($s);
    }
}
