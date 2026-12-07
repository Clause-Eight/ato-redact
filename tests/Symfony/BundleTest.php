<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Tests\Symfony;

use ClauseEight\AtoRedact\Tests\Fixtures\CustomerIdDetector;
use ClauseEight\AtoRedact\Tests\Synthetic;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Filesystem\Filesystem;

final class BundleTest extends TestCase
{
    private string $logFile;

    /** @var array{0: callable|null, 1: callable|null} */
    private array $handlers;

    protected function setUp(): void
    {
        $this->logFile = tempnam(sys_get_temp_dir(), 'ato-redact-log');
        $this->handlers = [self::current('exception'), self::current('error')];
    }

    protected function tearDown(): void
    {
        foreach (['exception' => $this->handlers[0], 'error' => $this->handlers[1]] as $type => $original) {
            for ($i = 0; $i < 10 && self::current($type) !== $original; ++$i) {
                $type === 'exception' ? restore_exception_handler() : restore_error_handler();
            }
        }

        @unlink($this->logFile);
        (new Filesystem())->remove(sys_get_temp_dir().'/ato-redact-tests');
    }

    private static function current(string $type): ?callable
    {
        if ($type === 'exception') {
            $handler = set_exception_handler(null);
            restore_exception_handler();
        } else {
            $handler = set_error_handler(null);
            restore_error_handler();
        }

        return $handler;
    }

    public function testRedactsEveryChannelAfterOtherProcessors(): void
    {
        $email = Synthetic::valid('email');
        $cnp = Synthetic::valid('ro-cnp');
        UrlProcessor::$url = "/account?email={$email}";

        $kernel = new TestKernel($this->logFile);
        $kernel->boot();
        $container = $kernel->getContainer();

        /** @var LoggerInterface $app */
        $app = $container->get('test.service_container')->get('monolog.logger');
        /** @var LoggerInterface $payments */
        $payments = $container->get('test.service_container')->get('monolog.logger.payments');

        $app->info('Signup for {email}', ['email' => $email]);
        $payments->error('Refund failed', ['customer' => ['cnp' => $cnp, 'note' => "cnp {$cnp}"], 'exception' => new \RuntimeException("no account for {$email}")]);

        $log = file_get_contents($this->logFile);
        $kernel->shutdown();

        self::assertStringNotContainsString($email, $log);
        self::assertStringNotContainsString($cnp, $log);
        self::assertStringContainsString('"message":"Signup for [contact]"', $log);
        self::assertStringContainsString('"url":"/account?email=[email]"', $log);
        self::assertStringContainsString('"channel":"payments"', $log);
        self::assertStringContainsString('no account for [email]', $log);
    }

    public function testPublishedSamplesAreKeptUnlessConfigured(): void
    {
        UrlProcessor::$url = '/';

        foreach ([[], ['keep_samples' => false]] as $config) {
            $kernel = new TestKernel($this->logFile, $config);
            $kernel->boot();
            $kernel->getContainer()->get('test.service_container')->get('monolog.logger')->info('paid with 4242424242424242');
            $kernel->shutdown();
        }

        $log = file_get_contents($this->logFile);
        self::assertStringContainsString('"message":"paid with 4242424242424242"', $log);
        self::assertStringContainsString('"message":"paid with [card]"', $log);
    }

    public function testRunsTheDetectorsOfTheConfiguredCountries(): void
    {
        $cnp = Synthetic::valid('ro-cnp');
        UrlProcessor::$url = '/';

        $kernel = new TestKernel($this->logFile, ['countries' => ['RO']]);
        $kernel->boot();
        $redactor = $kernel->getContainer()->get('test.service_container')->get('ato_redact.redactor');
        $detectors = (new \ReflectionProperty($redactor, 'detectors'))->getValue($redactor);
        $kernel->getContainer()->get('test.service_container')->get('monolog.logger')->info("cnp {$cnp}");
        $kernel->shutdown();

        $ids = array_map(static fn ($d) => $d->id(), $detectors);
        self::assertContains('ro-cnp', $ids);
        self::assertNotContains('pl-pesel', $ids);
        self::assertStringContainsString('"message":"cnp [ro-cnp]"', file_get_contents($this->logFile));
    }

    public function testRejectsDetectorsAndCountriesTogether(): void
    {
        $this->expectExceptionMessage('Set either detectors or countries, not both.');

        (new TestKernel($this->logFile, ['detectors' => ['email'], 'countries' => ['RO']]))->boot();
    }

    public function testAutoconfiguresCustomDetectors(): void
    {
        UrlProcessor::$url = '/';

        $kernel = new TestKernel($this->logFile);
        $kernel->boot();
        $kernel->getContainer()->get('test.service_container')->get('monolog.logger')
            ->info('Refund for '.CustomerIdDetector::VALID.', not '.CustomerIdDetector::INVALID);
        $kernel->shutdown();

        self::assertStringContainsString('"message":"Refund for [acme-customer-id], not '.CustomerIdDetector::INVALID.'"', file_get_contents($this->logFile));
    }

    public function testTokenKeyAndDisabling(): void
    {
        $email = Synthetic::valid('email');
        UrlProcessor::$url = '/';

        $kernel = new TestKernel($this->logFile, ['token_key' => 'k', 'detectors' => ['email']]);
        $kernel->boot();
        $kernel->getContainer()->get('test.service_container')->get('monolog.logger')->info("to {$email}");
        $kernel->shutdown();

        self::assertMatchesRegularExpression('/"message":"to \[email:[0-9a-f]{8}\]"/', file_get_contents($this->logFile));

        file_put_contents($this->logFile, '');
        $kernel = new TestKernel($this->logFile, ['enabled' => false]);
        $kernel->boot();
        $kernel->getContainer()->get('test.service_container')->get('monolog.logger')->info("to {$email}");
        $kernel->shutdown();

        self::assertStringContainsString($email, file_get_contents($this->logFile));
    }
}
