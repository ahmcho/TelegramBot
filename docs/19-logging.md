[← Documentation Home](README.md)

# Logging

Logging is optional, file-based, and has no dependencies. When it is
disabled, `getLogger()` returns a `NullLogger` that discards every call, so
your code never needs a null check.

The logger contract is small: `LoggerInterface` (`src/Logging/LoggerInterface.php`)
has two methods, `log()` and `logException()`. It is **not** a PSR-3
interface. If you want Monolog or another PSR-3 logger, see
[Using a PSR-3 logger](#using-a-psr-3-logger).

## Enabling and configuring it

Logging is controlled through `BotConfig` (see [Configuration](03-configuration.md)):

```php
$config = new BotConfig(
    token: $token,
    loggingEnabled: true,   // default
    logFilePath: 'bot.log', // default; relative paths resolve against the working directory
    logLevel: 'INFO',       // default; DEBUG, INFO, NOTICE, WARNING, ERROR, CRITICAL, ALERT, EMERGENCY
    logMaxBytes: 0,         // default; 0 disables rotation
    logTimezone: 'UTC'      // default
);

$bot = new TelegramBot(null, $config);
$logger = $bot->getLogger(); // never null; NullLogger when loggingEnabled is false
```

## Writing your own entries

```php
$bot->getLogger()->log('info', 'Processing order {order_id} for user {user_id}', [
    'order_id' => $orderId,
    'user_id' => $userId,
]);
```

The level is a PSR-3 name (`'debug'`, `'info'`, `'notice'`, `'warning'`,
`'error'`, `'critical'`, `'alert'`, `'emergency'`) or a `LogLevel` case. An
unknown name is recorded at `INFO`.

### Placeholder interpolation

`{key}` in the message is replaced with the matching context value, for any
scalar value or object with `__toString()`:

```php
$logger->log('warning', 'Rate limited: retry after {seconds}s', ['seconds' => 30]);
// Logged as: Rate limited: retry after 30s
```

Context values that are neither scalar nor stringable are not interpolated.
They still appear in the entry as pretty-printed JSON under a `Context:` line.

## Log levels

`LogLevel` (`src/Logging/LogLevel.php`) uses RFC 5424 severity order:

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

`logLevel` in your config is the **minimum** level written. Set it to
`'WARNING'` in production to drop `DEBUG`, `INFO`, and `NOTICE` while keeping
everything that matters.

## Logging exceptions

```php
try {
    // ...
} catch (\Throwable $e) {
    $bot->getLogger()->logException($e, ['extra' => 'context']);
}
```

`logException()` builds the context with `ExceptionContext`
(`src/Logging/Context/ExceptionContext.php`): exception class, message, code,
file, line, the stack trace, and type-specific fields:

- `ApiException`: `error_code`, `http_code`
- `HttpClientException`: `http_code`, `response_body`
- `BulkSendException`: `bulk_total`, `bulk_successful`, `bulk_failed`, `success_rate`

`ApiService::call()` logs every failed API call at `ERROR` through this same
path, so you only need to log exceptions yourself when you catch them and
handle them quietly. See [Error Handling](18-error-handling.md).

## Log format and timestamps

```
[2026-07-03 14:22:01] [ERROR] Chat not found
Context: {
    "error_code": 400,
    "http_code": 400
}
```

Timestamps default to **UTC**, regardless of the server's `date.timezone`, so
logs from several servers stay comparable. Set `logTimezone` to any IANA name
(`'America/New_York'`, `'Europe/London'`, ...) to use local time instead.

## Log rotation

Set `logMaxBytes` to enable single-generation rotation. When the file reaches
this size, it is renamed to `<path>.1`, replacing any previous `.1`, and a new
file is started:

```php
$config = new BotConfig(token: $token, logMaxBytes: 10 * 1024 * 1024); // rotate at 10 MB
```

For numbered archives, compression, or retention policies, leave `logMaxBytes`
at `0` and let `logrotate` or your platform's log tooling manage `logFilePath`.

## Concurrency safety

`FileLogHandler` (`src/Logging/FileLogHandler.php`) writes under an exclusive
`flock()` and retries briefly when another process holds the lock. Multiple
PHP-FPM workers can therefore write to the same file.

## Reading recent entries

```php
$handler = new \AhmCho\Telegram\Logging\FileLogHandler('bot.log');
$lastHundredLines = $handler->readLastLines(100);
```

## Disabling logging

```php
$config = new BotConfig(token: $token, loggingEnabled: false);
$bot = new TelegramBot(null, $config);

$bot->getLogger(); // NullLogger: no file is created and nothing is written
```

Useful in tests (see [Testing](21-testing.md)) or when another system already
handles logging.

## Using a PSR-3 logger

Because the contract is two methods, adapting a PSR-3 logger takes a few lines:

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

Pass the adapter where a logger is accepted, for example to `CurlHttpClient`
or `BulkOperationManager`. A logger that throws will propagate the exception
into the framework call, so keep adapters non-throwing.

---

[← Previous: Error Handling](18-error-handling.md) | [Documentation Home](README.md) | [Next: HTTP Clients →](20-http-clients.md)
