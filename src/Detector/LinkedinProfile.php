<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

/** ATO detector "linkedin-profile": a linkedin.com/in/ profile address with a custom URL of 3 to 100 characters. */
final class LinkedinProfile extends AbstractDetector
{
    // Custom URLs are 3 to 100 letters, digits and hyphens (https://www.linkedin.com/help/linkedin/answer/a542685);
    // /in/ always names a person, companies and schools live elsewhere.
    private const HOSTS = ['', 'www', 'm', 'mobile', 'web'];

    /** Names that stand in for a real account in templates and documentation. */
    private const PLACEHOLDERS = [
        'username', 'yourusername', 'your_username', 'yourname', 'your-name', 'yourprofile', 'your-profile', 'yourhandle',
        'handle', 'user', 'example', 'johndoe', 'john-doe', 'janedoe', 'jane-doe', 'profile', 'name', 'xxx', 'xxxxx', 'me',
        'someone',
    ];

    public function id(): string
    {
        return 'linkedin-profile';
    }

    public function pattern(): string
    {
        return '~(?:https?://)?(?:[A-Za-z0-9-]+\.)*linkedin\.com/in/[\p{L}\p{N}%_-]{3,100}~u';
    }

    public function needs(): ?string
    {
        return 'linkedin.com/in/';
    }

    public function keywords(): array
    {
        return ['linkedin url', 'linkedin profile', 'linkedinurl', 'profile url', 'profileurl', 'social profile'];
    }

    public function valid(string $normalized): bool
    {
        $s = $normalized;
        foreach (['https://', 'http://'] as $prefix) {
            if (str_starts_with($s, $prefix)) {
                $s = substr($s, \strlen($prefix));
            }
        }
        $slash = strpos($s, '/');
        if ($slash === false) {
            return false;
        }
        $labels = explode('.', mb_strtolower(substr($s, 0, $slash), 'UTF-8'));
        $path = substr($s, $slash + 1);
        $n = \count($labels);
        if ($n < 2 || $labels[$n - 1] !== 'com' || $labels[$n - 2] !== 'linkedin') {
            return false;
        }
        $sub = implode('.', \array_slice($labels, 0, $n - 2));
        if (! \in_array($sub, self::HOSTS, true) && ! (\strlen($sub) === 2 && $sub !== 'm')) {
            return false;
        }

        if (str_starts_with($path, 'in/')) {
            $path = substr($path, 3);
        }
        // Go's url.PathUnescape fails on a % not followed by two hex digits.
        if (preg_match('/%(?![0-9A-Fa-f]{2})/', $path) === 1) {
            return false;
        }
        $slug = rawurldecode($path);
        $lower = mb_strtolower($slug, 'UTF-8');
        if (mb_strlen($slug, 'UTF-8') < 3 || \in_array($lower, self::PLACEHOLDERS, true)) {
            return false;
        }

        return trim($slug, '-_') !== '' && ! str_contains($lower, 'linkedin');
    }
}
