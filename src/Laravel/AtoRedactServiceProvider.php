<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Laravel;

use ClauseEight\AtoRedact\Detector\Detectors;
use ClauseEight\AtoRedact\KeyDictionary;
use ClauseEight\AtoRedact\Masker;
use ClauseEight\AtoRedact\Monolog\RedactProcessor;
use ClauseEight\AtoRedact\Redactor;
use ClauseEight\AtoRedact\Samples;
use Illuminate\Log\LogManager;
use Illuminate\Support\ServiceProvider;

/**
 * Masks EU personal data in every record of every configured log channel, after the channel's other processors.
 */
final class AtoRedactServiceProvider extends ServiceProvider
{
    public const DETECTOR_TAG = 'ato-redact.detector';

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/ato-redact.php', 'ato-redact');

        $this->app->singleton(Redactor::class, static function ($app): Redactor {
            $config = $app['config']['ato-redact'];

            $custom = [
                ...array_map(static fn (string $class) => $app->make($class), $config['custom_detectors'] ?? []),
                ...$app->tagged(self::DETECTOR_TAG),
            ];

            return new Redactor(
                Detectors::create($config['detectors'], $custom, self::countries($config['countries'] ?? null)),
                KeyDictionary::default(),
                new Masker($config['token_key'] ?: null),
                $config['key_categories'],
                $config['keep_keys'],
                $config['max_length'],
                ($config['keep_samples'] ?? true) ? Samples::default() : null,
            );
        });

        $this->app->singleton(RedactProcessor::class, static fn ($app) => new RedactProcessor($app->make(Redactor::class)));
    }

    public function boot(): void
    {
        $this->publishes([__DIR__.'/../../config/ato-redact.php' => $this->app->configPath('ato-redact.php')], 'ato-redact-config');

        if (! $this->app['config']->get('ato-redact.enabled')) {
            return;
        }

        $config = $this->app['config'];
        foreach (array_keys($config->get('logging.channels', [])) as $channel) {
            $taps = (array) $config->get("logging.channels.{$channel}.tap", []);
            if (! \in_array(RedactTap::class, $taps, true)) {
                $config->set("logging.channels.{$channel}.tap", [...$taps, RedactTap::class]);
            }
        }

        if ($this->app->resolved('log')) {
            $tap = $this->app->make(RedactTap::class);
            foreach ($this->app->make(LogManager::class)->getChannels() as $logger) {
                $tap($logger);
            }
        }
    }

    /**
     * @param list<string>|string|null $countries a list, or comma-separated as from an environment variable
     *
     * @return list<string>|null
     */
    private static function countries(array|string|null $countries): ?array
    {
        if (\is_string($countries)) {
            $countries = array_values(array_filter(array_map('trim', explode(',', $countries)), 'strlen'));
        }

        return $countries === [] ? null : $countries;
    }
}
