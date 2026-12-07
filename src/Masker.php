<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact;

/**
 * Turns a personal-data value into a token that says what was there.
 *
 * GDPR: without a key the token is a label only. With a key it carries a keyed hash, so the same value gets the
 * same token across records; that is pseudonymised data (Art. 4(5)), still personal data for whoever holds the key.
 */
final class Masker
{
    public function __construct(
        #[\SensitiveParameter] private readonly ?string $key = null,
    ) {
    }

    public function mask(string $kind, string $value): string
    {
        if ($this->key === null || $this->key === '') {
            return '['.$kind.']';
        }

        return '['.$kind.':'.substr(hash_hmac('sha256', $value, $this->key), 0, 8).']';
    }
}
