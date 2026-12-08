# Architecture

[← Back to CLAUDE.md](../../CLAUDE.md)

## Layers

```
Application Layer (User Code)
         ↓
Facade Layer (TelegramBot, final)
  - api()                  → ApiService (every Telegram method)
  - typed send/edit methods (sendMessage, sendPhoto, ...): escape text and captions,
    call api()->call(); defined in src/Bot/Traits/SendsMessages.php and SendsMedia.php
  - bulk fan-out (sendBulk, broadcast, *Raw twins) via BulkOperationManager
  - Webhook helpers
  - executeWithRetry()
         ↓
Service Layer (only where logic exists)
  - MediaService     getFileDownloadUrl()
  - InlineService    pure builders for inline query results, no HTTP
         ↓
API Layer (ApiService, final readonly)
  - call(ApiMethod, array): mixed   — the single route to Telegram
  - logs requests at debug, exceptions at error
         ↓
Client Layer (HttpClientInterface)
  - CurlHttpClient (default, curl_multi for concurrency)
  - any custom implementation of HttpClientInterface
         ↓
Infrastructure
  - BotConfig (immutable), EnvLoader (.env)
  - Enums: ApiMethod, HttpMethod, ParseMode, ChatAction, LogLevel
  - Exception hierarchy (TelegramException → ApiException, HttpClientException)
  - Logging: LoggerInterface (log + logException), NullLogger, Logger, FileLogHandler
```

Telegram methods without logic have no service class. `ApiMethod` lists them
all, and callers reach them with `$bot->api()->call(ApiMethod::X, $params)`.
Add a typed facade method only when a Telegram method needs behavior beyond
forwarding parameters (escaping, fan-out, file hoisting). Add a service only
for helpers that are not Telegram methods (URL building, result building).

## Design Patterns

| Pattern       | Location                             | Purpose                                  |
| ------------- | ------------------------------------ | ---------------------------------------- |
| Facade        | `src/Bot/TelegramBot.php`            | Unified interface                        |
| Builder       | `src/Keyboard/*Builder.php`          | Fluent keyboard construction             |
| Service Layer | `src/Api/Methods/`                   | Only where logic exists (3 services)     |
| Strategy      | `src/Client/HttpClientInterface.php` | Swappable HTTP clients                   |
| Null object   | `src/Logging/NullLogger.php`         | Logging is always present, never null    |

## Directory Structure

```
tg-bots/
├── autoload.php                 # PSR-4 autoloader for AhmCho\Telegram\ (no dependencies)
├── CLAUDE.md
├── README.md
├── .claude/docs/                # This reference set (see CLAUDE.md)
├── docs/                        # User-facing documentation (see docs/README.md)
├── src/
│   ├── Api/
│   │   ├── ApiService.php       # call(ApiMethod, array): mixed
│   │   └── Methods/
│   │       ├── MediaService.php # getFileDownloadUrl()
│   │       └── InlineService.php
│   ├── Bot/
│   │   ├── TelegramBot.php      # facade (typed methods, webhook helpers, retry)
│   │   └── Traits/
│   │       ├── SendsMessages.php  # sendMessage, location/venue/contact/poll/dice, bulk
│   │       └── SendsMedia.php     # sendPhoto ... sendMediaGroup, sendSticker
│   ├── Bulk/
│   │   ├── BulkOperationManager.php
│   │   ├── BulkResult.php
│   │   └── BulkSendException.php
│   ├── Client/
│   │   ├── HttpClientInterface.php
│   │   └── CurlHttpClient.php
│   ├── Command/
│   │   └── CommandHandler.php
│   ├── Config/
│   │   ├── BotConfig.php
│   │   └── EnvLoader.php
│   ├── Enums/
│   │   ├── ApiMethod.php        # one case per Telegram method
│   │   ├── ChatAction.php
│   │   ├── HttpMethod.php
│   │   └── ParseMode.php
│   ├── Exception/
│   │   ├── TelegramException.php
│   │   ├── ApiException.php
│   │   └── HttpClientException.php
│   ├── Formatting/
│   │   ├── TextFormatterInterface.php
│   │   ├── MarkdownV2Formatter.php
│   │   └── HtmlFormatter.php
│   ├── Keyboard/
│   │   ├── Button.php
│   │   ├── InlineKeyboardBuilder.php
│   │   ├── ReplyKeyboardBuilder.php
│   │   ├── ReplyKeyboardOptions.php
│   │   ├── KeyboardBuilderInterface.php
│   │   └── Traits/JsonBuildTrait.php
│   ├── Logging/
│   │   ├── LoggerInterface.php  # log(), logException()
│   │   ├── Logger.php
│   │   ├── NullLogger.php
│   │   ├── LoggerFactory.php
│   │   ├── LogLevel.php
│   │   ├── FileLogHandler.php
│   │   └── Context/ExceptionContext.php
│   └── Traits/
│       └── MarkdownV2EscapeTrait.php
├── public/
│   └── webhook.php
├── examples/
└── tests/
```

## Critical Files Reference

| File                                   | Purpose                                |
| -------------------------------------- | -------------------------------------- |
| `autoload.php`                         | PSR-4 autoloader (only loader)         |
| `src/Bot/TelegramBot.php`              | Main facade (final)                    |
| `src/Api/ApiService.php`               | The single route to Telegram           |
| `src/Config/BotConfig.php`             | Immutable configuration                |
| `src/Config/EnvLoader.php`             | .env loader                            |
| `src/Bot/Traits/SendsMessages.php`     | Typed text sends, auto-escape, bulk    |
| `src/Bot/Traits/SendsMedia.php`        | Typed media sends, caption escape, media groups |
| `src/Api/Methods/MediaService.php`     | getFileDownloadUrl()                   |
| `src/Api/Methods/InlineService.php`    | Inline result builders                 |
| `src/Bulk/BulkOperationManager.php`    | Parallel requests via curl_multi       |
| `src/Bulk/BulkResult.php`              | Typed bulk result value object         |
| `src/Client/CurlHttpClient.php`        | Default HTTP transport                 |
| `src/Command/CommandHandler.php`       | Command routing                        |
| `src/Logging/LoggerFactory.php`        | Logger creation (never returns null)   |
| `src/Logging/LoggerInterface.php`      | Two-method logger contract             |
| `src/Traits/MarkdownV2EscapeTrait.php` | Auto-escape logic used by services     |
| `public/webhook.php`                   | Production webhook endpoint            |
