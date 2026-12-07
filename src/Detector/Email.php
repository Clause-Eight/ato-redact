<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "email". Addresses on documentation and test domains are left alone. */
final class Email extends AbstractDetector
{
    private const EXAMPLE_DOMAINS = [
        'example.com', 'example.org', 'example.net', 'example', 'test', 'invalid', 'localhost',
        'test.com', 'email.com', 'domain.com', 'yourdomain.com', 'mydomain.com', 'yourcompany.com', 'company.com',
        'abc.com', 'xyz.com', 'foo.com', 'bar.com', 'baz.com', 'foobar.com', 'acme.com', 'sample.com', 'somewhere.com',
        'someone.com',
    ];

    public function id(): string
    {
        return 'email';
    }

    public function pattern(): string
    {
        return '/[A-Za-z0-9._%+-]{1,64}@[A-Za-z0-9-]{1,63}(?:\.[A-Za-z0-9-]{1,63})*\.[A-Za-z]{2,24}/';
    }

    public function needs(): ?string
    {
        return '@';
    }

    public function valid(string $normalized): bool
    {
        $at = strrpos($normalized, '@');
        if ($at === false || $at === 0 || str_contains($normalized, '..')) {
            return false;
        }

        $domain = strtolower(substr($normalized, $at + 1));
        foreach (self::EXAMPLE_DOMAINS as $example) {
            if ($domain === $example || str_ends_with($domain, '.'.$example)) {
                return false;
            }
        }

        return true;
    }
}
