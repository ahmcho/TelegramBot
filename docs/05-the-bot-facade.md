[← Documentation Home](README.md)

# The Bot Facade

`TelegramBot` (`src/Bot/TelegramBot.php`) is the entry point to the framework. It is a `final` class, so you cannot extend it. This page describes its parts. The other pages refer to these parts.

## The design in one paragraph

Telegram's Bot API has many methods. The `ApiMethod` enum has 77 cases. The framework does not write a PHP method for each one. Instead, every Telegram method uses one route, `api()->call()`:

```php
use AhmCho\Telegram\Enums\ApiMethod;

$me = $bot->api()->call(ApiMethod::GetMe);
$bot->api()->call(ApiMethod::PinChatMessage, ['chat_id' => $chatId, 'message_id' => $messageId]);
```

`ApiMethod` (`src/Enums/ApiMethod.php`) is a backed enum. It has one case for each supported Telegram method. Your IDE completes the case names, and static analysis reports a misspelled case. The parameter names are the same as in the Telegram documentation.

The facade also has typed methods for common Telegram methods, such as `sendMessage()`, `sendPhoto()`, and `editMessageText()`. Required parameters are positional arguments. Optional parameters go in an `$options` array. The send and edit methods escape MarkdownV2 text and captions. Each typed method calls `api()->call()` internally.

## The accessors

```text
$bot->api()          // ApiService: call(ApiMethod, array): mixed. Calls any Telegram method.
$bot->media()        // MediaService: getFileDownloadUrl(string $filePath): string. Not a Telegram method.
$bot->inline()       // InlineService: builders for inline query results (createArticle, createPhoto, ...)
$bot->commands()     // CommandHandler: command routing. See Commands.
$bot->formatter()    // TextFormatterInterface: MarkdownV2Formatter by default.
$bot->getLogger()    // LoggerInterface: NullLogger when logging is disabled. Never null.
```

These are the typed methods on the facade. [Sending Messages](06-sending-messages.md) and [Media & Files](09-media-and-files.md) list them all:

```text
$bot->sendMessage(int|string $chatId, string $text, array $options = []): array
$bot->sendPhoto(int|string $chatId, string|\CURLFile $photo, array $options = []): array
$bot->editMessageText(int|string $chatId, int $messageId, string $text, array $options = []): array|bool
$bot->deleteMessage(int|string $chatId, int $messageId): bool
$bot->getMe(): array
```

These are the other facade methods:

```text
$bot->getWebhookUpdates(): ?array
$bot->processWebhook(callable $handler): void
$bot->executeWithRetry(callable $callback, array $options = []): mixed
$bot->sendBulk(array $messages, array $options = []): BulkResult
$bot->broadcast(array $chatIds, string $text, array $commonParams = [], array $options = []): BulkResult
```

## Construct a TelegramBot

```php
$bot = new TelegramBot($token, $config, $httpClient);
```

All three arguments are optional. The constructor does the following:

1. It builds a `BotConfig` from `$config`. If you pass no config, it uses `$token`. If you pass no token, it reads `TELEGRAM_BOT_TOKEN` from `.env` or the environment. It throws an exception when none of these sources has a token. See [Configuration](03-configuration.md).
2. It creates the logger with `LoggerFactory::createFromConfig()`. The logger is a `NullLogger` when logging is disabled.
3. It uses `$httpClient` when you pass one. Otherwise, it creates a `CurlHttpClient`. See [HTTP Clients](20-http-clients.md).
4. It creates `BulkOperationManager`, `ApiService`, `MediaService`, `InlineService`, `MarkdownV2Formatter`, and `CommandHandler`.

One `TelegramBot` object holds one HTTP client, one logger, and one config. A PHP web request ends after each webhook call, so the endpoint creates a new object for each request. A long-polling script creates one object when it starts.

## The layers

```text
Your code
    ↓
TelegramBot (facade)     typed send methods, auto-escaping, bulk sends, webhook helpers, executeWithRetry()
    ↓
MediaService             getFileDownloadUrl()
InlineService            builders for inline results (no HTTP)
    ↓
ApiService               call(ApiMethod, params): the one route to Telegram
    ↓
HttpClientInterface      CurlHttpClient by default
    ↓
Telegram Bot API
```

`ApiService` holds the HTTP client, the config, and the logger. It sends every request. The typed facade methods are defined in the traits `src/Bot/Traits/SendsMessages.php` and `src/Bot/Traits/SendsMedia.php`. The MarkdownV2 escaping is in `src/Traits/MarkdownV2EscapeTrait.php`.

## Call any Telegram method

```php
use AhmCho\Telegram\Enums\ApiMethod;

$chat = $bot->api()->call(ApiMethod::GetChat, ['chat_id' => $chatId]);
$count = $bot->api()->call(ApiMethod::GetChatMemberCount, ['chat_id' => $chatId]); // int
$ok = $bot->api()->call(ApiMethod::DeleteMessage, ['chat_id' => $chatId, 'message_id' => $id]); // true
```

The return value is the `result` field of the Telegram response. An object returns an array. A simple result returns a bool, an int, or a string. `ApiException` is thrown when Telegram returns `ok: false`. See [Error Handling](18-error-handling.md).

Each feature page lists its methods with their `ApiMethod` cases:

- [Sending Messages](06-sending-messages.md): `sendMessage()` and the other message methods
- [Media & Files](09-media-and-files.md): `sendPhoto()` and the other media methods
- [Chats & Administration](12-chats-and-administration.md)
- [Webhooks](11-webhooks.md)
- [Polls, Inline Mode & Topics](13-polls-inline-topics.md)
- [Invite Links](14-invite-links.md)
- [Games & Payments](15-games-and-payments.md)

## Webhook helpers

```text
$bot->getWebhookUpdates(): ?array                // Parses php://input. Returns null when the body is empty or invalid JSON.
$bot->processWebhook(callable $handler): void    // Calls $handler($update) when an update arrives.
$bot->setInputSource(string $source): void       // Replaces php://input. Used in tests.
```

See [Webhooks](11-webhooks.md) for details.

## Retry

```php
$result = $bot->executeWithRetry(
    fn() => $bot->sendMessage(
        $chatId,
        'Hi'
    ),
    ['max_retries' => 3]
);
```

`executeWithRetry()` accepts any callable. See [Retry & Resilience](17-retry-and-resilience.md).

---

[← Previous: Quickstart](04-quickstart.md) | [Documentation Home](README.md) | [Next: Sending Messages →](06-sending-messages.md)
