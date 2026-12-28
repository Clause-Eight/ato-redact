<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Tests;

use ClauseEight\AtoRedact\KeyDictionary;
use ClauseEight\AtoRedact\Monolog\RedactProcessor;
use ClauseEight\AtoRedact\Redactor;
use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Shapes of data that used to pass unmasked, or to cost the whole record. */
final class HardeningTest extends TestCase
{
    public function testAnObjectThatStandsForAStringIsMaskedLikeThatString(): void
    {
        $email = Synthetic::valid('email');
        $record = self::process('x', [
            'request_id' => self::stringable('0d4c3a52-8c1f-4f7e-9d57-3f0a8f6f2b11'),
            'last_name' => self::stringable('Testperson'),
            'note' => self::json("from {$email}"),
            'first_name' => self::json('Zed'),
            'names' => ['last_name' => [self::stringable('Testperson')]],
            'address' => ['street' => self::stringable('Main')],
            'count' => self::json(3),
            'nothing' => self::json(null),
        ]);

        self::assertSame('x', $record->message);
        self::assertSame([
            'request_id' => '0d4c3a52-8c1f-4f7e-9d57-3f0a8f6f2b11',
            'last_name' => '[name]',
            'note' => 'from [email]',
            'first_name' => '[name]',
            'names' => ['last_name' => ['[name]']],
            'address' => ['street' => '[address]'],
            'count' => 3,
            'nothing' => null,
        ], $record->context);
    }

    public function testAnObjectThatThrowsCostsItsValueOnly(): void
    {
        $email = Synthetic::valid('email');
        $broken = new class($email) implements \Stringable {
            public function __construct(private readonly string $email)
            {
            }

            public function __toString(): string
            {
                throw new \LogicException("no text for {$this->email}");
            }
        };
        $endless = new class implements \JsonSerializable {
            public function jsonSerialize(): mixed
            {
                return $this;
            }
        };

        $record = self::process("mail to {$email}", ['a' => $broken, 'b' => $endless, 'attempt' => 2]);

        self::assertSame('mail to [email]', $record->message);
        self::assertSame(['@class' => $broken::class, '…' => 'could not be read, not logged'], $record->context['a']);
        self::assertSame(['@class' => $endless::class, '…' => 'could not be read, not logged'], $record->context['b']);
        self::assertSame(2, $record->context['attempt']);
    }

    public function testDatesAndEnumsUnderAPersonalKeyAreMasked(): void
    {
        $date = new \DateTimeImmutable('1985-02-03 10:00');

        self::assertSame(
            ['birth_date' => '[birth-date]', 'religion' => '[religious-or-philosophical-beliefs]', 'created_at' => $date, 'level' => Level::Info],
            Redactor::default()->redactArray(['birth_date' => $date, 'religion' => Level::Info, 'created_at' => $date, 'level' => Level::Info]),
        );

        $redactor = Redactor::default('k');
        self::assertSame($redactor->redact('1985-02-03', 'birth_date'), $redactor->redact($date, 'birth_date'));
    }

    public function testArrayKeysThatAreValuesAreMasked(): void
    {
        $email = Synthetic::valid('email');
        $cnp = Synthetic::valid('ro-cnp');

        self::assertSame(
            ['[email]' => 1, '[email] (2)' => 2, '[ro-cnp]' => 'x', 'status' => 'ok', 7 => 'y'],
            Redactor::default()->redactArray([$email => 1, "a{$email}" => 2, $cnp => 'x', 'status' => 'ok', 7 => 'y']),
        );
        self::assertSame(['a', 'b'], Redactor::default()->redactArray(['a', 'b']));
    }

    public function testAWholeNumberHeldAsAFloatIsMasked(): void
    {
        $redactor = Redactor::default('k');
        $cnp = Synthetic::valid('ro-cnp');

        self::assertSame($redactor->redact($cnp), $redactor->redact((float) $cnp));
        self::assertSame(129.99, $redactor->redact(129.99));
        self::assertSame(12.0, $redactor->redact(12.0));
        self::assertInfinite($redactor->redact(\INF));
        self::assertNan($redactor->redact(\NAN));
    }

