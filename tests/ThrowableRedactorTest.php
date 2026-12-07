<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Tests;

use ClauseEight\AtoRedact\Redactor;
use ClauseEight\AtoRedact\ThrowableRedactor;
use PHPUnit\Framework\TestCase;

final class ThrowableRedactorTest extends TestCase
{
    public function testCopiesTheExceptionWithARedactedMessage(): void
    {
        $email = Synthetic::valid('email');
        $original = new \DomainException("Duplicate entry '{$email}' for key 'users.email'", 23000);

        $copy = (new ThrowableRedactor(Redactor::default()))->redact($original);

        self::assertInstanceOf(\DomainException::class, $copy);
        self::assertSame("Duplicate entry '[email]' for key 'users.email'", $copy->getMessage());
        self::assertSame(23000, $copy->getCode());
        self::assertSame($original->getFile(), $copy->getFile());
        self::assertSame($original->getLine(), $copy->getLine());
        self::assertStringContainsString($email, $original->getMessage());
    }

    public function testRedactsPreviousExceptionsAndErrors(): void
    {
        $cnp = Synthetic::valid('ro-cnp');
        $original = new \RuntimeException('import failed', 0, new \TypeError("bad row {$cnp}"));

        $copy = (new ThrowableRedactor(Redactor::default()))->redact($original);

        self::assertInstanceOf(\TypeError::class, $copy->getPrevious());
        self::assertSame('bad row [ro-cnp]', $copy->getPrevious()->getMessage());
    }

    public function testDropsTraceArguments(): void
    {
        $email = Synthetic::valid('email');
        $original = (static fn (string $arg) => new \LogicException('boom'))($email);
        $withArgs = (new \ReflectionProperty(\Exception::class, 'trace'));
        $withArgs->setValue($original, [['function' => 'handle', 'args' => [$email]]]);

        $copy = (new ThrowableRedactor(Redactor::default()))->redact($original);

        self::assertSame([['function' => 'handle']], $copy->getTrace());
        self::assertStringNotContainsString($email, $copy->getTraceAsString());
    }

    public function testReturnsTheSameExceptionWhenNothingChanges(): void
    {
        $original = new \LogicException('nothing personal');
        $trace = new \ReflectionProperty(\Exception::class, 'trace');
        $trace->setValue($original, []);

        self::assertSame($original, (new ThrowableRedactor(Redactor::default()))->redact($original));
    }
}
