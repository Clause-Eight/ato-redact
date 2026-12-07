<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Tests\Fixtures;

use ClauseEight\AtoRedact\Detector\AbstractDetector;
use ClauseEight\AtoRedact\Detector\Check;

/** An app's own identifier: CUS- and eight digits, the last a Luhn check digit. */
final class CustomerIdDetector extends AbstractDetector
{
    public const VALID = 'CUS-12345674';
    public const INVALID = 'CUS-12345675';

    public function __construct(private readonly string $id = 'acme-customer-id')
    {
    }

    public function id(): string
    {
        return $this->id;
    }

    public function pattern(): string
    {
        return '/CUS-\d{8}/';
    }

    public function needs(): ?string
    {
        return 'CUS-';
    }

    public function valid(string $normalized): bool
    {
        return Check::luhn(substr($normalized, 4));
    }
}
