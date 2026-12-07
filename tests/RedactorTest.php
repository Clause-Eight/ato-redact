<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Tests;

use ClauseEight\AtoRedact\KeyDictionary;
use ClauseEight\AtoRedact\Masker;
use ClauseEight\AtoRedact\Detector\Detectors;
use ClauseEight\AtoRedact\Detector\Policy;
use ClauseEight\AtoRedact\Redactor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RedactorTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function detectors(): iterable
    {
        foreach (array_keys(Detectors::available()) as $detector) {
            yield $detector => [$detector];
        }
    }

    #[DataProvider('detectors')]
    public function testMasksAValidValueInText(string $detector): void
    {
        $d = Detectors::create([$detector])[0];
        $label = $d->policy() === Policy::WithKeyword ? $d->keywords()[0].': ' : '';
        $value = Synthetic::valid($detector);

        // Lithuanian and Estonian personal codes share their layout and check digit: the Estonian detector runs first.
        $name = $detector === 'lt-asmens-kodas' ? 'ee-isikukood' : $detector;

        self::assertSame("refund to {$label}[{$name}] failed", Redactor::default()->redactString("refund to {$label}{$value} failed"));
    }

    public function testLeavesAValueThatFailsItsCheck(): void
    {
        $text = 'refund to '.Synthetic::invalid('ro-cnp').' failed';

        self::assertSame($text, Redactor::default()->redactString($text));
    }

    public function testLeavesDigitsInsideLongerTokensAndDecimals(): void
    {
        $cnp = Synthetic::valid('ro-cnp');

        foreach (["x{$cnp}", "{$cnp}7", "0.{$cnp}", "{$cnp},5", "id-{$cnp}a"] as $text) {
            self::assertSame($text, Redactor::default()->redactString($text), $text);
        }
    }

    public function testMasksSeveralValuesInOneString(): void
    {
        $text = \sprintf('%s paid with %s from %s', Synthetic::valid('email'), Synthetic::valid('card'), Synthetic::valid('iban'));

        self::assertSame('[email] paid with [card] from [iban]', Redactor::default()->redactString($text));
    }

    public function testKeepsTheValueWhenATrailingGroupBreaksIt(): void
    {
        $card = Synthetic::valid('card');

        self::assertSame('card [card] 1234', Redactor::default()->redactString("card {$card} 1234"));
    }

    public function testWeakIdentifiersAreLeftAloneUnderAReferenceWord(): void
    {
        $egn = Synthetic::valid('bg-egn');

        self::assertSame("order {$egn}", Redactor::default()->redactString("order {$egn}"));
        self::assertSame('[bg-egn]', Redactor::default()->redactString($egn));
        self::assertSame("{$egn}", Redactor::default()->redactString($egn, 'orderId'));
        self::assertSame('egn of order [bg-egn]', Redactor::default()->redactString("egn of order {$egn}"));
    }

    public function testKeywordOnlyIdentifiersNeedTheirKeyword(): void
    {
        $taj = Synthetic::valid('hu-taj');

        self::assertSame($taj, Redactor::default()->redactString($taj));
        self::assertSame('TAJ: [hu-taj]', Redactor::default()->redactString("TAJ: {$taj}"));
        self::assertSame('[hu-taj]', Redactor::default()->redactString($taj, 'taj_szam'));
    }

    public function testLeavesPublishedSampleValuesAlone(): void
    {
        $card = Synthetic::valid('card');

        self::assertSame('test card 4242 4242 4242 4242 and [card]', Redactor::default()->redactString("test card 4242 4242 4242 4242 and {$card}"));
        self::assertSame('Steuer-ID [de-tax-id]', (new Redactor())->redactString('Steuer-ID 86095742719'));
        self::assertSame('Steuer-ID 86095742719', Redactor::default()->redactString('Steuer-ID 86095742719'));
        self::assertSame('[card]', Redactor::default()->redact('4242424242424242', 'card_number'));
    }

    public function testMasksContextByKeyNameInAnyLanguage(): void
    {
        $redacted = Redactor::default()->redactArray([
            'firstName' => 'Ana',
            'prenume' => 'Ana',
            'data_nasterii' => '1990-01-01',
            'telefon' => '0700 000 000',
            'diagnosis' => 'J45',
            'status' => 'failed',
            'orderId' => 42,
            'ok' => true,
        ]);

        self::assertSame([
            'firstName' => '[name]',
            'prenume' => '[name]',
            'data_nasterii' => '[birth-date]',
            'telefon' => '[eu-phone]',
            'diagnosis' => '[health]',
            'status' => 'failed',
            'orderId' => 42,
            'ok' => true,
        ], $redacted);
    }

    public function testMasksEverythingUnderAPersonalKey(): void
    {
        $redacted = Redactor::default()->redactArray(['address' => ['street' => 'Main', 'number' => 3]]);

        self::assertSame(['address' => ['street' => '[address]', 'number' => '[address]']], $redacted);
    }

    public function testScansNestedValuesUnderNeutralKeys(): void
    {
        $email = Synthetic::valid('email');

        self::assertSame(['payload' => ['note' => 'from [email]']], Redactor::default()->redactArray(['payload' => ['note' => "from {$email}"]]));
    }

    public function testKeyCategoriesAndKeptKeysAreConfigurable(): void
    {
        $redactor = new Redactor(keys: KeyDictionary::default(), keyCategories: ['contact'], keepKeys: ['Email']);

        self::assertSame(
            ['email' => 'kept', 'phone' => '[contact]', 'first_name' => 'Ana', 'religion' => '[religious-or-philosophical-beliefs]'],
            $redactor->redactArray(['email' => 'kept', 'phone' => '1', 'first_name' => 'Ana', 'religion' => 'x']),
        );
    }

    public function testTokensCarryAKeyedHashWhenAKeyIsSet(): void
    {
        $cnp = Synthetic::valid('ro-cnp');
        $redactor = Redactor::default('test-key');

        $a = $redactor->redactString("a {$cnp}");
        $b = $redactor->redactString('b '.$cnp[0].' '.substr($cnp, 1, 6).' '.substr($cnp, 7));

        self::assertMatchesRegularExpression('/^a \[ro-cnp:[0-9a-f]{8}\]$/', $a);
        self::assertSame(substr($a, 2), substr($b, 2));
        self::assertNotSame($a, Redactor::default('other-key')->redactString("a {$cnp}"));
    }

    public function testMasksIntegersAndObjects(): void
    {
        $cnp = Synthetic::valid('ro-cnp');
        $email = Synthetic::valid('email');

        $object = new class($email) {
            public function __construct(public string $contact)
            {
            }
        };

        $redacted = Redactor::default()->redactArray(['n' => (int) $cnp, 'count' => 3, 'who' => $object]);

        self::assertSame('[ro-cnp]', $redacted['n']);
        self::assertSame(3, $redacted['count']);
        self::assertSame(['@class' => $object::class, 'contact' => '[email]'], $redacted['who']);
    }

    public function testMasksJsonBodiesKeyByKey(): void
    {
        $cnp = Synthetic::valid('ro-cnp');
        $body = json_encode(['customer' => ['first_name' => 'Ana', 'note' => "cnp {$cnp}"], 'total' => 12.0]);

        self::assertSame(
            ['body' => '{"customer":{"first_name":"[name]","note":"cnp [ro-cnp]"},"total":12}'],
            Redactor::default()->redactArray(['body' => $body]),
        );
    }

    public function testStopsAtCyclesAndDeepNesting(): void
    {
        $a = new \stdClass();
        $b = new \stdClass();
        $a->next = $b;
        $b->next = $a;

        $redacted = Redactor::default()->redactArray(['graph' => $a]);

        $level = $redacted['graph'];
        for ($i = 0; isset($level['next']); ++$i) {
            $level = $level['next'];
        }
        self::assertLessThanOrEqual(10, $i);
        self::assertSame('over 10 levels, not logged', $level['…']);
    }

    public function testTruncatesHugeStrings(): void
    {
        $redactor = new Redactor(maxLength: 10, masker: new Masker());

        self::assertSame('aaaaaaaaaa…[truncated]', $redactor->redactString(str_repeat('a', 100)));
    }

    public function testLeavesTextWithoutCandidatesAsItIs(): void
    {
        $text = 'GET /health 200 in 3 ms';

        self::assertSame($text, Redactor::default()->redactString($text));
    }

    public function testMasksTruncatedTraceArgumentsThatMayHoldAValue(): void
    {
        $trace = "#0 /app/src/Client.php(12): Client->authorize('4271590271465...', 'someone@mail-sy...', 'payment.created...', 42)\n#1 {main}";

        self::assertSame(
            "#0 /app/src/Client.php(12): Client->authorize('[trace-argument]', '[trace-argument]', 'payment.created...', 42)\n#1 {main}",
            Redactor::default()->redactString($trace),
        );
    }

    public function testWeakIdentifiersUnderAnIdKeyNeedTheirKeyword(): void
    {
        $egn = Synthetic::valid('bg-egn');

        self::assertSame(['payoutId' => $egn, 'egn' => '[bg-egn]'], Redactor::default()->redactArray(['payoutId' => $egn, 'egn' => $egn]));
        self::assertSame('KYC failed for customer with BG id [bg-egn]', Redactor::default()->redactString("KYC failed for customer with BG id {$egn}"));
    }

    public function testAValueMaskedByKeyGetsTheSameTokenAsInText(): void
    {
        $redactor = new Redactor(keys: \ClauseEight\AtoRedact\KeyDictionary::default(), masker: new Masker('k'));
        $email = Synthetic::valid('email');

        $byKey = $redactor->redactArray(['email' => strtoupper($email)])['email'];

        self::assertStringStartsWith('[email:', $byKey);
        self::assertSame("sent to {$byKey}", $redactor->redactString("sent to {$email}"));
    }
}
