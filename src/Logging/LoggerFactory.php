<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Logging;

use AhmCho\Telegram\Config\BotConfig;

/**
 * Builds the logger a BotConfig asks for. Always returns a LoggerInterface:
 * a NullLogger when logging is disabled, so callers never handle null.
 */
final class LoggerFactory
{
    public static function createFromConfig(BotConfig $config): LoggerInterface
    {
        if (!$config->isLoggingEnabled()) {
            return new NullLogger();
        }

        return self::create($config->getLogConfig());
    }

    /**
     * @param array{log_file_path?: string, log_level?: string, log_max_bytes?: int, log_timezone?: string} $config
     */
    public static function create(array $config = []): LoggerInterface
    {
        $handler = new FileLogHandler(
            $config['log_file_path'] ?? 'bot.log',
            true,
            (int) ($config['log_max_bytes'] ?? 0)
        );

        return new Logger(
            $handler,
            LogLevel::fromPsr3($config['log_level'] ?? 'INFO'),
            $config['log_timezone'] ?? 'UTC'
        );
    }
}
