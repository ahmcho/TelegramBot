[← Documentation Home](README.md)

# Webhooks

With a webhook, Telegram sends each update to a URL that you host. Without one, the bot asks Telegram for updates in a loop (long polling). This page covers three things. It explains how to register the webhook with `ApiMethod::SetWebhook` and its related methods. It also covers the `TelegramBot` webhook helpers and the production endpoint at `public/webhook.php`. The examples assume this import:

```php
use AhmCho\Telegram\Enums\ApiMethod;
```

## Register the webhook URL

```php
$bot->api()->call(ApiMethod::SetWebhook, [
    'url' => 'https://your-domain.com/webhook.php',
    'secret_token' => 'a-long-random-string-you-choose',
]);
```

Telegram requires HTTPS. Telegram rejects an `http://` webhook URL. `SetWebhook` maps to Telegram's [`setWebhook`](https://core.telegram.org/bots/api#setwebhook). It accepts every parameter of that method, including `certificate` for a self-signed certificate, `max_connections`, `allowed_updates`, and `drop_pending_updates`.

```php
$info = $bot->api()->call(ApiMethod::GetWebhookInfo);   // URL, pending update count, last error
$bot->api()->call(ApiMethod::DeleteWebhook, ['drop_pending_updates' => true]); // Removes the webhook and clears the queue.
```

To return to long polling, call `ApiMethod::DeleteWebhook` first. Telegram does not deliver updates to `getUpdates` while a webhook is set.

## Why `secret_token` matters

Anyone who finds your webhook URL can send JSON to it. Your bot then processes that JSON as if Telegram sent it. The endpoint has no other built-in authentication. Telegram sends the `secret_token` back with every real update, in the `X-Telegram-Bot-Api-Secret-Token` HTTP header. Your endpoint rejects any request whose header does not match the configured value. Treat this secret like the signing secret of any other webhook provider, such as Stripe or GitHub.

## Receive updates with the `TelegramBot` helpers

```text
$bot->getWebhookUpdates(): ?array                  // Reads and decodes php://input. Returns null when the body is empty or not valid JSON.
$bot->processWebhook(callable $handler): void      // Calls $handler($update) only when an update arrives.
```

The usual pattern:

```php
<?php
require_once __DIR__ . '/autoload.php';

use AhmCho\Telegram\Bot\TelegramBot;

$bot = new TelegramBot();

$bot->processWebhook(function (array $update) use ($bot): void {
    if (isset($update['message']['text'])) {
        $chatId = $update['message']['chat']['id'];
        $bot->sendMessage(
            $chatId,
            'Got it!'
        );
    }
});
```

`processWebhook()` does nothing when `php://input` is empty or not valid JSON. This is the normal case for a health-check ping or a GET request to your endpoint.

### Replace the input source (tests)

```php
$bot->setInputSource($path); // A readable file path or stream URL, such as a temp file.
```

This method exists for tests. A test writes a fake update to a file and passes its path. No HTTP request is needed. [Testing](21-testing.md) shows how `WebhookStreamWrapper` uses this method.

## The production endpoint: `public/webhook.php`

The repository includes a webhook script at `public/webhook.php`. Point the `setWebhook` URL at the place where you host this file. The script does the following, in order:

1. It rejects every request that is not a `POST` with HTTP 405.

2. It creates a `TelegramBot()`. This loads `.env` automatically.

3. It checks the secret token. It reads `TELEGRAM_WEBHOOK_SECRET` from the environment and compares it with the `X-Telegram-Bot-Api-Secret-Token` header using `hash_equals()`, which is a timing-safe comparison. On a mismatch, it returns HTTP 403. When `TELEGRAM_WEBHOOK_SECRET` is not set, it logs a warning with `error_log()` and processes the request. This keeps old deployments working. Set the variable in production.

4. It calls `$bot->processWebhook(...)`. The handler shows how to answer `/start`, `/help`, `/echo`, `/info`, plain text, photos, stickers, voice messages, and callback queries.

5. It returns HTTP 200 with the body `OK` when the update is handled.

6. When an uncaught error occurs, it logs the real exception. The response is HTTP 500 with the JSON body `{"error": "Internal server error"}`. The response never contains exception messages, stack traces, or file paths.

To deploy the endpoint, do the following:

1. Set `TELEGRAM_WEBHOOK_SECRET` in your production `.env`.
2. Run `$bot->api()->call(ApiMethod::SetWebhook, [...])` one time.

The command handlers in `public/webhook.php` are examples. Replace them with your own logic. For many commands, use [`CommandHandler`](10-commands.md) instead.

### Error handling in your webhook code

Every `catch` block in `public/webhook.php` catches `\Throwable`, not only `\Exception`. A `TypeError` from bad input, such as a missing array key or a wrong type, is a PHP `Error`. A `catch (\Exception)` block does not catch it. The error then stops the script without an HTTP 500 response. Write your own webhook handlers the same way: catch `\Throwable`. [Error Handling](18-error-handling.md) lists the exceptions that this framework throws.

## Long polling or webhooks

| | Long polling (`getUpdates()`) | Webhooks (`public/webhook.php`) |
|---|---|---|
| Needs a public HTTPS URL | No | Yes |
| Good for local development | Yes | Only with a tunnel, such as ngrok |
| Good for production | No, because it keeps a process running | Yes |
| Update latency | Depends on the polling interval | Almost immediate |
| Setup | None | One `setWebhook` call and a host |

---

[← Previous: Commands](10-commands.md) | [Documentation Home](README.md) | [Next: Chats & Administration →](12-chats-and-administration.md)
