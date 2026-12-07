#!/bin/sh
# Builds a fresh Laravel app in a container, requires this package from the working copy, logs synthetic personal
# data to stderr and prints the container's log. Nothing else is configured: Laravel discovers the provider.
set -eu

root=$(cd "$(dirname "$0")/.." && pwd)
email=$(sed -n 's/.*"detector":"email","value":"\([^"]*\)","found":true,"valid":true.*/\1/p' "$root/tests/Fixtures/conformance.jsonl" | head -1)
cnp=$(sed -n 's/.*"detector":"ro-cnp","value":"\([^"]*\)","found":true,"valid":true.*/\1/p' "$root/tests/Fixtures/conformance.jsonl" | head -1)

docker run --rm -v "$root":/package:ro -e EMAIL="$email" -e CNP="$cnp" composer:2 sh -ec '
    composer create-project -q --no-scripts laravel/laravel /app
    cd /app
    cp .env.example .env
    php artisan -q key:generate
    composer config repositories.ato path /package
    composer require -q clause-eight/ato-redact:@dev
    cat >> routes/console.php <<PHP

Artisan::command("app:signup", function () {
    \$email = getenv("EMAIL");
    \$cnp = getenv("CNP");
    Illuminate\Support\Facades\Context::add("customer_email", \$email);
    Log::info("Signup from {email}", ["email" => \$email, "cnp" => \$cnp, "plan" => "pro"]);
    report(new RuntimeException("Duplicate entry \x27\$email\x27 for key \x27users_email_unique\x27"));
});
PHP
    echo "--- stderr:"
    LOG_CHANNEL=stderr LOG_STDERR_FORMATTER="Monolog\\Formatter\\JsonFormatter" php artisan app:signup 2>&1 >/dev/null | cut -c1-400
    echo "--- original values present: $(LOG_CHANNEL=stderr php artisan app:signup 2>&1 | grep -c -e "$EMAIL" -e "$CNP" || true)"
'
