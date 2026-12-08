[← Documentation Home](README.md)

# Cookbook

These recipes combine several parts of the framework. Each recipe links to the pages that explain its parts. This page shows how the parts work together. It does not repeat the basics.

## Recipe: A command-driven webhook bot

This recipe uses [Commands](10-commands.md), [Webhooks](11-webhooks.md), and [Keyboards](08-keyboards.md).

```php
<?php
// public/webhook.php
require_once __DIR__ . '/../autoload.php';

use AhmCho\Telegram\Bot\TelegramBot;
use AhmCho\Telegram\Enums\ApiMethod;
use AhmCho\Telegram\Keyboard\InlineKeyboardBuilder;
use AhmCho\Telegram\Keyboard\Button;

$bot = new TelegramBot();

$bot->commands()
    ->register('start', function ($bot, $chatId, $args) {
        $keyboard = InlineKeyboardBuilder::create()
            ->addRow(Button::callback('Help', 'help'), Button::callback('Stats', 'stats'))
            ->build();

        $bot->sendMessage(
            $chatId,
            'Welcome! Choose an option:',
            [
                'reply_markup' => $keyboard,
            ]
        );
    }, 'Start the bot')
    ->register('help', function ($bot, $chatId, $args) {
        $bot->commands()->sendHelp($chatId);
    }, 'Show this help message')
    ->setDefault(function ($bot, $chatId, $command, $args) {
        $bot->sendMessage(
            $chatId,
            "Unknown command: /{$command}"
        );
    });

$bot->processWebhook(function (array $update) use ($bot) {
    if ($bot->commands()->handleUpdate($update)) {
        return;
    }

    // Handle taps on the buttons in the keyboard above.
    if (isset($update['callback_query'])) {
        $query = $update['callback_query'];
        $chatId = $query['message']['chat']['id'];

        $bot->api()->call(ApiMethod::AnswerCallbackQuery, ['callback_query_id' => $query['id']]);

        match ($query['data']) {
            'help' => $bot->commands()->sendHelp($chatId),
            'stats' => $bot->sendMessage(
                $chatId,
                'Stats coming soon.'
            ),
            default => null,
        };
    }
});
```

## Recipe: Broadcast to every user and report progress

This recipe uses [Bulk Operations & Broadcasting](16-bulk-operations.md) and [Error Handling](18-error-handling.md).

```php
use AhmCho\Telegram\Bulk\BulkSendException;

function broadcastToAllUsers(TelegramBot $bot, array $userIds, string $message): void
{
    try {
        $result = $bot->broadcast(
            $userIds,
            $message,
            commonParams: ['parse_mode' => 'MarkdownV2'],
            options: ['max_concurrent' => 50, 'delay_ms' => 10]
        );
    } catch (BulkSendException $e) {
        // Every recipient failed. Something basic is broken, such as the token or the network.
        error_log("Broadcast failed completely: {$e->getMessage()}");
        return;
    }

    echo "Delivered to {$result->successful}/{$result->total} ({$result->getSuccessRate()}%)\n";

    foreach ($result->getFailedResults() as $failure) {
        // Single failures are expected at scale, for example when a user blocked the bot.
        $reason = $failure['error'];
        if (str_contains($reason, 'bot was blocked')) {
            markUserAsBlocked($failure['chat_id']);
        }
    }
}
```

## Recipe: Upload a local photo album

This recipe uses [Media & Files](09-media-and-files.md).

```php
$bot->sendMediaGroup(
    $chatId,
    [
        [
            'type' => 'photo',
            'media' => new CURLFile('/var/uploads/product-front.jpg'),
            'caption' => 'New arrival: front view',
        ],
        ['type' => 'photo', 'media' => new CURLFile('/var/uploads/product-side.jpg')],
        ['type' => 'photo', 'media' => new CURLFile('/var/uploads/product-back.jpg')],
    ]
);
```

The framework converts each `CURLFile` to the `attach://` reference that Telegram requires for local files in an album. You do not build that reference yourself. See [Media & Files](09-media-and-files.md) and [HTTP Clients](20-http-clients.md) for the details.

