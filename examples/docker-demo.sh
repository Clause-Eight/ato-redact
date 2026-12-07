#!/bin/sh
# Builds a fresh Symfony app in a container, requires this package from the working copy, logs synthetic personal
# data to stderr and prints the container's log. Nothing else is configured: the bundle is enabled by Symfony Flex.
set -eu

root=$(cd "$(dirname "$0")/.." && pwd)
email=$(sed -n 's/.*"detector":"email","value":"\([^"]*\)","found":true,"valid":true.*/\1/p' "$root/tests/Fixtures/conformance.jsonl" | head -1)
cnp=$(sed -n 's/.*"detector":"ro-cnp","value":"\([^"]*\)","found":true,"valid":true.*/\1/p' "$root/tests/Fixtures/conformance.jsonl" | head -1)

docker run --rm -v "$root":/package:ro -e EMAIL="$email" -e CNP="$cnp" composer:2 sh -ec '
    composer create-project -q symfony/skeleton:"7.4.*" /app
    cd /app
    composer config repositories.ato path /package
    composer require -q symfony/monolog-bundle clause-eight/ato-redact:@dev
    cat > config/packages/monolog.yaml <<YAML
monolog:
    handlers:
        stderr:
            type: stream
            path: php://stderr
            level: debug
            formatter: monolog.formatter.json
YAML
    mkdir -p src/Command
    cat > src/Command/SignupCommand.php <<PHP
<?php

namespace App\Command;

use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand("app:signup")]
final class SignupCommand
{
    public function __construct(private LoggerInterface \$logger)
    {
    }

    public function __invoke(): int
    {
        \$email = getenv("EMAIL");
        \$cnp = getenv("CNP");
        \$this->logger->info("Signup from {email}", ["email" => \$email, "cnp" => \$cnp, "plan" => "pro"]);
        \$this->logger->error("Import failed", ["exception" => new \RuntimeException("Duplicate entry \x27\$email\x27"), "row" => "Pop, Ana, \$cnp"]);

        return 0;
    }
}
PHP
    grep -n AtoRedact config/bundles.php
    php bin/console app:signup 2>&1 >/dev/null | grep -v deprecation | tail -2
'