    public function testPercentEncodedValuesGetTheTokenOfThePlainValue(): void
    {
        $redactor = Redactor::default('k');
        $email = Synthetic::valid('email');
        $token = $redactor->redactString($email);
        $once = rawurlencode($email);

        self::assertSame("GET /reset?to={$token}&x=1", $redactor->redactString("GET /reset?to={$once}&x=1"));
        self::assertSame("GET /u/{$token}/edit", $redactor->redactString("GET /u/{$once}/edit"));
        self::assertSame("GET /reset?to={$token}", $redactor->redactString('GET /reset?to='.rawurlencode($once)));
        self::assertSame("/login?next=%2Freset%3Fto%3D{$token}", $redactor->redactString('/login?next='.rawurlencode("/reset?to={$email}")));

        $iban = implode(' ', str_split(Synthetic::valid('iban'), 4));
        self::assertSame('/pay?iban=[iban]', Redactor::default()->redactString('/pay?iban='.rawurlencode($iban)));
    }

    public function testPercentEncodedTextWithoutAValueStaysAsItIs(): void
    {
        foreach (['/a?next=%2Fcheckout%2Fpay&q=red%20shoes', '100% of 20%', 'line%0Abreak', '%E0%A4%A', '%ff%fe'] as $text) {
            self::assertSame($text, Redactor::default()->redactString($text));
        }
        self::assertSame('/a?q=%0A[email]', Redactor::default()->redactString('/a?q=%0A'.rawurlencode(Synthetic::valid('email'))));
    }

    /** @return iterable<string, array{string, string}> */
    public static function jsonInText(): iterable
    {
        yield 'in a message' => ['payload: {"last_name":"Testperson","status":"ok"} sent', 'payload: {"last_name":"[name]","status":"ok"} sent'];
        yield 'after a bracket' => ['[info] {"last_name": "Testperson"}', '[info] {"last_name":"[name]"}'];
        yield 'nested in a personal key' => ['x {"address":{"line":"Main 1"}}', 'x {"address":{"line":"[address]"}}'];
        yield 'nothing personal keeps its layout' => ['x { "a": 1.0, "b": [ ] }', 'x { "a": 1.0, "b": [ ] }'];
        yield 'a fragment' => ['"last_name": "Testperson", "status": "ok"', '"last_name": "[name]", "status": "ok"'];
        yield 'cut short' => ['x {"status":"ok","last_name":"Testper', 'x {"status":"ok","last_name":"[name]"'];
        yield 'cut in a list' => ['x {"last_name":["Testperson","Oth', 'x {"last_name":"[name]"'];
        yield 'escaped quotes' => ['x "{\"last_name\":\"Test \\\\\"Z\\\\\" person\",\"a\":1}"', 'x "{\"last_name\":\"[name]\",\"a\":1}"'];
        yield 'a token from an earlier pass' => ['x {"last_name":"[name:0a1b2c3d]"}', 'x {"last_name":"[name:0a1b2c3d]"}'];
        yield 'what only looks like a token' => ['x {"last_name":"[testperson]"}', 'x {"last_name":"[name]"}'];
        yield 'a verification code' => ['x {"cvv":123}', 'x {"cvv":"[secret]"}'];
    }

    #[DataProvider('jsonInText')]
    public function testMasksJsonInsideAText(string $text, string $expected): void
    {
        self::assertSame($expected, self::process($text)->message);
        self::assertSame($expected, Redactor::default()->redact($text));
    }

    public function testMasksUnicodeEscapesInJsonInsideAText(): void
    {
        $email = str_replace('@', '\u0040', Synthetic::valid('email'));

        self::assertSame('x {"to":"[email]"}', Redactor::default()->redactString("x {\"to\":\"{$email}\"}"));
        self::assertSame('x {"to":"[email]", …', Redactor::default()->redactString("x {\"to\":\"{$email}\", …"));
    }

