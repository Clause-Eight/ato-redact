# ATO Redact

Masks EU personal data in log records before they leave a PHP process. A Monolog processor, a Symfony bundle and a
Laravel service provider, built on the checks of [ATO](https://github.com/Clause-Eight/ato): a national ID, IBAN or card number is masked only
when its check digits confirm it, so order numbers, timestamps and trace IDs stay readable.

```console
$ composer require clause-eight/ato-redact
```

In a Symfony or Laravel app that is all: Flex enables the bundle, Laravel discovers the provider, and every record on every channel is masked after all other
processors have run, whatever handler writes it (stderr in a container, files, Loki, Elasticsearch).

```php
$logger->info('Signup from {email}', ['email' => $email, 'cnp' => $cnp, 'plan' => 'pro']);
$logger->error('Import failed', ['exception' => $e, 'row' => "Pop, Ana, {$cnp}"]);
```

```json
{"message":"Signup from [contact]","context":{"email":"[contact]","cnp":"[government-identifier]","plan":"pro"}}
{"message":"Import failed","context":{"exception":{"class":"RuntimeException","message":"Duplicate entry '[email]'"},"row":"Pop, Ana, [ro-cnp]"}}
```

## What it masks

- **Values under personal keys.** A context or extra key whose name says it holds personal data is masked whatever its
  value, in all 24 EU languages (`email`, `firstName`, `telefon`, `data_nasterii`, `adóazonosító`). Special categories
  of GDPR Art. 9 (`diagnosis`, `religion`) are always masked. The dictionary is ATO's.
- **Values in any text.** Messages, strings in context and extra, exception messages and their previous exceptions:

  | Detector | Masked when |
  |---|---|
  | `email` | any address outside documentation and test domains |
  | `iban` | country length, national layout and mod-97 check pass |
  | `card` | brand prefix, length and Luhn check pass |
  | `ro-cnp` | birth date, county and check digit pass |
  | `bg-egn` | birth date and check digit pass, unless a word such as *order* or *timestamp* labels it |
  | `hu-tax-id` | birth-date part and check digit pass, unless a reference word labels it |
  | `hu-taj` | check digit passes and *TAJ* or a similar keyword labels it |

- **JSON logged as a string**, such as a request or response body, is masked key by key like context.
- **Exceptions** are copied with a masked message and call arguments removed from the trace. The original exception
  is not changed.

Names, street addresses and phone numbers in free text are not detected: they have no check digit. Put them under
named keys, which are masked.

## Symfony configuration

Optional, in `config/packages/ato_redact.yaml`:

```yaml
ato_redact:
    # Keyed-hash tokens ([email:3f9a1c0b]) let you follow one person across records without seeing the value.
    token_key: '%env(default::ATO_REDACT_KEY)%'
    # Unset runs every detector, built-in and custom; a list runs exactly those.
    detectors: [email, iban, card, ro-cnp, bg-egn, hu-tax-id, hu-taj]
    # Also available: location, online-identifier, demographic.
    key_categories: [name, contact, address, government-identifier, financial, birth-date, special-category]
    keep_keys: [email_template]
    max_length: 65536
```

## Custom detectors

For identifiers of your own, such as customer numbers or tokens with a known format, extend `AbstractDetector`. Keep the
pattern bounded: it runs on every string of every record, and a pattern that hits PCRE's backtracking limit drops the
record.

```php
use ClauseEight\AtoRedact\Detector\AbstractDetector;
use ClauseEight\AtoRedact\Detector\Check;

final class CustomerIdDetector extends AbstractDetector
{
    public function id(): string { return 'acme-customer-id'; }     // the mask: [acme-customer-id]
    public function pattern(): string { return '/CUS-\d{8}/'; }
    public function needs(): ?string { return 'CUS-'; }             // skip strings without it
    public function valid(string $id): bool { return Check::luhn(substr($id, 4)); }
}
```

In Symfony that is all: any service implementing `Detector` is tagged `ato_redact.detector` and runs after the built-in
detectors. In Laravel, list it in `config/ato-redact.php`:

```php
'custom_detectors' => [App\Logging\CustomerIdDetector::class],
```

A package that ships detectors tags them in its own service provider instead:
`$this->app->tag([PeselDetector::class], AtoRedactServiceProvider::DETECTOR_TAG)`.

An id already in use fails when the logger is built. Without a framework, pass it to the redactor:
`new Redactor([...Detectors::create(), new CustomerIdDetector()], KeyDictionary::default())`.

## Laravel

Laravel 12 and 13. The provider taps every channel in `config/logging.php`, stacks included, and moves the processor
behind the channel's own processors and Laravel's `Context`, so `Context::add()` data is masked too. Options are set
in the environment, or in `config/ato-redact.php` after
`php artisan vendor:publish --tag=ato-redact-config`:

```dotenv
ATO_REDACT_KEY=<YOUR_TOKEN_KEY>
# ATO_REDACT_ENABLED=false turns it off.
```

Channels built on demand with `Log::build()` are not in the config. Tap them yourself:

```php
$logger = Log::build(['driver' => 'single', 'path' => storage_path('logs/import.log')]);
app(\ClauseEight\AtoRedact\Laravel\RedactTap::class)($logger);
```

## Plain Monolog

Without a framework, push the processor **first**, so that it runs after every other processor:

```php
use ClauseEight\AtoRedact\Monolog\RedactProcessor;

$logger->pushProcessor(RedactProcessor::default(getenv('ATO_REDACT_KEY') ?: null));
$logger->pushProcessor(new WebProcessor());
```

## Guarantees and limits

- **Fails closed.** If masking throws, the record is written as `[ato-redact: record dropped, redaction failed]` with
  empty context, never unmasked.
- **Cost.** About 4 µs for a short record and 8 µs for a typical one with context on PHP 8.4; a 3.6 KB body full of
  numbers takes about 85 µs (`php bench/records.php`).
- **Same answers as ATO.** The detectors are ports of ATO's. Tests check them against ATO's own verdicts on 7,000
  synthetic values and 11,533 field names (`bin/refresh-ato-data`).
- **Processors on handlers** run after this one. If one adds personal data, push this processor on that handler too.
- **Tokens with a key are pseudonymous, not anonymous** (GDPR Art. 4(5)): keep the key secret and rotate it.
- Strings longer than `max_length` are cut before scanning, and nesting deeper than 10 levels is not logged.

## License

Apache-2.0. Clause Eight.
