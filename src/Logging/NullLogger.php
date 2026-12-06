<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Logging;

use AhmCho\Telegram\Logging\Traits\PsrLevelMethodsTrait;
use Override;
use Stringable;
use Throwable;

/**
 * Null logger implementation that does nothing
 * Used when logging is disabled or for testing
 */
final class NullLogger implements LoggerInterface
{
    use PsrLevelMethodsTrait;

    #[Override]
    public function log(mixed $level, string|Stringable $message, array $context = []): void
    {
        // Do nothing
    }

    #[Override]
    public function logException(Throwable $exception, array $context = []): void
    {
        // Do nothing
    }
}
