[← Documentation Home](README.md)

# Sending Messages

This page covers the text message methods on the facade: `sendMessage()`, `editMessageText()`, `editMessageCaption()`, `deleteMessage()`, `forwardMessage()`, and `copyMessage()`. The methods `sendBulk()` and `broadcast()` send to many chats. Any other Telegram method uses an API call, `$bot->api()->call()`. The examples that use `api()` assume this import:

```php
use AhmCho\Telegram\Enums\ApiMethod;
```

## Send a message

```php
$bot->sendMessage(
    $chatId,
    'Hello, world!'
);
```

`sendMessage()` takes the chat and the text as positional arguments. The `$options` array takes the other `sendMessage` parameters from the Telegram documentation. Examples are `parse_mode`, `reply_markup`, `disable_notification`, `message_thread_id`, and `reply_parameters`. A `chat_id` or `text` key in `$options` is ignored. The positional arguments always win.

## Auto-escaping

When `parse_mode` is `MarkdownV2`, the framework escapes the `text` value before it sends the request:

```php
$username = 'user_name.99'; // Contains the MarkdownV2 special characters _ and .

$bot->sendMessage(
    $chatId,
    "Welcome, {$username}!",
    [
        'parse_mode' => 'MarkdownV2',
    ]
);
// Telegram receives: "Welcome, user\_name\.99\!"
```

Telegram rejects a MarkdownV2 message that has unescaped special characters. The framework adds the backslashes for you. You can insert user text into the message without escaping it first. The list of special characters is in [Formatting Text](07-formatting-text.md).

Auto-escaping applies only when `parse_mode` is exactly `MarkdownV2`. Without `parse_mode`, or with `HTML` or `Markdown`, the framework does not escape the text. See [Formatting Text](07-formatting-text.md) for the differences between the modes.

### Text that is already formatted

Text that you already formatted as MarkdownV2 must not be escaped again. For example, `$bot->formatter()->bold()` adds formatting markers. Auto-escaping would escape those markers and break the formatting. Send this text with an API call. An API call never escapes:

```php
$formatter = $bot->formatter();
$text = $formatter->bold('Important:') . ' ' . $formatter->escape($userInput);

$bot->api()->call(ApiMethod::SendMessage, [
    'chat_id' => $chatId,
    'text' => $text,
    'parse_mode' => 'MarkdownV2',
]);
```

The bulk methods have no API call equivalent. For text that is already escaped, use the raw methods `sendBulkRaw()` and `broadcastRaw()`. The method table at the end of this page lists them.

## Edit and delete

```php
$bot->editMessageText(
    $chatId,
    $messageId,
    'Updated text'
); // Escapes the text when parse_mode is MarkdownV2.

$bot->editMessageCaption(
    $chatId,
    $messageId,
    [
        'caption' => 'Updated caption',
    ]
);

$bot->deleteMessage($chatId, $messageId); // Returns bool.
```

`editMessageText()` and `editMessageCaption()` escape text the same way that `sendMessage()` does. An edit of an inline message uses `inline_message_id` and no `chat_id`. Use an API call for those edits:

```php
$bot->api()->call(ApiMethod::EditMessageText, [
    'inline_message_id' => $inlineMessageId,
    'text' => $escapedText,
    'parse_mode' => 'MarkdownV2',
]);
```

An API call does not escape the text. When you use MarkdownV2, escape the text first with `$bot->formatter()->escape()`.

## Forward and copy

```php
// forwardMessage() keeps the "Forwarded from" label.
$bot->forwardMessage($destinationChatId, $sourceChatId, $messageId);

// copyMessage() sends a new message with no label.
$bot->copyMessage($destinationChatId, $sourceChatId, $messageId);
```

## Send to many chats

`sendBulk()` and `broadcast()` send requests in parallel. [Bulk Operations & Broadcasting](16-bulk-operations.md) describes them in full. This short example shows the basic use:

```php
// Different text for each recipient.
$result = $bot->sendBulk([
    ['chat_id' => 111, 'text' => 'Hi Alice'],
    ['chat_id' => 222, 'text' => 'Hi Bob'],
]);

// The same text for many recipients.
$result = $bot->broadcast(
    [111, 222, 333],
    'Scheduled maintenance tonight at 10pm UTC.'
);

echo "{$result->successful}/{$result->total} delivered ({$result->getSuccessRate()}%)";
```

`sendBulk()` escapes each message when its `parse_mode` is `MarkdownV2`. `broadcast()` escapes the shared text one time. The raw methods `sendBulkRaw()` and `broadcastRaw()` do not escape.

## Method reference

| Call | Telegram API method | Auto-escapes? |
|---|---|---|
| `sendMessage(int\|string $chatId, string $text, array $options = []): array` | `sendMessage` | Yes (`text`) |
| `editMessageText(int\|string $chatId, int $messageId, string $text, array $options = []): array\|bool` | `editMessageText` | Yes (`text`) |
| `editMessageCaption(int\|string $chatId, int $messageId, array $options = []): array\|bool` | `editMessageCaption` | Yes (`caption`) |
| `deleteMessage(int\|string $chatId, int $messageId): bool` | `deleteMessage` | No |
| `forwardMessage(int\|string $chatId, int\|string $fromChatId, int $messageId, array $options = []): array` | `forwardMessage` | No |
| `copyMessage(int\|string $chatId, int\|string $fromChatId, int $messageId, array $options = []): array` | `copyMessage` | No |
| `sendBulk(array $messages, array $options = []): BulkResult` | `sendMessage` × N | Yes |
| `sendBulkRaw(array $messages, array $options = []): BulkResult` | `sendMessage` × N | No |
| `broadcast(array $chatIds, string $text, array $commonParams = [], array $options = []): BulkResult` | `sendMessage` × N | Yes |
| `broadcastRaw(array $chatIds, string $text, array $commonParams = [], array $options = []): BulkResult` | `sendMessage` × N | No |
| `api()->call(ApiMethod::SendMessage, $params)` | `sendMessage` | No |
| `api()->call(ApiMethod::EditMessageText, $params)` | `editMessageText` | No |
| `api()->call(ApiMethod::EditMessageCaption, $params)` | `editMessageCaption` | No |

Single-message methods return the Telegram result as a PHP array. Bulk methods return a `BulkResult` object. A failed request throws an exception. See [Error Handling](18-error-handling.md).

---

[← Previous: The Bot Facade](05-the-bot-facade.md) | [Documentation Home](README.md) | [Next: Formatting Text →](07-formatting-text.md)
