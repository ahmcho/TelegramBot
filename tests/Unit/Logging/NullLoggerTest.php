<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Tests\Unit\Logging;

use PHPUnit\Framework\TestCase;
use AhmCho\Telegram\Logging\NullLogger;

/**
 * NullLogger Tests
 */
final class NullLoggerTest extends TestCase
{
    private NullLogger $logger;

    protected function setUp(): void
    {
        $this->logger = new NullLogger();
    }

    public function test_emergency_does_nothing(): void
    {
        $this->assertNull($this->logger->log('emergency', 'test message'));
    }

    public function test_alert_does_nothing(): void
    {
        $this->assertNull($this->logger->log('alert', 'test message'));
    }

    public function test_critical_does_nothing(): void
    {
        $this->assertNull($this->logger->log('critical', 'test message'));
    }

    public function test_error_does_nothing(): void
    {
        $this->assertNull($this->logger->log('error', 'test message'));
    }

    public function test_warning_does_nothing(): void
    {
        $this->assertNull($this->logger->log('warning', 'test message'));
    }

    public function test_notice_does_nothing(): void
    {
        $this->assertNull($this->logger->log('notice', 'test message'));
    }

    public function test_info_does_nothing(): void
    {
        $this->assertNull($this->logger->log('info', 'test message'));
    }

    public function test_debug_does_nothing(): void
    {
        $this->assertNull($this->logger->log('debug', 'test message'));
    }

    public function test_log_does_nothing(): void
    {
        $this->assertNull($this->logger->log('info', 'test message'));
        $this->assertNull($this->logger->log('error', 'test message', ['context' => 'data']));
    }

    public function test_log_exception_does_nothing(): void
    {
        $exception = new \Exception('Test exception');
        $this->assertNull($this->logger->logException($exception));
        $this->assertNull($this->logger->logException($exception, ['context' => 'data']));
    }

    public function test_logger_is_no_op(): void
    {
        // Call all methods and verify no output or side effects
        $this->logger->log('emergency', 'emergency');
        $this->logger->log('alert', 'alert');
        $this->logger->log('critical', 'critical');
        $this->logger->log('error', 'error');
        $this->logger->log('warning', 'warning');
        $this->logger->log('notice', 'notice');
        $this->logger->log('info', 'info');
        $this->logger->log('debug', 'debug');
        $this->logger->log('custom', 'custom');

        $exception = new \RuntimeException('test');
        $this->logger->logException($exception, ['key' => 'value']);

        // Test passes if no exceptions were thrown
        $this->assertTrue(true);
    }

    public function test_logger_accepts_context_arrays(): void
    {
        $this->assertNull($this->logger->log('info', 'test', [
            'key1' => 'value1',
            'key2' => 'value2',
            'nested' => ['data' => 'here']
        ]));
    }

    public function test_logger_accepts_empty_context(): void
    {
        $this->assertNull($this->logger->log('error', 'test', []));
        $this->assertNull($this->logger->log('error', 'test'));
    }

    public function test_logger_implements_logger_interface(): void
    {
        $this->assertInstanceOf(\AhmCho\Telegram\Logging\LoggerInterface::class, $this->logger);
    }
}
