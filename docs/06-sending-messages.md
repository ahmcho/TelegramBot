[← Documentation Home](README.md)

# Sending Messages

The typed facade methods `sendMessage()`, `editMessageText()`,
`editMessageCaption()`, `deleteMessage()`, `forwardMessage()`, and
`copyMessage()` cover sending, editing, deleting, and forwarding text. Bulk
fan-out to many chats is `sendBulk()` and `broadcast()`. Any other Telegram
method goes through `$bot->api()->call()`. The examples assume
`use AhmCho\Telegram\Enums\ApiMethod;` where they use `api()`.

## Sending a message

```php
$bot->sendMessage(
    $chatId,
    'Hello, world!'
);
```

`sendMessage()` takes the chat and the text as positional arguments. The
`$options` array accepts the rest of Telegram's
[`sendMessage`](https://core.telegram.org/bots/api#sendmessage) parameters:
`parse_mode`, `reply_markup`, `disable_notification`, `message_thread_id`,
`reply_parameters`, and so on. `chat_id` and `text` in `$options` are
ignored; the positional arguments always win.

## Auto-escaping: the most important thing on this page

If you set `'parse_mode' => 'MarkdownV2'`, the `text` field is
**automatically escaped** before the request is sent:

```php
$username = 'user_name.99'; // contains MarkdownV2 special characters: _ and .

$bot->sendMessage(
    $chatId,
    "Welcome, {$username}!",
    [
        'parse_mode' => 'MarkdownV2',
    ]
);
// Sent to Telegram as: "Welcome, user\_name\.99\!" — every special char escaped.
```

Without this, Telegram would reject the message outright (MarkdownV2 has
18 characters — `_ * [ ] ( ) ~ \` > # + - = | { } . !` — that must be
escaped with a backslash or the API returns a 400 error). This framework
escapes them for you automatically so you can interpolate arbitrary
user-generated text without thinking about it.

**This only applies when `parse_mode` is exactly `MarkdownV2`.** If you
omit `parse_mode`, or use `HTML` or legacy `Markdown`, no auto-escaping
happens — see [Formatting Text](07-formatting-text.md) for how those modes
differ.

### When you've already formatted the text yourself

If your text is *already* valid MarkdownV2 (for example, you built it
using `$bot->formatter()->bold(...)` — see
[Formatting Text](07-formatting-text.md)), auto-escaping it again would
double-escape your formatting markers and break the output. For a single
message, call the API directly. It never escapes:

```php
$formatter = $bot->formatter();
$text = $formatter->bold('Important:') . ' ' . $formatter->escape($userInput);

$bot->api()->call(ApiMethod::SendMessage, [
    'chat_id' => $chatId,
    'text' => $text,
    'parse_mode' => 'MarkdownV2',
]);
```

Bulk fan-out has no `api()` equivalent, because it runs inside the bulk
manager. For already-escaped text, the bulk methods have raw twins:
`sendBulkRaw()` and `broadcastRaw()`. They are listed in the table below.

## Editing and deleting

```php
$bot->editMessageText(
    $chatId,
    $messageId,
    'Updated text'
); // auto-escapes if parse_mode => MarkdownV2, same as sendMessage()

$bot->editMessageCaption(
    $chatId,
    $messageId,
    [
        'caption' => 'Updated caption',
    ]
);

$bot->deleteMessage($chatId, $messageId); // bool
```

Inline messages (edits addressed by `inline_message_id`) have no `chat_id`.
Call `$bot->api()->call(ApiMethod::EditMessageText, [...])` for those.

## Forwarding and copying

```php
// Forward keeps the "Forwarded from" attribution
$bot->forwardMessage($destinationChatId, $sourceChatId, $messageId);

// Copy sends a fresh, unattributed copy of the message
$bot->copyMessage($destinationChatId, $sourceChatId, $messageId);
```

## Sending to many chats

`sendBulk()` and `broadcast()` send in parallel rather than one at a time.
This is covered in full in
[Bulk Operations & Broadcasting](16-bulk-operations.md) — the short
version:

```php
// Different text per recipient
$result = $bot->sendBulk([
    ['chat_id' => 111, 'text' => 'Hi Alice'],
    ['chat_id' => 222, 'text' => 'Hi Bob'],
]);

// Same text, many recipients
$result = $bot->broadcast(
    [111, 222, 333],
    'Scheduled maintenance tonight at 10pm UTC.'
);

echo "{$result->successful}/{$result->total} delivered ({$result->getSuccessRate()}%)";
```

Both auto-escape MarkdownV2 by default (per-message for `sendBulk`, once
for the shared text in `broadcast`); `sendBulkRaw()` / `broadcastRaw()`
skip escaping, same convention as above.

## Method reference

| Call | Telegram API method | Auto-escapes? |
|---|---|---|
| `sendMessage(int\|string $chatId, string $text, array $options = []): array` | `sendMessage` | Yes (`text`) |
| `editMessageText(int\|string $chatId, int $messageId, string $text, array $options = []): array\|bool` | `editMessageText` | Yes (`text`) |
| `editMessageCaption(int\|string $chatId, int $messageId, array $options = []): array\|bool` | `editMessageCaption` | Yes (`caption`) |
| `deleteMessage(int\|string $chatId, int $messageId): bool` | `deleteMessage` | n/a |
| `forwardMessage(int\|string $chatId, int\|string $fromChatId, int $messageId, array $options = []): array` | `forwardMessage` | n/a |
| `copyMessage(int\|string $chatId, int\|string $fromChatId, int $messageId, array $options = []): array` | `copyMessage` | n/a |
| `sendBulk(array $messages, array $options = []): BulkResult` | `sendMessage` × N | Yes |
| `sendBulkRaw(array $messages, array $options = []): BulkResult` | `sendMessage` × N | No |
| `broadcast(array $chatIds, string $text, array $commonParams = [], array $options = []): BulkResult` | `sendMessage` × N | Yes |
| `broadcastRaw(array $chatIds, string $text, array $commonParams = [], array $options = []): BulkResult` | `sendMessage` × N | No |
| `api()->call(ApiMethod::SendMessage, $params)` | `sendMessage` | No |
| `api()->call(ApiMethod::EditMessageText, $params)` | `editMessageText` | No |
| `api()->call(ApiMethod::EditMessageCaption, $params)` | `editMessageCaption` | No |

Every method returns whatever Telegram returns, decoded into a plain PHP
array (or throws — see [Error Handling](18-error-handling.md)) — this
framework never invents its own response shape on top of Telegram's.

---

[← Previous: The Bot Facade](05-the-bot-facade.md) | [Documentation Home](README.md) | [Next: Formatting Text →](07-formatting-text.md)
