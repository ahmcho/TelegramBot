[← Documentation Home](README.md)

# Configuration

The `BotConfig` class (`src/Config/BotConfig.php`) holds the bot settings. It is immutable. Each setting is a `readonly` property. Each `with*()` method returns a new `BotConfig` object and leaves the original unchanged. Code that receives a config cannot change it.

## Pass only a token

If you need only a token, pass it to `TelegramBot`. The constructor creates the `BotConfig` for you:

```php
use AhmCho\Telegram\Bot\TelegramBot;

$bot = new TelegramBot('123456789:AA...'); // token passed directly

// With no arguments, the constructor reads TELEGRAM_BOT_TOKEN from .env or the environment.
$bot = new TelegramBot();
```

## Build a BotConfig

This example lists every setting with its default value (`src/Config/BotConfig.php`):

```php
use AhmCho\Telegram\Config\BotConfig;

$config = new BotConfig(
    token: 'your-bot-token',
    apiUrl: 'https://api.telegram.org/', // Change this for a local Bot API server.
    timeout: 30,                          // Seconds for each request.
    throwExceptions: true,                // API errors throw. See docs/18-error-handling.md.
    verifySsl: true,                      // Set false only for local development.
    loggingEnabled: true,                 // Set false to turn off logging.
    logFilePath: 'bot.log',
    logLevel: 'INFO',                     // DEBUG, INFO, NOTICE, WARNING, ERROR, CRITICAL, ALERT, EMERGENCY
    logMaxBytes: 0,                       // 0 turns off rotation. See docs/19-logging.md.
    logTimezone: 'UTC'                    // IANA time zone for log timestamps.
);

$bot = new TelegramBot(null, $config);
```

## Change a setting

Create a new config from an existing one with the `with*()` methods:

```php
$devConfig = $config
    ->withVerifySsl(false)
    ->withTimeout(60)
    ->withLogLevel('DEBUG');

$bot = new TelegramBot(null, $devConfig);
```

Each setting except `token` and `apiUrl` has a `with*()` method. These methods are `withThrowExceptions()`, `withVerifySsl()`, `withTimeout()`, `withLoggingEnabled()`, `withLogFilePath()`, `withLogLevel()`, `withLogMaxBytes()`, and `withLogTimezone()`. To change the token or the API URL, create a new `BotConfig`.

> **Why is the config immutable?** A mutable config lets code deep in your application set `verifySsl` to `false`. The change stays for every later request, because PHP passes objects by handle. An immutable config prevents this kind of bug.

## The .env file and EnvLoader

`EnvLoader` (`src/Config/EnvLoader.php`) reads `.env` files. It has no dependencies. The `TelegramBot` constructor uses it when you pass neither a token nor a `BotConfig`.

**Search order.** `EnvLoader::findEnvFile()` checks these paths and uses the first file that exists:

1. `getcwd() . '/.env'`: the working directory.
2. `src/.env`: the `.env` file in the `src/` directory.
3. `.env` in the repository root.

**Supported syntax:**

```dotenv
# Lines that start with # are skipped
TELEGRAM_BOT_TOKEN=123456:ABC-DEF

# Quoted values keep every character, including #
API_NOTE="value with a # character"
API_NOTE_SINGLE='also # verbatim'

# An unquoted value ends at a # that follows whitespace
TIMEOUT=30 # this comment is removed, so TIMEOUT is 30

# A # with no whitespace before it is part of the value
COLOR=#FF0000
```

`EnvLoader` writes each value to `$_ENV` and calls `putenv()`. The value is then available from `getenv()` and from `$_ENV`.

**Read values yourself.** Use `EnvLoader` directly for your own settings:

```php
use AhmCho\Telegram\Config\EnvLoader;

$loader = new EnvLoader();
$loader->load(); // Or pass a path: $loader->load('/absolute/path/to/.env')

$optional = $loader->get('SOME_OPTIONAL_VAR', 'default-value');
$required = $loader->require('SOME_REQUIRED_VAR'); // Throws RuntimeException when the key is missing.
```

`require()` throws a `RuntimeException` with this message when `TELEGRAM_BOT_TOKEN` is missing: `Required environment variable 'TELEGRAM_BOT_TOKEN' is not set.`

## Keys the framework reads

| Key | Read by | Purpose |
|---|---|---|
| `TELEGRAM_BOT_TOKEN` | `TelegramBot` constructor | The bot token. Required unless you pass a token or a config. |
| `TELEGRAM_WEBHOOK_SECRET` | `public/webhook.php` | The secret token that the endpoint checks. See [Webhooks](11-webhooks.md). |

The framework does not read `TELEGRAM_VERIFY_SSL`. To turn off certificate checks in local development, set `verifySsl` in `BotConfig`.

## Replace the HTTP client

Pass a third argument to the constructor to replace the default HTTP client. The client must implement `HttpClientInterface`:

```php
$bot = new TelegramBot(
    token: null,
    config: $config,
    httpClient: $myCustomHttpClient
);
```

See [HTTP Clients](20-http-clients.md) for the interface. See [Testing](21-testing.md) for how the test suite uses `MockHttpClient` with this argument.

---

[← Previous: Installation](02-installation.md) | [Documentation Home](README.md) | [Next: Quickstart →](04-quickstart.md)
