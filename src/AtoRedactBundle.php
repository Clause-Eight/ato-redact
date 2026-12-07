<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact;

use ClauseEight\AtoRedact\DependencyInjection\RedactLastPass;
use ClauseEight\AtoRedact\Detector\Detector;
use ClauseEight\AtoRedact\Detector\Detectors;
use ClauseEight\AtoRedact\Monolog\RedactProcessor;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_iterator;

/**
 * Masks EU personal data in every log record of every channel, after all other logger processors have run.
 */
final class AtoRedactBundle extends AbstractBundle
{
    public const DETECTOR_TAG = 'ato_redact.detector';

    protected string $extensionAlias = 'ato_redact';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->booleanNode('enabled')->defaultTrue()->end()
                ->scalarNode('token_key')
                    ->info('Secret for keyed-hash tokens ([email:3f9a1c0b]). Leave empty for plain labels ([email]).')
                    ->defaultNull()
                ->end()
                ->variableNode('detectors')
                    ->info('Ids of the detectors to run on values, built-in or custom. Default: all.')
                    ->defaultNull()
                    ->validate()
                        ->ifTrue(static fn ($ids) => $ids !== null && (! \is_array($ids) || ! array_is_list($ids) || array_filter($ids, 'is_string') !== $ids))
                        ->thenInvalid('Expected a list of detector ids, got %s.')
                    ->end()
                ->end()
                ->variableNode('countries')
                    ->info('Instead of detectors: run the national detectors of these countries (ISO 3166 codes, such as RO, BG, HU) and every detector that is not national. Default: all countries.')
                    ->defaultNull()
                    ->validate()
                        ->ifTrue(static fn ($codes) => \is_array($codes) && array_diff(array_map(static fn ($c) => \is_string($c) ? strtoupper($c) : $c, $codes), [...Detectors::countries(), 'EL']) !== [])
                        ->thenInvalid('Unknown country in %s; available: '.implode(', ', Detectors::countries()).'.')
                    ->end()
                ->end()
                ->arrayNode('key_categories')
                    ->info('Data categories masked by key name. Special categories (GDPR Art. 9) are always masked.')
                    ->enumPrototype()
                        ->values(['name', 'contact', 'address', 'government-identifier', 'financial', 'birth-date', 'location', 'online-identifier', 'demographic', 'special-category', 'secret'])
                    ->end()
                    ->defaultValue(Redactor::DEFAULT_KEY_CATEGORIES)
                ->end()
                ->arrayNode('keep_keys')
                    ->info('Context keys never masked by name, such as "email_template".')
                    ->scalarPrototype()->end()
                ->end()
                ->integerNode('max_length')->min(1024)->defaultValue(65536)->end()
                ->booleanNode('keep_samples')
                    ->info('Leave published sample values (test card numbers, specimen documents) unmasked.')
                    ->defaultTrue()
                ->end()
            ->end()
            ->validate()
                ->ifTrue(static fn (array $config) => $config['detectors'] !== null && $config['countries'] !== null)
                ->thenInvalid('Set either detectors or countries, not both.')
            ->end();
    }

    /** @param array{enabled: bool, token_key: ?string, detectors: list<string>|null, countries: list<string>|null, key_categories: list<string>, keep_keys: list<string>, max_length: int, keep_samples: bool} $config */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $builder->registerForAutoconfiguration(Detector::class)->addTag(self::DETECTOR_TAG);

        if (! $config['enabled']) {
            return;
        }

        $services = $container->services();

        $services->set('ato_redact.key_dictionary', KeyDictionary::class)
            ->factory([KeyDictionary::class, 'default']);

        $services->set('ato_redact.samples', Samples::class)
            ->factory([Samples::class, 'default']);

        $services->set('ato_redact.masker', Masker::class)
            ->args([$config['token_key']]);

        $services->set('ato_redact.detectors', 'array')
            ->factory([Detectors::class, 'create'])
            ->args([$config['detectors'], tagged_iterator(self::DETECTOR_TAG), $config['countries']]);

        $services->set('ato_redact.redactor', Redactor::class)
            ->args([
                service('ato_redact.detectors'),
                service('ato_redact.key_dictionary'),
                service('ato_redact.masker'),
                $config['key_categories'],
                $config['keep_keys'],
                $config['max_length'],
                $config['keep_samples'] ? service('ato_redact.samples') : null,
            ]);
        $services->alias(Redactor::class, 'ato_redact.redactor');

        $services->set(RedactLastPass::PROCESSOR, RedactProcessor::class)
            ->args([service('ato_redact.redactor')]);
    }

    public function build(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new RedactLastPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, -100);
    }

    public function getPath(): string
    {
        return \dirname(__DIR__);
    }
}
