<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Tests\Symfony;

use ClauseEight\AtoRedact\AtoRedactBundle;
use ClauseEight\AtoRedact\Tests\Fixtures\CustomerIdDetector;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\MonologBundle\MonologBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;

final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    /** @param array<string, mixed> $redactConfig */
    public function __construct(
        private readonly string $logFile,
        private readonly array $redactConfig = [],
    ) {
        parent::__construct('test', false);
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new MonologBundle();
        yield new AtoRedactBundle();
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir().'/ato-redact-tests/'.md5($this->logFile.serialize($this->redactConfig)).'/cache';
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir().'/ato-redact-tests/logs';
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', ['test' => true, 'secret' => 'test', 'http_method_override' => false, 'handle_all_throwables' => true, 'php_errors' => ['log' => true]]);
        $container->extension('monolog', [
            'channels' => ['payments'],
            'handlers' => [
                'stdout' => ['type' => 'stream', 'path' => $this->logFile, 'level' => 'debug', 'formatter' => 'monolog.formatter.json'],
            ],
        ]);
        $container->extension('ato_redact', $this->redactConfig);

        $container->services()
            ->set('test.customer_id_detector', CustomerIdDetector::class)
            ->autoconfigure();

        $container->services()
            ->set('test.url_processor', UrlProcessor::class)
            ->tag('monolog.processor', ['priority' => -4096]);

        $container->services()
            ->set('test.url_processor_high', UrlProcessor::class)
            ->tag('monolog.processor', ['priority' => 4096]);
    }
}
