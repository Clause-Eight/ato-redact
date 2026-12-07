<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Tests\Laravel;

use ClauseEight\AtoRedact\Laravel\RedactTap;
use ClauseEight\AtoRedact\Monolog\RedactProcessor;
use Illuminate\Log\Logger;
use Monolog\Logger as Monolog;
use PHPUnit\Framework\TestCase;

final class RedactTapTest extends TestCase
{
    public function testPutsRedactionAfterTheOtherProcessorsOnce(): void
    {
        $first = static fn ($r) => $r;
        $second = static fn ($r) => $r;
        $redact = RedactProcessor::default();
        $monolog = new Monolog('app', [], [$first, $redact, $second]);

        $tap = new RedactTap($redact);
        $tap(new Logger($monolog));
        $tap(new Logger($monolog));

        self::assertSame([$first, $second, $redact], $monolog->getProcessors());
    }
}
