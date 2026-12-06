<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Logging;

use Override;
use Stringable;
use Throwable;

/**
 * Logger that discards everything. Used when logging is disabled and as the
 * default for every class that accepts a logger, so call sites never branch.
 */
final class NullLogger implements LoggerInterface
{
    #[Override]
    public function log(LogLevel|string $level, string|Stringable $message, array $context = []): void
    {
    }

    #[Override]
    public function logException(Throwable $exception, array $context = []): void
    {
    }
}
