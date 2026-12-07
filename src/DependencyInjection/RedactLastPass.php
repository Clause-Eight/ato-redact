<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\DependencyInjection;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Makes the redaction processor run after every other logger processor, on every channel.
 *
 * Monolog runs processors in reverse order of pushProcessor() calls, and MonologBundle versions differ in how tag
 * priorities map to that order, so the processor is not tagged: this pass, which runs after MonologBundle's, puts
 * its pushProcessor() call before all others on each logger that receives processors.
 *
 * GDPR: data that other processors add (request URLs, user names) is masked too.
 */
final class RedactLastPass implements CompilerPassInterface
{
    public const PROCESSOR = 'ato_redact.monolog_processor';

    public function process(ContainerBuilder $container): void
    {
        if (! $container->hasDefinition(self::PROCESSOR) || ! $container->hasDefinition('monolog.logger_prototype')) {
            return;
        }

        $loggers = array_keys($container->findTaggedServiceIds('monolog.channel_logger')) ?: ['monolog.logger_prototype'];

        foreach ($loggers as $id) {
            $definition = $container->getDefinition($id);
            $definition->setMethodCalls([['pushProcessor', [new Reference(self::PROCESSOR)]], ...$definition->getMethodCalls()]);
        }
    }
}