    public function testMasksDeepAndLongJson(): void
    {
        $deep = ['last_name' => 'Testperson'];
        for ($i = 0; $i < 12; ++$i) {
            $deep = ['k' => $deep];
        }
        $long = json_encode(['pad' => str_repeat('a ', 200), 'last_name' => 'Testperson']);
        $redactor = new Redactor(keys: KeyDictionary::default(), maxLength: 430);

        self::assertStringNotContainsString('Testperson', Redactor::default()->redact(json_encode($deep)));
        self::assertStringNotContainsString('Testperson', Redactor::default()->redactString(json_encode($deep)));
        self::assertStringNotContainsString('Test', $redactor->redact($long));
    }

    /** @return iterable<string, array{string}> */
    public static function valuesToCut(): iterable
    {
        yield 'cnp' => [Synthetic::valid('ro-cnp')];
        yield 'card' => [Synthetic::valid('card')];
        yield 'iban' => [Synthetic::valid('iban')];
        yield 'email' => [Synthetic::valid('email')];
        yield 'email in a URL' => [rawurlencode(Synthetic::valid('email'))];
    }

    #[DataProvider('valuesToCut')]
    public function testDoesNotLeaveHalfAValueWhereALongStringIsCut(string $value): void
    {
        $text = str_repeat('y ', 200)."to={$value} ".str_repeat('z ', 200);
        for ($kept = 4; $kept < \strlen($value); ++$kept) {
            $redacted = (new Redactor(maxLength: 403 + $kept))->redactString($text);

            self::assertStringNotContainsString(substr($value, 0, 4), $redacted, "cut after {$kept} bytes");
            self::assertStringEndsWith('…[truncated]', $redacted);
        }
    }

    public function testCutsBetweenCharacters(): void
    {
        self::assertSame('ééé…[truncated]', (new Redactor(maxLength: 7))->redactString(str_repeat('é', 20)));
    }

    public function testInvalidBytesCostNothingButThemselves(): void
    {
        $email = Synthetic::valid('email');
        $record = self::process("agent \xff\xfe {$email}", ['ua' => "\xc3( {$email}", "last_name\xff" => 'Testperson', 'last_name' => "Test\xffperson", 'json' => "{\"last_name\":\"Test\xffperson\"}"]);

        self::assertSame('agent ?? [email]', $record->message);
        self::assertSame(['ua' => '?( [email]', 'last_name?' => '[name]', 'last_name' => '[name]', 'json' => '{"last_name":"[name]"}'], $record->context);
    }

    public function testTokensStayTheSameAcrossReleases(): void
    {
        $redactor = Redactor::default('pinned');
        $tokens = [];
        foreach (['email', 'ro-cnp', 'iban', 'card'] as $id) {
            $tokens[] = $redactor->redactString(Synthetic::valid($id));
            $tokens[] = $redactor->redact(Synthetic::valid($id), 'last_name');
        }
        $tokens[] = $redactor->redact('Testperson', 'last_name');
        $tokens[] = $redactor->redact('1985-02-03', 'birth_date');
        $tokens[] = $redactor->redact(4.5e15, 'phone');

        self::assertSame([
            '[email:f5fa6491]',
            '[email:f5fa6491]',
            '[ro-cnp:98371436]',
            '[ro-cnp:98371436]',
            '[iban:638f9680]',
            '[iban:638f9680]',
            '[card:fd0b2591]',
            '[card:fd0b2591]',
            '[name:c0af9751]',
            '[birth-date:b4532b76]',
            '[contact:aa3773f1]',
        ], $tokens);
    }

    /** @param array<array-key, mixed> $context */
    private static function process(string $message, array $context = []): LogRecord
    {
        return RedactProcessor::default()(new LogRecord(new \DateTimeImmutable(), 'app', Level::Info, $message, $context));
    }

    private static function stringable(string $value): \Stringable
    {
        return new class($value) implements \Stringable {
            public function __construct(private readonly string $value)
            {
            }

            public function __toString(): string
            {
                return $this->value;
            }
        };
    }

    private static function json(mixed $value): \JsonSerializable
    {
        return new class($value) implements \JsonSerializable {
            public function __construct(private readonly mixed $value)
            {
            }

            public function jsonSerialize(): mixed
            {
                return $this->value;
            }
        };
    }
}
