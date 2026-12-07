<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact;

use ClauseEight\AtoRedact\DependencyInjection\RedactLastPass;
use ClauseEight\AtoRedact\Detector\Detectors;
use ClauseEight\AtoRedact\Monolog\RedactProcessor;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/**
 * Masks EU personal data in every log record of every channel, after all other logger processors have run.
 */
final class AtoRedactBundle extends AbstractBundle
{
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
                ->arrayNode('detectors')
                    ->info('Detectors to run on values. Default: all.')
                    ->enumPrototype()->values(array_keys(Detectors::available()))->end()
                    ->defaultValue(array_keys(Detectors::available()))
                ->end()
                ->arrayNode('key_categories')
                    ->info('Data categories masked by key name. Special categories (GDPR Art. 9) are always masked.')
                    ->enumPrototype()
                        ->values(['name', 'contact', 'address', 'government-identifier', 'financial', 'birth-date', 'location', 'online-identifier', 'demographic', 'special-category'])
                    ->end()
                    ->defaultValue(Redactor::DEFAULT_KEY_CATEGORIES)
                ->end()
                ->arrayNode('keep_keys')
                    ->info('Context keys never masked by name, such as "email_template".')
                    ->scalarPrototype()->end()
                ->end()
                ->integerNode('max_length')->min(1024)->defaultValue(65536)->end()
            ->end();
    }

    /** @param array{enabled: bool, token_key: ?string, detectors: list<string>, key_categories: list<string>, keep_keys: list<string>, max_length: int} $config */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        if (! $config['enabled']) {
            return;
        }

        $services = $container->services();

        $services->set('ato_redact.key_dictionary', KeyDictionary::class)
            ->factory([KeyDictionary::class, 'default']);

        $services->set('ato_redact.masker', Masker::class)
            ->args([$config['token_key']]);

        $services->set('ato_redact.detectors', 'array')
            ->factory([Detectors::class, 'create'])
            ->args([$config['detectors']]);

        $services->set('ato_redact.redactor', Redactor::class)
            ->args([
                service('ato_redact.detectors'),
                service('ato_redact.key_dictionary'),
                service('ato_redact.masker'),
                $config['key_categories'],
                $config['keep_keys'],
                $config['max_length'],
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