## Recipe: Download a photo that a user sent

```php
$bot->processWebhook(function (array $update) use ($bot) {
    $photos = $update['message']['photo'] ?? null;
    if ($photos === null) {
        return;
    }

    // Telegram sends several sizes. The last one is the largest.
    $largestPhoto = end($photos);

    $file = $bot->getFile($largestPhoto['file_id']);
    $url = $bot->media()->getFileDownloadUrl($file['file_path']);

    $localPath = '/var/incoming/' . basename($file['file_path']);
    file_put_contents($localPath, file_get_contents($url));

    $chatId = $update['message']['chat']['id'];
    $bot->sendMessage(
        $chatId,
        'Got your photo, thanks!'
    );
});
```

## Recipe: A forum support bot with one topic per ticket

This recipe uses [Polls, Inline Mode & Topics](13-polls-inline-topics.md) and [Chats & Administration](12-chats-and-administration.md).

```php
use AhmCho\Telegram\Enums\ApiMethod;

function openSupportTicket(TelegramBot $bot, int $supportGroupId, int $requesterId, string $issue): int
{
    $topic = $bot->api()->call(ApiMethod::CreateForumTopic, [
        'chat_id' => $supportGroupId,
        'name' => "Ticket #{$requesterId}",
    ]);

    $threadId = $topic['message_thread_id'];

    $bot->sendMessage(
        $supportGroupId,
        "New ticket from user {$requesterId}:\n{$issue}",
        [
            'message_thread_id' => $threadId,
        ]
    );

    return $threadId;
}

function closeSupportTicket(TelegramBot $bot, int $supportGroupId, int $threadId): void
{
    $bot->api()->call(ApiMethod::CloseForumTopic, ['chat_id' => $supportGroupId, 'message_thread_id' => $threadId]);
}
```

## Recipe: Retry a critical send and escalate on failure

This recipe uses [Retry & Resilience](17-retry-and-resilience.md) and [Error Handling](18-error-handling.md).

```php
use AhmCho\Telegram\Exception\ApiException;
use AhmCho\Telegram\Exception\HttpClientException;

function sendCriticalAlert(TelegramBot $bot, int $adminChatId, string $message): void
{
    try {
        $bot->executeWithRetry(
            fn() => $bot->sendMessage(
                $adminChatId,
                $message
            ),
            ['max_retries' => 5, 'initial_delay_ms' => 500]
        );
    } catch (ApiException|HttpClientException $e) {
        // All retries failed. Telegram is unavailable, so send the alert by another channel.
        error_log("CRITICAL: could not deliver alert after retries: {$e->getMessage()}");
        mail('oncall@example.com', 'Bot alert delivery failed', $message);
    }
}
```

## Recipe: A minimal inline search bot

This recipe uses [Polls, Inline Mode & Topics](13-polls-inline-topics.md).

```php
use AhmCho\Telegram\Enums\ApiMethod;

$bot->processWebhook(function (array $update) use ($bot) {
    if (!isset($update['inline_query'])) {
        return;
    }

    $query = trim($update['inline_query']['query']);

    $items = $query === '' ? [] : searchDatabase($query);

    $results = array_map(
        fn($item, $i) => $bot->inline()->createArticle(
            id: (string) $i,
            title: $item['title'],
            message_text: $item['text']
        ),
        $items,
        array_keys($items)
    );

    $bot->api()->call(ApiMethod::AnswerInlineQuery, [
        'inline_query_id' => $update['inline_query']['id'],
        'results' => $results,
        'cache_time' => 60,
    ]);
});
```

---

[← Previous: Testing](21-testing.md) | [Documentation Home](README.md) | [Next: Upgrading to 2.0 →](23-upgrading.md)

You reached the end of the documentation. For anything this guide does not cover, read the source. Start at `src/Bot/TelegramBot.php`, then follow `api()` into `src/Api/ApiService.php`.
