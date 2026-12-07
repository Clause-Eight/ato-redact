<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Tests;

use ClauseEight\AtoRedact\Monolog\RedactProcessor;
use ClauseEight\AtoRedact\Redactor;
use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\StreamHandler;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\LogRecord;
use PHPUnit\Framework\TestCase;

final class RedactProcessorTest extends TestCase
{
    public function testRedactsMessageContextAndExtra(): void
    {
        $email = Synthetic::valid('email');
        $iban = Synthetic::valid('iban');
        $handler = new TestHandler();
        $logger = new Logger('app', [$handler]);
        $logger->pushProcessor(RedactProcessor::default());
        $logger->pushProcessor(static fn (LogRecord $r) => $r->with(extra: ['url' => "/reset?to={$email}"]));

        $logger->warning("Payment from {$iban} failed", ['email' => $email, 'attempt' => 2]);

        $record = $handler->getRecords()[0];
        self::assertSame('Payment from [iban] failed', $record->message);
        self::assertSame(['email' => '[contact]', 'attempt' => 2], $record->context);
        self::assertSame(['url' => '/reset?to=[email]'], $record->extra);
    }

    public function testExceptionsReachTheFormatterRedacted(): void
    {
        $email = Synthetic::valid('email');
        $stream = fopen('php://memory', 'w+');
        $handler = (new StreamHandler($stream))->setFormatter(new JsonFormatter(includeStacktraces: true));
        $logger = new Logger('app', [$handler], [RedactProcessor::default()]);

        $logger->error('Signup failed', ['exception' => new \RuntimeException("Duplicate entry '{$email}'")]);

        rewind($stream);
        $line = stream_get_contents($stream);
        self::assertStringNotContainsString($email, $line);
        self::assertStringContainsString("Duplicate entry '[email]'", $line);
        self::assertStringContainsString('RuntimeException', $line);
    }

    public function testFailsClosed(): void
    {
        $broken = new class extends \ClauseEight\AtoRedact\Detector\AbstractDetector {
            public function id(): string
            {
                return 'broken';
            }

            public function pattern(): string
            {
                return '/x/';
            }

            public function valid(string $normalized): bool
            {
                throw new \RuntimeException("cannot check {$normalized} for someone@mail.eu");
            }
        };
        $processor = new RedactProcessor(new Redactor([$broken]));
        $record = new LogRecord(new \DateTimeImmutable(), 'app', Level::Info, 'x', ['a' => 'b'], ['ip' => '10.0.0.1']);

        $result = $processor($record);

        self::assertSame('[ato-redact: record dropped, redaction failed]', $result->message);
        self::assertSame(['ato_redact_error' => 'detector broken: RuntimeException at RedactProcessorTest.php:'], array_map(static fn ($e) => preg_replace('/\d+$/', '', $e), $result->context));
        self::assertSame([], $result->extra);
        self::assertStringNotContainsString('someone@mail.eu', json_encode($result->toArray()));
    }

    public function testFailsClosedWhenAPatternHitsThePcreBacktrackLimit(): void
    {
        $catastrophic = new class extends \ClauseEight\AtoRedact\Detector\AbstractDetector {
            public function id(): string
            {
                return 'catastrophic';
            }

            public function pattern(): string
            {
                return '/(a+)+$/';
            }

            public function valid(string $normalized): bool
            {
                return true;
            }
        };
        $processor = new RedactProcessor(new Redactor([$catastrophic]));
        $record = new LogRecord(new \DateTimeImmutable(), 'app', Level::Info, str_repeat('a', 5000).'c');

        $limit = ini_set('pcre.backtrack_limit', '10000');
        $jit = ini_set('pcre.jit', '0');
        try {
            $result = $processor($record);
        } finally {
            ini_set('pcre.backtrack_limit', (string) $limit);
            ini_set('pcre.jit', (string) $jit);
        }

        self::assertSame('[ato-redact: record dropped, redaction failed]', $result->message);
        self::assertSame(['ato_redact_error' => 'detector catastrophic: pattern /(a+)+$/ failed: Backtrack limit exhausted'], $result->context);
    }
}
