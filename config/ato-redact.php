<?php

declare(strict_types=1);

use ClauseEight\AtoRedact\Redactor;

return [
    'enabled' => (bool) env('ATO_REDACT_ENABLED', true),

    // Secret for keyed-hash tokens ([email:3f9a1c0b]); leave empty for plain labels ([email]).
    'token_key' => env('ATO_REDACT_KEY'),

    // Detectors run on values; null runs all. A shorter list, such as the countries you serve, is faster.
    // Ids: ClauseEight\AtoRedact\Detector\Detectors::available().
    'detectors' => null,

    // Instead of detectors: the national detectors of these countries and every detector that is not national, such as
    // ['RO', 'BG', 'HU'] or ATO_REDACT_COUNTRIES=RO,BG,HU. Null runs all countries.
    'countries' => env('ATO_REDACT_COUNTRIES'),

    // Data categories masked by key name. Special categories (GDPR Art. 9) are always masked.
    // Also available: location, online-identifier, demographic.
    'key_categories' => Redactor::DEFAULT_KEY_CATEGORIES,

    // Context keys never masked by name, such as "email_template".
    'keep_keys' => [],

    'max_length' => 65536,
];
