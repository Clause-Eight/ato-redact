<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact;

/**
 * Finds credentials and card authentication data: under keys that name them (password, apiKey, authorization, cvv)
 * and in text (Bearer and Basic headers, JWTs, password=… pairs, "cvv":"123").
 *
 * These values are never hashed, only labelled: a keyed hash of a short secret (a PIN, a CVV) can be reversed by
 * anyone holding the token key, and PCI DSS 3.3.1 forbids keeping card verification codes after authorisation in any
 * form. Not personal data in the GDPR sense on their own, but a log that holds them is a breach waiting to happen.
 */
final class Secrets
{
    public const KIND = 'secret';

    private const CACHE_SIZE = 4096;

    /** Key names, as folded words run together, that hold a secret. */
    private const KEYS = [
        'password', 'passwd', 'pwd', 'passphrase', 'pass', 'secret', 'clientsecret', 'token', 'accesstoken', 'refreshtoken',
        'idtoken', 'authtoken', 'apikey', 'apitoken', 'accesskey', 'secretkey', 'privatekey', 'authorization',
        'proxyauthorization', 'auth', 'cookie', 'setcookie', 'signature', 'otp', 'totp', 'pin', 'pincode', 'cvv',
        'cvv2', 'cvc', 'cvc2', 'cav2', 'securitycode', 'cardsecuritycode', 'cardverificationcode', 'parola',
        'jelszo', 'парола',
    ];

    /** Words that make a secret-sounding key a description of the secret rather than the secret itself. */
    private const ABOUT = [
        'type', 'types', 'count', 'length', 'expires', 'expiry', 'expiration', 'exp', 'ttl', 'at', 'id', 'ids', 'uuid',
        'name', 'url', 'uri', 'endpoint', 'scope', 'scopes', 'status', 'required', 'enabled', 'policy', 'hint',
        'reset', 'changed', 'updated', 'created', 'version', 'algorithm', 'alg', 'method', 'header', 'present', 'valid',
        'invalid', 'error', 'attempts', 'retries', 'provider', 'issuer',
    ];

    private const TEXT_GATE = '/bearer|basic|eyj|pass|pwd|secret|token|key|auth|cookie|signature|otp|pin|cvv|cvc|parola|jelsz/i';

    /** Authorization header values, JWTs, and key=value or "key":"value" pairs whose key names a secret. */
    private const TEXT_PATTERNS = [
        // An Authorization header value; the lookahead leaves prose such as "Bearer token" or "Basic authentication".
        '/\\b((?:Bearer|Basic)\\s+)(?=[A-Za-z0-9\\-._~+\\/]*[0-9+\\/=])[A-Za-z0-9\\-._~+\\/]{8,}=*/i',
        '/\\beyJ[A-Za-z0-9_-]{6,}\\.eyJ[A-Za-z0-9_-]{6,}\\.[A-Za-z0-9_-]*/',
        // key=value, key: value or "key":"value" where the key ends in a secret word (password, user_password, apiKey).
        '/(?<![A-Za-z0-9])((?:[A-Za-z0-9]+[_-]|[A-Za-z0-9]*[a-z0-9](?=[A-Z]))*(?i:password|passwd|pwd|passphrase|secret|token|api[_-]?key|access[_-]?key|private[_-]?key|authorization|cookie|signature|otp|pin|cvv2?|cvc2?|security[_-]?code|parola|jelszo)["\']?\\s*[:=]\\s*["\']?)(?!\\[|(?:Bearer|Basic)\\s)[^\\s"\'&,;}\\]<]{3,}/',
    ];

    /** @var array<string, bool> */
    private array $cache = [];

    public function isSecretKey(string $key): bool
    {
        if (isset($this->cache[$key])) {
            return $this->cache[$key];
        }

        if (\count($this->cache) >= self::CACHE_SIZE) {
            $this->cache = [];
        }

        return $this->cache[$key] = self::lookup($key);
    }

    public function redactString(string $text): string
    {
        if (! preg_match(self::TEXT_GATE, $text)) {
            return $text;
        }

        foreach (self::TEXT_PATTERNS as $pattern) {
            $text = preg_replace_callback($pattern, static fn (array $m) => ($m[1] ?? '').'['.self::KIND.']', $text) ?? $text;
        }

        return $text;
    }

    private static function lookup(string $key): bool
    {
        $tokens = KeyDictionary::tokenize($key);
        if ($tokens === [] || array_intersect($tokens, self::ABOUT) !== []) {
            return false;
        }

        // The secret word must end the name: "password" and "user_password" hold one, "password_policy" does not.
        $joined = '';
        for ($i = \count($tokens) - 1; $i >= 0; --$i) {
            $joined = $tokens[$i].$joined;
            if (\in_array($joined, self::KEYS, true)) {
                return true;
            }
        }

        return false;
    }
}
