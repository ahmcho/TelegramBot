[← Documentation Home](README.md)

# The Bot Facade

`TelegramBot` (`src/Bot/TelegramBot.php`) is the single entry point into the
framework. It is a `final class`, so it is not meant to be extended. This page
maps what is inside it, so the rest of the documentation makes sense in
context.

## The design in one paragraph

Telegram's Bot API has around 100 methods. The framework does not wrap each
one in a method. Instead, every call goes through one route:

```php
use AhmCho\Telegram\Enums\ApiMethod;

$me = $bot->api()->call(ApiMethod::GET_ME);
$bot->api()->call(ApiMethod::PIN_CHAT_MESSAGE, ['chat_id' => $chatId, 'message_id' => $messageId]);
```

`ApiMethod` (`src/Enums/ApiMethod.php`) is a backed enum with a case for every
supported Telegram method. Your IDE autocompletes it, and a typo in a method
name fails at compile time. The parameters are the array Telegram documents.

A few areas have real logic beyond a plain call, so they keep their own
accessors: MarkdownV2 auto-escaping, media-group uploads, bulk fan-out, and
inline result builders.

## The accessors

```php
$bot->api()          // ApiService: call(ApiMethod, array): mixed. Every Telegram method.
$bot->messages()     // MessageService: send, editText, editCaption (auto-escaped), sendBulk, broadcast
$bot->media()        // MediaService: sendPhoto, sendDocument, sendVideo, sendAudio, sendVoice,
                     //               sendAnimation (captions auto-escaped), sendMediaGroup, getFileDownloadUrl
$bot->inline()       // InlineService: builders for inline query results (createArticle, createPhoto, ...)
$bot->commands()     // CommandHandler: command routing (see Commands)
$bot->formatter()    // TextFormatterInterface: MarkdownV2Formatter by default
$bot->getLogger()    // LoggerInterface: NullLogger when logging is disabled, never null
```

Plus three helpers that are not accessors:

```php
$bot->getWebhookUpdates(): ?array
$bot->processWebhook(callable $handler): void
$bot->executeWithRetry(callable $callback, array $options = []): mixed
```

## What happens when you construct a `TelegramBot`

```php
$bot = new TelegramBot($token, $config, $httpClient);
```

All three arguments are optional. The constructor:

1. Builds a `BotConfig` from `$config`, or from `$token`, or from
   `TELEGRAM_BOT_TOKEN` in `.env` or the environment. It throws if none of
   these is set. See [Configuration](03-configuration.md).
2. Creates the logger with `LoggerFactory::createFromConfig()`. This is a
   `NullLogger` when logging is disabled.
3. Uses `$httpClient` if you passed one, otherwise creates a
   `CurlHttpClient`. See [HTTP Clients](20-http-clients.md).
4. Builds `BulkOperationManager`, then `ApiService`, then the services
   `MessageService` (which receives the bulk manager), `MediaService`, and
   `InlineService`, plus the `MarkdownV2Formatter` and the `CommandHandler`.

One `TelegramBot` holds one HTTP client, one logger, and one config. Create
one per request in webhook mode, or once at the top of the script in
long-polling mode.

## The architecture, top to bottom

```
Your code
    ↓
TelegramBot (facade)        — accessors, webhook helpers, executeWithRetry()
    ↓
MessageService / MediaService   auto-escape text & captions, bulk fan-out, media groups
InlineService                   pure builders for inline results (no HTTP)
    ↓
ApiService                  — the one route to Telegram: call(ApiMethod, params)
    ↓
HttpClientInterface (CurlHttpClient by default)
    ↓
Telegram Bot API
```

Only `MessageService` and `MediaService` extend `BaseService`. `ApiService`
holds the HTTP client, the config, and the logger, and it sends every request.

## Calling any Telegram method

```php
use AhmCho\Telegram\Enums\ApiMethod;

$chat = $bot->api()->call(ApiMethod::GET_CHAT, ['chat_id' => $chatId]);
$count = $bot->api()->call(ApiMethod::GET_CHAT_MEMBER_COUNT, ['chat_id' => $chatId]); // int
$ok = $bot->api()->call(ApiMethod::DELETE_MESSAGE, ['chat_id' => $chatId, 'message_id' => $id]); // true
```

The return value is the `result` field of Telegram's response. It is an array
for objects, and a bool, int, or string for simple results. `ApiException`
is thrown on `ok: false`. See [Error Handling](18-error-handling.md).

The method pages list each operation with its `ApiMethod` case:

- [Sending Messages](06-sending-messages.md): `messages()` plus the message methods
- [Media & Files](09-media-and-files.md): `media()` plus the other media methods
- [Chats & Administration](12-chats-and-administration.md)
- [Webhooks](11-webhooks.md)
- [Polls, Inline Mode & Topics](13-polls-inline-topics.md)
- [Invite Links](14-invite-links.md)
- [Games & Payments](15-games-and-payments.md)

## Webhook helpers

```php
$bot->getWebhookUpdates(): ?array                // parses php://input; null if empty or invalid JSON
$bot->processWebhook(callable $handler): void    // calls $handler($update) when an update arrived
$bot->setInputSource(string $source): void       // override php://input, used in tests
```

Full detail in [Webhooks](11-webhooks.md).

## Retry

```php
$result = $bot->executeWithRetry(
    fn() => $bot->messages()->send(['chat_id' => $chatId, 'text' => 'Hi']),
    ['max_retries' => 3]
);
```

`executeWithRetry()` takes any callable. See [Retry & Resilience](17-retry-and-resilience.md).

---

[← Previous: Quickstart](04-quickstart.md) | [Documentation Home](README.md) | [Next: Sending Messages →](06-sending-messages.md)
