<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Logging;

/**
 * Log level enum with weight-based filtering
 */
enum LogLevel: string
{
    case Debug = 'DEBUG';
    case Info = 'INFO';
    case Notice = 'NOTICE';
    case Warning = 'WARNING';
    case Error = 'ERROR';
    case Critical = 'CRITICAL';
    case Alert = 'ALERT';
    case Emergency = 'EMERGENCY';

    /**
     * Get the weight of this log level for filtering.
     * Weights follow RFC 5424 severity order (higher = more severe).
     */
    public function weight(): int
    {
        return match ($this) {
            self::Debug => 100,
            self::Info => 200,
            self::Notice => 250,
            self::Warning => 300,
            self::Error => 400,
            self::Critical => 500,
            self::Alert => 550,
            self::Emergency => 600,
        };
    }

    public function shouldLog(LogLevel $minLevel): bool
    {
        return $this->weight() >= $minLevel->weight();
    }

    /**
     * Create from PSR-3 level string
     */
    public static function fromPsr3(string $level): self
    {
        return match (strtoupper($level)) {
            'DEBUG' => self::Debug,
            'INFO' => self::Info,
            'NOTICE' => self::Notice,
            'WARNING', 'WARN' => self::Warning,
            'ERROR' => self::Error,
            'CRITICAL' => self::Critical,
            'ALERT' => self::Alert,
            'EMERGENCY' => self::Emergency,
            default => self::Info,
        };
    }
}
