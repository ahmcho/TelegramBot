<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Logging;

/**
 * Logger contract used throughout the framework.
 *
 * Deliberately small and dependency-free. To use a PSR-3 logger such as
 * Monolog, wrap it in a two-method adapter that forwards to log().
 */
interface LoggerInterface
{
    /**
     * @param LogLevel|string $level PSR-3 level name ('info', 'error', ...) or a LogLevel case
     * @param array<string, mixed> $context Values interpolated into {placeholders}
     */
    public function log(LogLevel|string $level, string|\Stringable $message, array $context = []): void;

    /**
     * Log an exception with its class, location and trace in the context
     *
     * @param array<string, mixed> $context
     */
    public function logException(\Throwable $exception, array $context = []): void;
}
