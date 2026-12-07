<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Tests\Symfony;

use ClauseEight\AtoRedact\Tests\Synthetic;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Filesystem\Filesystem;

final class BundleTest extends TestCase
{
    private string $logFile;

    protected function setUp(): void
    {
        $this->logFile = tempnam(sys_get_temp_dir(), 'ato-redact-log');
    }

    protected function tearDown(): void
    {
        @unlink($this->logFile);
        (new Filesystem())->remove(sys_get_temp_dir().'/ato-redact-tests');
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
