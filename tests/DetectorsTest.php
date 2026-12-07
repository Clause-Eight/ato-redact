<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Tests;

use ClauseEight\AtoRedact\Detector\Detectors;
use ClauseEight\AtoRedact\Detector\Email;
use ClauseEight\AtoRedact\Redactor;
use ClauseEight\AtoRedact\Tests\Fixtures\CustomerIdDetector;
use PHPUnit\Framework\TestCase;

final class DetectorsTest extends TestCase
{
    public function testCustomDetectorsRunAfterTheBuiltInOnes(): void
    {
        $detectors = Detectors::create(null, [new CustomerIdDetector()]);

        self::assertSame([...array_keys(Detectors::available()), 'acme-customer-id'], array_map(static fn ($d) => $d->id(), $detectors));

        $redactor = new Redactor($detectors);
        self::assertSame(
            'Refund for [acme-customer-id], not '.CustomerIdDetector::INVALID,
            $redactor->redactString('Refund for '.CustomerIdDetector::VALID.', not '.CustomerIdDetector::INVALID),
        );
    }

    public function testAListPicksBuiltInAndCustomDetectorsById(): void
    {
        $detectors = Detectors::create(['acme-customer-id', 'email'], [new CustomerIdDetector()]);

        self::assertInstanceOf(CustomerIdDetector::class, $detectors[0]);
        self::assertInstanceOf(Email::class, $detectors[1]);
    }

    public function testRejectsADuplicateId(): void
    {
        $this->expectExceptionMessage('Detector id "email" of '.CustomerIdDetector::class.' is already used by '.Email::class.'.');

        Detectors::create(null, [new CustomerIdDetector('email')]);
    }

    public function testRejectsAnUnknownId(): void
    {
        $this->expectExceptionMessage('Unknown detector "nope"; available: '.implode(', ', [...array_keys(Detectors::available()), 'acme-customer-id']).'.');

        Detectors::create(['nope'], [new CustomerIdDetector()]);
    }
}
