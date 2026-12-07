<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Tests;

use ClauseEight\AtoRedact\KeyDictionary;
use ClauseEight\AtoRedact\Masker;
use ClauseEight\AtoRedact\Redactor;
use ClauseEight\AtoRedact\Secrets;
use PHPUnit\Framework\TestCase;

final class SecretsTest extends TestCase
{
    public function testMasksValuesUnderSecretKeysWithALabelOnly(): void
    {
        $redactor = new Redactor(keys: KeyDictionary::default(), masker: new Masker('k'));
        $keys = ['password', 'user_password', 'apiKey', 'Authorization', 'client_secret', 'accessToken', 'cvv', 'cvc2', 'pin', 'otp', 'Set-Cookie', 'parola', 'jelszó'];

        $out = $redactor->redactArray(array_fill_keys($keys, 'n0t-a-real-value-123'));

        self::assertSame(array_fill_keys($keys, '[secret]'), $out);
    }

    public function testLeavesKeysThatDescribeASecret(): void
    {
        $secrets = new Secrets();

        foreach (['token_type', 'tokenExpiresAt', 'password_policy', 'passwordResetAt', 'apiKeyId', 'tokenCount', 'pinned', 'cid', 'bypass', 'keyboard', 'cache_key', 'signatureAlgorithm'] as $key) {
            self::assertFalse($secrets->isSecretKey($key), $key);
        }
    }

    public function testMasksSecretsInText(): void
    {
        $r = Redactor::default();

        self::assertSame('Authorization: Bearer [secret]', $r->redactString('Authorization: Bearer abc123DEF456ghi789'));
        self::assertSame('Basic [secret] rejected', $r->redactString('Basic dXNlcjpwYXNzd29yZDE= rejected'));
        self::assertSame('login password=[secret]&user=7', $r->redactString('login password=hunter22&user=7'));
        self::assertSame('{"amount":10,"cvv":"[secret]","apiKey":"[secret]"}', $r->redactString('{"amount":10,"cvv":"123","apiKey":"sk_live_x"}', 'body'));
        self::assertSame('payload {"cvv":"[secret]"} rejected', $r->redactString('payload {"cvv":"123"} rejected'));
        self::assertSame('callback with [secret]', $r->redactString('callback with eyJhbGciOiJIUzI1NiJ9.eyJzY29wZSI6InJlYWQifQ.c2lnbmF0dXJl'));
    }

    public function testLeavesProseAboutSecrets(): void
    {
        foreach (['Bearer token missing', 'Basic authentication failed', 'the token expired at 10:00', 'password reset requested', 'spin=3', 'pinned: true', 'token_type=bearer'] as $text) {
            self::assertSame($text, Redactor::default()->redactString($text), $text);
        }
    }

    public function testCanBeTurnedOff(): void
    {
        $redactor = new Redactor(keys: KeyDictionary::default(), keyCategories: ['name']);

        self::assertSame(['password' => 'hunter22'], $redactor->redactArray(['password' => 'hunter22']));
        self::assertSame('password=hunter22', $redactor->redactString('password=hunter22'));
    }
}
