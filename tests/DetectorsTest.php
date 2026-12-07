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

    public function testCountriesPickTheirNationalDetectorsAndEveryOther(): void
    {
        $ids = array_map(static fn ($d) => $d->id(), Detectors::create(null, [new CustomerIdDetector()], ['ro', 'EL']));

        self::assertContains('ro-cnp', $ids);
        self::assertContains('gr-afm', $ids);
        self::assertContains('email', $ids);
        self::assertContains('eu-phone', $ids);
        self::assertContains('acme-customer-id', $ids);
        self::assertNotContains('pl-pesel', $ids);
        self::assertNotContains('hu-taj', $ids);
    }

    public function testSlovakiaSharesTheCzechBirthNumber(): void
    {
        $ids = array_map(static fn ($d) => $d->id(), Detectors::create(countries: ['SK']));

        self::assertContains('cz-birth-number', $ids);
        self::assertNotContains('cz-bank-account', $ids);
    }

    public function testRejectsAnUnknownCountry(): void
    {
        $this->expectExceptionMessage('No national detectors for country "XX"; available: AT, BE,');

        Detectors::create(countries: ['XX']);
    }

    public function testRejectsIdsAndCountriesTogether(): void
    {
        $this->expectExceptionMessage('Choose detectors by id or by country, not both.');

        Detectors::create(['email'], [], ['RO']);
    }
}
