[← Documentation Home](README.md)

# Logging

Logging is optional and writes to a file. It has no dependencies. When logging is disabled, `getLogger()` returns a `NullLogger`. The `NullLogger` discards every call, so your code never needs a null check.

The logger contract is `LoggerInterface` (`src/Logging/LoggerInterface.php`). It has two methods, `log()` and `logException()`. It is not a PSR-3 interface. To use Monolog or another PSR-3 logger, see [Using a PSR-3 logger](#using-a-psr-3-logger).

## Enable and configure logging

Set the logging options in `BotConfig`. See [Configuration](03-configuration.md):

```php
$config = new BotConfig(
    token: $token,
    loggingEnabled: true,   // Default.
    logFilePath: 'bot.log', // Default. A relative path resolves against the working directory.
    logLevel: 'INFO',       // Default. One of DEBUG, INFO, NOTICE, WARNING, ERROR, CRITICAL, ALERT, EMERGENCY.
    logMaxBytes: 0,         // Default. 0 turns rotation off.
    logTimezone: 'UTC'      // Default.
);

$bot = new TelegramBot(null, $config);
$logger = $bot->getLogger(); // Never null. A NullLogger when loggingEnabled is false.
```

## Write your own entries

```php
$bot->getLogger()->log('info', 'Processing order {order_id} for user {user_id}', [
    'order_id' => $orderId,
    'user_id' => $userId,
]);
```

The level is a PSR-3 name, such as `'debug'`, `'info'`, `'notice'`, `'warning'`, `'error'`, `'critical'`, `'alert'`, or `'emergency'`. The level can also be a `LogLevel` case. The framework records an unknown name at `INFO`.

### Placeholder interpolation

The framework replaces each `{key}` in the message with the matching context value. This works for scalar values and for objects with `__toString()`:

```php
$logger->log('warning', 'Rate limited: retry after {seconds}s', ['seconds' => 30]);
// Logged as: Rate limited: retry after 30s
```

The framework does not interpolate a context value that is neither scalar nor stringable. Such a value appears in the entry as formatted JSON, under a `Context:` line.

## Log levels

`LogLevel` (`src/Logging/LogLevel.php`) uses the RFC 5424 severity order:

| Level | Weight |
|---|---|
| `DEBUG` | 100 |
| `INFO` | 200 |
| `NOTICE` | 250 |
| `WARNING` | 300 |
| `ERROR` | 400 |
| `CRITICAL` | 500 |
| `ALERT` | 550 |
| `EMERGENCY` | 600 |

The `logLevel` setting is the minimum level that the framework writes. In production, set it to `'WARNING'`. The framework then drops `DEBUG`, `INFO`, and `NOTICE` entries and keeps the entries that need attention.

## Log exceptions

```php
try {
    // ...
} catch (\Throwable $e) {
    $bot->getLogger()->logException($e, ['extra' => 'context']);
}
```

`logException()` builds its context with `ExceptionContext` (`src/Logging/Context/ExceptionContext.php`). The context includes the exception class, message, code, file, line, and stack trace. It also includes fields for each exception type:

- `ApiException`: `error_code` and `http_code`
- `HttpClientException`: `http_code` and `response_body`
- `BulkSendException`: `bulk_total`, `bulk_successful`, `bulk_failed`, and `success_rate`

`ApiService::call()` logs each failed API call at `ERROR` through the same method. You need to call `logException()` yourself only when you catch an exception and handle it without a message. See [Error Handling](18-error-handling.md).

## Log format and timestamps

```text
[2026-07-03 14:22:01] [ERROR] Chat not found
Context: {
    "error_code": 400,
    "http_code": 400
}
```

Timestamps use UTC by default, whatever the server's `date.timezone` is. This keeps logs from several servers comparable. To use local time, set `logTimezone` to an IANA name, such as `'America/New_York'` or `'Europe/London'`.

## Log rotation

Set `logMaxBytes` to turn on rotation with one archive file. When the log reaches this size, the framework renames it to `<path>.1`. It replaces any earlier `.1` file. Then it starts a new log file:

```php
$config = new BotConfig(token: $token, logMaxBytes: 10 * 1024 * 1024); // Rotate at 10 MB.
```

For numbered archives, compression, or a retention policy, leave `logMaxBytes` at `0`. Use `logrotate` or your platform's log tool to manage `logFilePath`.

## Concurrency

`FileLogHandler` (`src/Logging/FileLogHandler.php`) writes while it holds an exclusive `flock()`. When another process holds the lock, it retries for a short time. Several PHP-FPM workers can write to the same file.

## Read recent entries

```php
$handler = new \AhmCho\Telegram\Logging\FileLogHandler('bot.log');
$lastHundredLines = $handler->readLastLines(100);
```

## Disable logging

```php
$config = new BotConfig(token: $token, loggingEnabled: false);
$bot = new TelegramBot(null, $config);

$bot->getLogger(); // A NullLogger. The framework creates no file and writes nothing.
```

Disable logging in tests (see [Testing](21-testing.md)), or when another system already handles logging.

## Using a PSR-3 logger

The contract has two methods. An adapter for a PSR-3 logger needs only a few lines:

```php
use AhmCho\Telegram\Logging\LoggerInterface;
use AhmCho\Telegram\Logging\LogLevel;
use Monolog\Logger as Monolog;
use Throwable;

final class MonologAdapter implements LoggerInterface
{
    public function __construct(private Monolog $monolog) {}

    public function log(LogLevel|string $level, string|\Stringable $message, array $context = []): void
    {
        $name = $level instanceof LogLevel ? strtolower($level->value) : strtolower($level);
        $this->monolog->log($name, (string) $message, $context);
    }

    public function logException(Throwable $exception, array $context = []): void
    {
        $this->monolog->error($exception->getMessage(), [...$context, 'exception' => $exception]);
    }
}
```

Pass the adapter to any class that accepts a logger, such as `CurlHttpClient` or `BulkOperationManager`. If the logger throws, the exception reaches the framework call. Write adapters that do not throw.

---

[← Previous: Error Handling](18-error-handling.md) | [Documentation Home](README.md) | [Next: HTTP Clients →](20-http-clients.md)
