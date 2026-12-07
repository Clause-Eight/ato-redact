<?php

declare(strict_types=1);

use ClauseEight\AtoRedact\Redactor;

return [
    'enabled' => (bool) env('ATO_REDACT_ENABLED', true),

    // Secret for keyed-hash tokens ([email:3f9a1c0b]); leave empty for plain labels ([email]).
    'token_key' => env('ATO_REDACT_KEY'),

    // Ids of the detectors run on values, built-in or custom; null runs all. A shorter list, such as the countries you
    // serve, is faster. Built-in ids: ClauseEight\AtoRedact\Detector\Detectors::available().
    'detectors' => null,

    // Instead of detectors: the national detectors of these countries and every detector that is not national, such as
    // ['RO', 'BG', 'HU'] or ATO_REDACT_COUNTRIES=RO,BG,HU. Null runs all countries.
    'countries' => env('ATO_REDACT_COUNTRIES'),

    // Your own detectors: classes implementing ClauseEight\AtoRedact\Detector\Detector, resolved from the container.
    // Packages can tag theirs with AtoRedactServiceProvider::DETECTOR_TAG instead.
    'custom_detectors' => [],

    // Data categories masked by key name, and "secret" for passwords, tokens and card codes. Special categories (GDPR Art. 9) are always masked.
    // Also available: location, online-identifier, demographic.
    'key_categories' => Redactor::DEFAULT_KEY_CATEGORIES,

    // Context keys never masked by name, such as "email_template".
    'keep_keys' => [],

    'max_length' => 65536,

    // Leave published sample values (test card numbers, specimen documents) unmasked.
    'keep_samples' => true,
];
