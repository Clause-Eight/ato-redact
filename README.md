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
  of GDPR Art. 9 (`diagnosis`, `religion`) are always masked. The dictionary is ATO's. A value one detector confirms
  whole gets that detector's token, so `"email": "Ana@x.eu"` and `sent to ana@x.eu` share one token.
- **Secrets.** Values under keys that end in a secret word (`password`, `apiKey`, `Authorization`, `client_secret`,
  `cvv`, `pin`, `otp`, `Set-Cookie`), and in text: `Bearer` and `Basic` header values, JWTs, and `password=…`,
  `"cvv":"123"` pairs. They become `[secret]`, never a keyed hash: a hash of a PIN or CVV can be reversed by whoever
  holds the token key, and PCI DSS 3.3.1 forbids keeping card verification codes in any form. Keys that describe a
  secret (`token_type`, `password_policy`, `apiKeyId`) are left alone. Drop `secret` from `key_categories` to turn
  this off.
- **Values in any text.** Messages, strings in context and extra, exception messages and their previous exceptions.
  76 detectors, each a port of ATO's, mask a value only when its own check passes:

  - **Everywhere:** email addresses, IBANs, payment cards, phone numbers, EU VAT numbers, passport numbers, the
    machine-readable zone of passports and ID cards, IMEI and SIM numbers, JWTs that carry personal claims, LinkedIn
    profile URLs, what3words addresses, Google Analytics and Meta Pixel cookie IDs.
  - **National numbers of 26 countries:** personal and tax numbers, social security and health insurance numbers,
    ID card numbers and national bank account formats: AT, BE, BG, CY, CZ/SK, DE, EE, ES, FI, FR, GR, HR, HU, IE, IT,
    LT, LU, LV, MT, NL, PL, PT, RO, SE, SI.

  Each detector follows one of three rules. Most numbers with a strong check (a CNP, a PESEL, a Steuer-ID) are masked
  unless a word such as *order* or *timestamp* labels them, or a key such as `payoutId`, and no keyword does. Numbers whose check passes for many random numbers (a
  Dutch BSN, a Greek AFM: about one in ten nine-digit numbers) and ID card numbers without any check are masked only
  next to their keyword, such as *BSN* or *passport no*, or under a key with that name. Formats that cannot be
  anything else (an IBAN, an email address, an MRZ) are always masked. [docs/detectors.md](docs/detectors.md) lists
  every detector with its check, rule and keywords.

- **JSON logged as a string**, such as a request or response body, is masked key by key like context, also inside a
  longer message or when it is cut short.
- **Percent-encoded values** in URLs (`?to=name%40domain.eu`) get the same token as the plain value.
- **Array keys, dates, enums and objects.** An array key that is itself an email address or a personal number is masked.
  Under a personal key, dates and enums are masked too, and an object that turns into a string or number is masked as
  that value.
- **Exceptions** are copied with a masked message and call arguments removed from the trace. The original exception
  is not changed.
- **Stack traces logged as text** (`getTraceAsString()`): PHP cuts string arguments to 15 characters, too short for
  any check, so a cut argument with six digits in a row or an `@` becomes `'[trace-argument]'`. Set
  `zend.exception_ignore_args = On` in production and the arguments are not there at all.

Names and street addresses in free text are not detected: they have no check digit. Put them under named keys, which
are masked.

## Symfony configuration

Optional, in `config/packages/ato_redact.yaml`:

```yaml
ato_redact:
    # Keyed-hash tokens ([email:3f9a1c0b]) let you follow one person across records without seeing the value.
    token_key: '%env(default::ATO_REDACT_KEY)%'
    # The national numbers of the countries you serve, plus every detector that works everywhere (email, IBAN,
    # card, phone...) and your own. About three times faster than all 26 countries.
    countries: [RO, BG, HU]
    # Or exactly these detectors, built-in or custom. Unset (and no countries) runs everything.
    # detectors: [email, iban, card, eu-phone, ro-cnp, ro-id-card]
    # Also available: location, online-identifier, demographic.
    key_categories: [name, contact, address, government-identifier, financial, birth-date, special-category, secret]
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
# National detectors of these countries only (detectors that work everywhere always run).
ATO_REDACT_COUNTRIES=RO,BG,HU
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
  only `ato_redact_error` in its context, never unmasked. That field says which detector failed and how (`detector
  ro-cnp: pattern ... failed: Backtrack limit exhausted`, or an exception class and line) without any of the record's
  text, so you can alert on it.
- **Published test values stay readable.** Test card numbers such as `4242 4242 4242 4242`, specimen passports and
  the worked examples of the specifications are nobody's data and are left unmasked in text (`keep_samples: false`
  masks them too). Under a personal key they are masked like anything else.
- **Cost.** About 9 µs for a short record and 30 µs for a typical one with context on PHP 8.5; a 3.6 KB body full of
  numbers takes about 0.3 ms (`php bench/records.php`). With `countries: [RO, BG, HU]` that is 11 µs and 90 µs.
- **Same answers as ATO.** The detectors are ports of ATO's. Tests check them against ATO's own verdicts on 15,200
  synthetic values and 11,887 field names (`bin/refresh-ato-data`).
- **Processors on handlers** run after this one. If one adds personal data, push this processor on that handler too.
- **Tokens with a key are pseudonymous, not anonymous** (GDPR Art. 4(5)): keep the key secret and rotate it.
- Strings longer than `max_length` are cut before scanning, and nesting deeper than 10 levels is not logged.

## License

Apache-2.0. Clause Eight.
