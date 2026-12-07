<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Tests\Symfony;

use Monolog\LogRecord;

final class UrlProcessor
{
    public static string $url = '/';

    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(extra: $record->extra + ['url' => self::$url]);
    }
}
