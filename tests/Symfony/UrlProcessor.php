<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Tests\Symfony;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

final class UrlProcessor implements ProcessorInterface
{
    public static string $url = '/';

    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(extra: $record->extra + ['url' => self::$url]);
    }
}
