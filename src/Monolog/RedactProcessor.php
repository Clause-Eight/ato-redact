<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Monolog;

use ClauseEight\AtoRedact\RedactionFailed;
use ClauseEight\AtoRedact\Redactor;
use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

/**
 * Masks personal data in the message, context and extra of every record.
 *
 * GDPR: it must run after every other processor, so that data they add (request URLs, user names) is masked too.
 * It fails closed: if masking throws, the record is emptied instead of being written as it is. Its context then says
 * why under "ato_redact_error", without any of the record's text, so that dropped records can be found and alerted on.
 */
final class RedactProcessor implements ProcessorInterface
{
    public const DROPPED = '[ato-redact: record dropped, redaction failed]';

    public const ERROR_KEY = 'ato_redact_error';

    public function __construct(
        private readonly Redactor $redactor,
    ) {
    }

    public static function default(#[\SensitiveParameter] ?string $tokenKey = null): self
    {
        return new self(Redactor::default($tokenKey));
    }

    public function __invoke(LogRecord $record): LogRecord
    {
        try {
            return $record->with(
                message: $this->redactor->redactString($record->message),
                context: $this->redactor->redactArray($record->context),
                extra: $this->redactor->redactArray($record->extra),
            );
        } catch (\Throwable $e) {
            return $record->with(
                message: self::DROPPED,
                context: [self::ERROR_KEY => RedactionFailed::describe($e)],
                extra: [],
            );
        }
    }
}
