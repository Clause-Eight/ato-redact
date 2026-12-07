<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

use ClauseEight\AtoRedact\Monolog\RedactProcessor;
use Monolog\Level;
use Monolog\LogRecord;

$records = [
    'plain' => new LogRecord(new DateTimeImmutable(), 'request', Level::Info, 'Matched route "app_checkout".', ['route' => 'app_checkout', 'route_parameters' => ['_route' => 'app_checkout', 'id' => '40211963']], ['ip' => '10.0.0.1']),
    'typical' => new LogRecord(new DateTimeImmutable(), 'app', Level::Warning, 'Payment failed for order {orderId}', ['orderId' => 40211963357, 'email' => 'someone@mail.eu', 'amount' => 129.99, 'currency' => 'RON', 'attempt' => 2, 'gateway' => ['status' => 'declined', 'code' => '05']], ['url' => '/checkout/pay', 'request_id' => 'a1b2c3d4e5f6']),
    'payload' => new LogRecord(new DateTimeImmutable(), 'http_client', Level::Debug, 'Response', ['body' => str_repeat('{"id":1733540000,"note":"ok","total":"129.99","ref":"INV-2026-000123"},', 40)], []),
];

$processor = RedactProcessor::default();
$iterations = 20000;

foreach ($records as $name => $record) {
    $processor($record);
    $start = hrtime(true);
    for ($i = 0; $i < $iterations; ++$i) {
        $processor($record);
    }
    printf("%-8s %6.1f µs/record  (%d bytes)\n", $name, (hrtime(true) - $start) / 1e3 / $iterations, strlen(json_encode($record->toArray())));
}
