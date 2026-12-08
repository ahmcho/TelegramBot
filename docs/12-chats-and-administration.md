[← Documentation Home](README.md)

# Chats & Administration

Everything related to a chat as an entity goes through `$bot->api()->call()`:
reading its info, managing membership and permissions, pinning messages, the
menu button, and answering callback queries. Each example names its
`ApiMethod` case. The examples assume `use AhmCho\Telegram\Enums\ApiMethod;`.

## Reading chat information

```php
$chat = $bot->api()->call(ApiMethod::GetChat, ['chat_id' => $chatId]);
// $chat['type'] is one of 'private', 'group', 'supergroup', 'channel'

$member = $bot->api()->call(ApiMethod::GetChatMember, ['chat_id' => $chatId, 'user_id' => $userId]);
$admins = $bot->api()->call(ApiMethod::GetChatAdministrators, ['chat_id' => $chatId]);
$count = $bot->api()->call(ApiMethod::GetChatMemberCount, ['chat_id' => $chatId]); // int
```

## Chat actions ("typing...")

```php
use AhmCho\Telegram\Enums\ChatAction;

$bot->api()->call(ApiMethod::SendChatAction, [
    'chat_id' => $chatId,
    'action' => ChatAction::Typing->value, // shows "typing..." for a few seconds
]);
```

`ChatAction` (`src/Enums/ChatAction.php`) enumerates every action Telegram
supports: `Typing`, `UploadPhoto`, `RecordVideo`, `UploadVideo`,
`RecordVoice`, `UploadVoice`, `UploadDocument`, `FindLocation`,
`RecordVideoNote`, `UploadVideoNote`. Send the matching action right
before you start a slow operation (like generating a document) so the user
sees appropriate feedback instead of silence.

## Member management

```php
$bot->api()->call(ApiMethod::BanChatMember, ['chat_id' => $chatId, 'user_id' => $userId]);
$bot->api()->call(ApiMethod::UnbanChatMember, ['chat_id' => $chatId, 'user_id' => $userId]);

$bot->api()->call(ApiMethod::RestrictChatMember, [
    'chat_id' => $chatId,
    'user_id' => $userId,
    'permissions' => ['can_send_messages' => false],
]);

$bot->api()->call(ApiMethod::PromoteChatMember, [
    'chat_id' => $chatId,
    'user_id' => $userId,
    'can_manage_chat' => true,
    'can_delete_messages' => true,
]);

$bot->api()->call(ApiMethod::LeaveChat, ['chat_id' => $chatId]); // the bot leaves the chat
```

## Pinning messages

```php
$bot->api()->call(ApiMethod::PinChatMessage, ['chat_id' => $chatId, 'message_id' => $messageId]);
$bot->api()->call(ApiMethod::UnpinChatMessage, ['chat_id' => $chatId, 'message_id' => $messageId]);
$bot->api()->call(ApiMethod::UnpinAllChatMessages, ['chat_id' => $chatId]);
```

## Chat settings

```php
$bot->api()->call(ApiMethod::SetChatTitle, ['chat_id' => $chatId, 'title' => 'New Title']);
$bot->api()->call(ApiMethod::SetChatDescription, ['chat_id' => $chatId, 'description' => 'About this chat']);
$bot->api()->call(ApiMethod::SetChatPhoto, ['chat_id' => $chatId, 'photo' => new CURLFile('/path/to/photo.jpg')]);
$bot->api()->call(ApiMethod::DeleteChatPhoto, ['chat_id' => $chatId]);

$bot->api()->call(ApiMethod::SetChatPermissions, [
    'chat_id' => $chatId,
    'permissions' => [
        'can_send_messages' => true,
        'can_send_photos' => false,
    ],
]);
```

All of these require the bot to be an administrator with the relevant
right in the target chat — Telegram returns an `ApiException` (see
[Error Handling](18-error-handling.md)) if it isn't.

## The chat menu button

The menu button is the button next to a private chat's text input that
can open a Mini App or a command list:

```php
$button = $bot->api()->call(ApiMethod::GetChatMenuButton, ['chat_id' => $chatId]); // omit chat_id for the global default

$bot->api()->call(ApiMethod::SetChatMenuButton, [
    'chat_id' => $chatId,
    'menu_button' => ['type' => 'commands'], // or ['type' => 'web_app', 'text' => '...', 'web_app' => ['url' => '...']]
]);
```

## Answering callback queries

Every tap on an inline keyboard button (see [Keyboards](08-keyboards.md))
generates a `callback_query` update that **must** be acknowledged, or the
user's Telegram client shows a loading spinner on the button until the
query times out:

```php
$bot->api()->call(ApiMethod::AnswerCallbackQuery, [
    'callback_query_id' => $update['callback_query']['id'],
]);

// Or show a toast / alert to the user instead of just clearing the spinner:
$bot->api()->call(ApiMethod::AnswerCallbackQuery, [
    'callback_query_id' => $update['callback_query']['id'],
    'text' => 'Saved!',
    'show_alert' => false, // true shows a blocking alert dialog instead of a toast
]);
```

Call this exactly once per callback query, as early in your handling as
practical — you can still do more work (like sending a follow-up message)
afterward.

## Method reference

| `ApiMethod` case | Telegram method | Purpose |
|---|---|---|
| `SendChatAction` | `sendChatAction` | Typing-style actions |
| `GetChat`, `GetChatMember`, `GetChatAdministrators`, `GetChatMemberCount` | `getChat`, `getChatMember`, `getChatAdministrators`, `getChatMemberCount` | Read chat info |
| `BanChatMember`, `UnbanChatMember`, `RestrictChatMember`, `PromoteChatMember`, `LeaveChat` | `banChatMember`, `unbanChatMember`, `restrictChatMember`, `promoteChatMember`, `leaveChat` | Membership management |
| `PinChatMessage`, `UnpinChatMessage`, `UnpinAllChatMessages` | `pinChatMessage`, `unpinChatMessage`, `unpinAllChatMessages` | Pinned messages |
| `SetChatTitle`, `SetChatDescription`, `SetChatPhoto`, `DeleteChatPhoto`, `SetChatPermissions` | `setChatTitle`, `setChatDescription`, `setChatPhoto`, `deleteChatPhoto`, `setChatPermissions` | Chat settings |
| `GetChatMenuButton`, `SetChatMenuButton` | `getChatMenuButton`, `setChatMenuButton` | The menu button |
| `AnswerCallbackQuery` | `answerCallbackQuery` | Acknowledge an inline keyboard tap |

---

[← Previous: Webhooks](11-webhooks.md) | [Documentation Home](README.md) | [Next: Polls, Inline Mode & Topics →](13-polls-inline-topics.md)
