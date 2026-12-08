[← Documentation Home](README.md)

# Quickstart

This page assumes that you installed the framework and set `TELEGRAM_BOT_TOKEN` in `.env`. See [Installation](02-installation.md).

Telegram sends updates to your bot in one of two ways. With **long polling**, your script requests new updates in a loop. With **webhooks**, Telegram sends each update to a URL on your server. This page shows both methods.

## Option 1: Long polling

Long polling does not need a public URL. Create a PHP script:

```php
<?php
require_once __DIR__ . '/autoload.php';

use AhmCho\Telegram\Bot\TelegramBot;
use AhmCho\Telegram\Enums\ApiMethod;

$bot = new TelegramBot();

$offset = 0;

while (true) {
    $updates = $bot->api()->call(ApiMethod::GetUpdates, ['offset' => $offset, 'timeout' => 30]);

    foreach ($updates as $update) {
        $offset = $update['update_id'] + 1;

        if (isset($update['message']['text'])) {
            $chatId = $update['message']['chat']['id'];
            $text = $update['message']['text'];

            $bot->sendMessage(
                $chatId,
                "You said: {$text}"
            );
        }
    }
}
```

Run the script with `php bot.php`. Send a message to your bot. The bot sends your text back.

The `offset` value stops Telegram from sending an update again. After each update, set `offset` to the update ID plus 1.

Long polling is the fastest way to test a bot. The script keeps a PHP process running, so use webhooks in production.

## Option 2: Webhooks

With webhooks, Telegram sends each update to a URL. The framework includes an endpoint at `public/webhook.php`. [Webhooks](11-webhooks.md) explains the setup and the security checks. This example shows a minimal handler:

```php
<?php
// public/webhook.php
require_once __DIR__ . '/../autoload.php';

use AhmCho\Telegram\Bot\TelegramBot;

$bot = new TelegramBot();

$bot->processWebhook(function (array $update) use ($bot): void {
    if (isset($update['message']['text'])) {
        $chatId = $update['message']['chat']['id'];
        $text = $update['message']['text'];

        $bot->sendMessage(
            $chatId,
            "You said: {$text}"
        );
    }
});
```

Register the URL once. Run this code from any PHP script:

```php
use AhmCho\Telegram\Enums\ApiMethod;

$bot->api()->call(ApiMethod::SetWebhook, [
    'url' => 'https://your-domain.com/webhook.php',
    'secret_token' => 'the-same-value-as-TELEGRAM_WEBHOOK_SECRET-in-.env',
]);
```

Deploy `public/webhook.php` on a server with HTTPS. Telegram does not accept webhook URLs without HTTPS. See [Webhooks](11-webhooks.md) for the full setup.

## Add a keyboard

This example adds an inline keyboard to a message:

```php
use AhmCho\Telegram\Keyboard\InlineKeyboardBuilder;
use AhmCho\Telegram\Keyboard\Button;

$keyboard = InlineKeyboardBuilder::create()
    ->addRow(
        Button::callback('👍 Like', 'like'),
        Button::callback('👎 Dislike', 'dislike')
    )
    ->build();

$bot->sendMessage(
    $chatId,
    'What do you think?',
    [
        'reply_markup' => $keyboard,
    ]
);
```

See [Keyboards](08-keyboards.md) for the full builder API. That page also covers reply keyboards and callback queries.

## Route commands

When your bot handles several commands, use `CommandHandler` instead of `if` chains:

```php
$bot->commands()
    ->register('start', function (TelegramBot $bot, int $chatId, array $args) {
        $bot->sendMessage(
            $chatId,
            'Welcome!'
        );
    }, 'Start the bot')
    ->register('help', function (TelegramBot $bot, int $chatId, array $args) {
        $bot->commands()->sendHelp($chatId); // Sends a list of the commands with descriptions.
    }, 'Show this help message');

$bot->processWebhook(function (array $update) use ($bot) {
    $bot->commands()->handleUpdate($update);
});
```

See [Commands](10-commands.md) for middleware and the fallback for unknown commands.

## Next steps

- [The Bot Facade](05-the-bot-facade.md) describes the send methods, such as `$bot->sendMessage()` and `$bot->sendPhoto()`.
- [Sending Messages](06-sending-messages.md) covers editing, deleting, forwarding, and bulk sends.
- [Error Handling](18-error-handling.md) describes the exceptions that a failed send can throw.

---

[← Previous: Configuration](03-configuration.md) | [Documentation Home](README.md) | [Next: The Bot Facade →](05-the-bot-facade.md)
