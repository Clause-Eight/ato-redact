<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Laravel;

use ClauseEight\AtoRedact\Monolog\RedactProcessor;
use Illuminate\Log\Logger;
use Monolog\Logger as Monolog;

/**
 * Log channel tap that puts the redaction processor after the channel's other processors.
 *
 * Monolog runs the last pushed processor first, so a plain pushProcessor() would run before the processors a channel
 * already has and miss what they add. The tap rebuilds the list with redaction at the end, once, even on a stack
 * channel that collects its channels' processors.
 *
 * GDPR: data that other processors add (request URLs, user names) is masked too.
 */
final class RedactTap
{
    public function __construct(
        private readonly RedactProcessor $processor,
    ) {
    }

    public function __invoke(Logger $logger): void
    {
        $monolog = $logger->getLogger();
        if (! $monolog instanceof Monolog) {
            return;
        }

        $others = array_values(array_filter($monolog->getProcessors(), static fn ($p) => ! $p instanceof RedactProcessor));
        while ($monolog->getProcessors() !== []) {
            $monolog->popProcessor();
        }

        $monolog->pushProcessor($this->processor);
        foreach (array_reverse($others) as $processor) {
            $monolog->pushProcessor($processor);
        }
    }
}
