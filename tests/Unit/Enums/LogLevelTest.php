<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Tests\Unit\Enums;

use PHPUnit\Framework\TestCase;
use AhmCho\Telegram\Logging\LogLevel;

/**
 * LogLevel Enum Tests
 */
final class LogLevelTest extends TestCase
{
    public function test_enum_values_are_correct(): void
    {
        $this->assertSame('DEBUG', LogLevel::Debug->value);
        $this->assertSame('INFO', LogLevel::Info->value);
        $this->assertSame('NOTICE', LogLevel::Notice->value);
        $this->assertSame('WARNING', LogLevel::Warning->value);
        $this->assertSame('ERROR', LogLevel::Error->value);
        $this->assertSame('CRITICAL', LogLevel::Critical->value);
        $this->assertSame('ALERT', LogLevel::Alert->value);
        $this->assertSame('EMERGENCY', LogLevel::Emergency->value);
    }

    public function test_weight_returns_correct_values(): void
    {
        $this->assertSame(100, LogLevel::Debug->weight());
        $this->assertSame(200, LogLevel::Info->weight());
        $this->assertSame(250, LogLevel::Notice->weight());
        $this->assertSame(300, LogLevel::Warning->weight());
        $this->assertSame(400, LogLevel::Error->weight());
        $this->assertSame(500, LogLevel::Critical->weight());
        $this->assertSame(550, LogLevel::Alert->weight());
        $this->assertSame(600, LogLevel::Emergency->weight());
    }

    public function test_weight_increases_with_severity(): void
    {
        $this->assertLessThan(LogLevel::Info->weight(), LogLevel::Debug->weight());
        $this->assertLessThan(LogLevel::Notice->weight(), LogLevel::Info->weight());
        $this->assertLessThan(LogLevel::Warning->weight(), LogLevel::Notice->weight());
        $this->assertLessThan(LogLevel::Error->weight(), LogLevel::Warning->weight());
        $this->assertLessThan(LogLevel::Critical->weight(), LogLevel::Error->weight());
        $this->assertLessThan(LogLevel::Alert->weight(), LogLevel::Critical->weight());
        $this->assertLessThan(LogLevel::Emergency->weight(), LogLevel::Alert->weight());
    }

    public function test_should_log_with_same_level(): void
    {
        $this->assertTrue(LogLevel::Info->shouldLog(LogLevel::Info));
        $this->assertTrue(LogLevel::Error->shouldLog(LogLevel::Error));
        $this->assertTrue(LogLevel::Critical->shouldLog(LogLevel::Critical));
    }

    public function test_should_log_with_higher_level(): void
    {
        $this->assertTrue(LogLevel::Error->shouldLog(LogLevel::Warning));
        $this->assertTrue(LogLevel::Critical->shouldLog(LogLevel::Error));
        $this->assertTrue(LogLevel::Warning->shouldLog(LogLevel::Debug));
    }

    public function test_should_not_log_with_lower_level(): void
    {
        $this->assertFalse(LogLevel::Debug->shouldLog(LogLevel::Info));
        $this->assertFalse(LogLevel::Info->shouldLog(LogLevel::Warning));
        $this->assertFalse(LogLevel::Warning->shouldLog(LogLevel::Error));
        $this->assertFalse(LogLevel::Error->shouldLog(LogLevel::Critical));
    }

    public function test_from_psr3_debug(): void
    {
        $level = LogLevel::fromPsr3('debug');
        $this->assertSame(LogLevel::Debug, $level);
    }

    public function test_from_psr3_info(): void
    {
        $level = LogLevel::fromPsr3('info');
        $this->assertSame(LogLevel::Info, $level);
    }

    public function test_from_psr3_notice(): void
    {
        $level = LogLevel::fromPsr3('notice');
        $this->assertSame(LogLevel::Notice, $level);
    }

    public function test_from_psr3_warning(): void
    {
        $level = LogLevel::fromPsr3('warning');
        $this->assertSame(LogLevel::Warning, $level);
    }

    public function test_from_psr3_warn(): void
    {
        $level = LogLevel::fromPsr3('warn');
        $this->assertSame(LogLevel::Warning, $level); // WARN maps to WARNING
    }

    public function test_from_psr3_error(): void
    {
        $level = LogLevel::fromPsr3('error');
        $this->assertSame(LogLevel::Error, $level);
    }

    public function test_from_psr3_critical(): void
    {
        $level = LogLevel::fromPsr3('critical');
        $this->assertSame(LogLevel::Critical, $level);
    }

    public function test_from_psr3_alert(): void
    {
        $level = LogLevel::fromPsr3('alert');
        $this->assertSame(LogLevel::Alert, $level);
    }

    public function test_from_psr3_emergency(): void
    {
        $level = LogLevel::fromPsr3('emergency');
        $this->assertSame(LogLevel::Emergency, $level);
    }

    public function test_from_psr3_case_insensitive(): void
    {
        $this->assertSame(LogLevel::Debug, LogLevel::fromPsr3('DEBUG'));
        $this->assertSame(LogLevel::Info, LogLevel::fromPsr3('INFO'));
        $this->assertSame(LogLevel::Error, LogLevel::fromPsr3('ERROR'));
    }

    public function test_from_psr3_unknown_level_defaults_to_info(): void
    {
        $level = LogLevel::fromPsr3('unknown');
        $this->assertSame(LogLevel::Info, $level);
    }

    public function test_enum_is_string_backed(): void
    {
        $this->assertIsString(LogLevel::Info->value);
    }

    public function test_cases_method_returns_all_enum_cases(): void
    {
        $cases = LogLevel::cases();
        $this->assertCount(8, $cases);
        $this->assertContains(LogLevel::Debug, $cases);
        $this->assertContains(LogLevel::Info, $cases);
        $this->assertContains(LogLevel::Notice, $cases);
        $this->assertContains(LogLevel::Warning, $cases);
        $this->assertContains(LogLevel::Error, $cases);
        $this->assertContains(LogLevel::Critical, $cases);
        $this->assertContains(LogLevel::Alert, $cases);
        $this->assertContains(LogLevel::Emergency, $cases);
    }
}
