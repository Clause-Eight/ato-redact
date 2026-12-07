<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Tests\Laravel;

use ClauseEight\AtoRedact\Detector\Detectors;
use ClauseEight\AtoRedact\Laravel\AtoRedactServiceProvider;
use ClauseEight\AtoRedact\Laravel\RedactTap;
use ClauseEight\AtoRedact\Tests\Fixtures\CustomerIdDetector;
use ClauseEight\AtoRedact\Tests\Symfony\UrlProcessor;
use ClauseEight\AtoRedact\Tests\Synthetic;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\StreamHandler;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use Orchestra\Testbench\TestCase;

final class LaravelTest extends TestCase
{
    private string $logFile;

    protected function getPackageProviders($app): array
    {
        return [AtoRedactServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $this->logFile = tempnam(sys_get_temp_dir(), 'ato-redact-laravel');

        $app['config']->set('logging.default', 'stack');
        $app['config']->set('logging.channels.stack', ['driver' => 'stack', 'channels' => ['json']]);
        $app['config']->set('logging.channels.json', [
            'driver' => 'monolog',
            'handler' => StreamHandler::class,
            'handler_with' => ['stream' => $this->logFile],
            'formatter' => JsonFormatter::class,
            'processors' => [UrlProcessor::class],
        ]);
    }

    protected function countriesFromEnvironment($app): void
    {
        $app['config']->set('ato-redact.countries', 'ro, bg');
    }

    protected function configureCustomDetector($app): void
    {
        $app['config']->set('ato-redact.custom_detectors', [CustomerIdDetector::class]);
    }

    protected function tagCustomDetector($app): void
    {
        $app->tag([CustomerIdDetector::class], AtoRedactServiceProvider::DETECTOR_TAG);
    }

    protected function disable($app): void
    {
        $app['config']->set('ato-redact.enabled', false);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        @unlink($this->logFile);
    }

    public function testRedactsTheDefaultStackAndItsChannels(): void
    {
        $email = Synthetic::valid('email');
        $cnp = Synthetic::valid('ro-cnp');
        UrlProcessor::$url = "/account?email={$email}";
        Context::add('customer_email', $email);

        Log::info('Signup from {email}', ['email' => $email, 'cnp' => $cnp]);
        Log::channel('json')->warning("Refund to {$cnp} failed");

        $log = file_get_contents($this->logFile);
        self::assertStringNotContainsString($email, $log);
        self::assertStringNotContainsString($cnp, $log);
        self::assertStringContainsString('"email":"[contact]"', $log);
        self::assertStringContainsString('"url":"/account?email=[email]"', $log);
        self::assertStringContainsString('"customer_email":"[contact]"', $log);
        self::assertStringContainsString('Refund to [ro-cnp] failed', $log);
        self::assertSame(2, substr_count($log, "\n"));
    }

    public function testReportedExceptionsAreRedacted(): void
    {
        $email = Synthetic::valid('email');
        UrlProcessor::$url = '/';

        report(new \RuntimeException("Duplicate entry '{$email}' for key 'users_email_unique'"));

        $log = file_get_contents($this->logFile);
        self::assertStringNotContainsString($email, $log);
        self::assertStringContainsString("Duplicate entry '[email]'", $log);
    }

    public function testOnDemandChannelsCanBeTapped(): void
    {
        $email = Synthetic::valid('email');
        $logger = Log::build([
            'driver' => 'monolog',
            'handler' => StreamHandler::class,
            'handler_with' => ['stream' => $this->logFile],
            'formatter' => JsonFormatter::class,
        ]);
        app(RedactTap::class)($logger);
        Context::add('customer_email', $email);

        $logger->info("to {$email}");

        $log = file_get_contents($this->logFile);
        self::assertStringNotContainsString($email, $log);
        self::assertStringContainsString('"customer_email":"[contact]"', $log);
    }

    #[DefineEnvironment('countriesFromEnvironment')]
    public function testCountriesCanComeFromAnEnvironmentList(): void
    {
        $ids = array_map(static fn ($d) => $d->id(), Detectors::create(countries: ['RO', 'BG']));
        $redactor = $this->app->make(\ClauseEight\AtoRedact\Redactor::class);
        $detectors = (new \ReflectionProperty($redactor, 'detectors'))->getValue($redactor);

        self::assertSame($ids, array_map(static fn ($d) => $d->id(), $detectors));
    }

    #[DefineEnvironment('configureCustomDetector')]
    public function testRunsCustomDetectorsFromConfig(): void
    {
        $this->assertCustomDetectorRuns();
    }

    #[DefineEnvironment('tagCustomDetector')]
    public function testRunsTaggedCustomDetectors(): void
    {
        $this->assertCustomDetectorRuns();
    }

    private function assertCustomDetectorRuns(): void
    {
        UrlProcessor::$url = '/';

        Log::info('Refund for '.CustomerIdDetector::VALID.', not '.CustomerIdDetector::INVALID);

        self::assertStringContainsString('"message":"Refund for [acme-customer-id], not '.CustomerIdDetector::INVALID.'"', file_get_contents($this->logFile));
    }

    #[DefineEnvironment('disable')]
    public function testCanBeDisabled(): void
    {
        $email = Synthetic::valid('email');
        UrlProcessor::$url = '/';

        Log::info("to {$email}");

        self::assertStringContainsString($email, file_get_contents($this->logFile));
    }
}
