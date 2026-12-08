[← Documentation Home](README.md)

# Chats & Administration

This page covers chat-level methods. You read chat information, manage members and permissions, pin messages, change chat settings, set the menu button, and answer callback queries. Each example uses `$bot->api()->call()` with an `ApiMethod` case. The examples assume this import:

```php
use AhmCho\Telegram\Enums\ApiMethod;
```

## Read chat information

```php
$chat = $bot->api()->call(ApiMethod::GetChat, ['chat_id' => $chatId]);
// $chat['type'] is 'private', 'group', 'supergroup', or 'channel'.

$member = $bot->api()->call(ApiMethod::GetChatMember, ['chat_id' => $chatId, 'user_id' => $userId]);
$admins = $bot->api()->call(ApiMethod::GetChatAdministrators, ['chat_id' => $chatId]);
$count = $bot->api()->call(ApiMethod::GetChatMemberCount, ['chat_id' => $chatId]); // int
```

## Chat actions ("typing...")

```php
use AhmCho\Telegram\Enums\ChatAction;

$bot->api()->call(ApiMethod::SendChatAction, [
    'chat_id' => $chatId,
    'action' => ChatAction::Typing->value, // Shows "typing..." for a few seconds.
]);
```

`ChatAction` (`src/Enums/ChatAction.php`) lists the actions that Telegram supports. The list includes `Typing`, `UploadPhoto`, `RecordVideo`, `UploadVideo`, `RecordVoice`, `UploadVoice`, `UploadDocument`, `FindLocation`, `RecordVideoNote`, and `UploadVideoNote`. Send the matching action before a slow task, such as creating a document. The user then sees feedback instead of silence.

## Manage members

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

$bot->api()->call(ApiMethod::LeaveChat, ['chat_id' => $chatId]); // The bot leaves the chat.
```

## Pin messages

```php
$bot->api()->call(ApiMethod::PinChatMessage, ['chat_id' => $chatId, 'message_id' => $messageId]);
$bot->api()->call(ApiMethod::UnpinChatMessage, ['chat_id' => $chatId, 'message_id' => $messageId]);
$bot->api()->call(ApiMethod::UnpinAllChatMessages, ['chat_id' => $chatId]);
```

## Change chat settings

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

The bot needs the administrator right for each of these changes in the target chat. Without that right, Telegram returns an error, and the framework throws an `ApiException`. See [Error Handling](18-error-handling.md).

## The chat menu button

The menu button sits next to the text input of a private chat. It opens a Mini App or a list of commands:

```php
$button = $bot->api()->call(ApiMethod::GetChatMenuButton, ['chat_id' => $chatId]); // Omit chat_id to read the global default.

$bot->api()->call(ApiMethod::SetChatMenuButton, [
    'chat_id' => $chatId,
    'menu_button' => ['type' => 'commands'], // Or ['type' => 'web_app', 'text' => '...', 'web_app' => ['url' => '...']]
]);
```

## Answer callback queries

Each tap on an inline keyboard button (see [Keyboards](08-keyboards.md)) sends a `callback_query` update. The bot must answer each one. If it does not, the user's app shows a loading indicator on the button until the query times out.

```php
$bot->api()->call(ApiMethod::AnswerCallbackQuery, [
    'callback_query_id' => $update['callback_query']['id'],
]);

// Show a toast or an alert instead of only clearing the indicator.
$bot->api()->call(ApiMethod::AnswerCallbackQuery, [
    'callback_query_id' => $update['callback_query']['id'],
    'text' => 'Saved!',
    'show_alert' => false, // true shows a dialog that the user must close.
]);
```

Answer each callback query once. Answer it early in your handler. You can still send a follow-up message after you answer.

## Method reference

| `ApiMethod` case | Telegram method | Purpose |
|---|---|---|
| `SendChatAction` | `sendChatAction` | Chat actions, such as typing |
| `GetChat`, `GetChatMember`, `GetChatAdministrators`, `GetChatMemberCount` | `getChat`, `getChatMember`, `getChatAdministrators`, `getChatMemberCount` | Read chat information |
| `BanChatMember`, `UnbanChatMember`, `RestrictChatMember`, `PromoteChatMember`, `LeaveChat` | `banChatMember`, `unbanChatMember`, `restrictChatMember`, `promoteChatMember`, `leaveChat` | Manage members |
| `PinChatMessage`, `UnpinChatMessage`, `UnpinAllChatMessages` | `pinChatMessage`, `unpinChatMessage`, `unpinAllChatMessages` | Pinned messages |
| `SetChatTitle`, `SetChatDescription`, `SetChatPhoto`, `DeleteChatPhoto`, `SetChatPermissions` | `setChatTitle`, `setChatDescription`, `setChatPhoto`, `deleteChatPhoto`, `setChatPermissions` | Chat settings |
| `GetChatMenuButton`, `SetChatMenuButton` | `getChatMenuButton`, `setChatMenuButton` | Menu button |
| `AnswerCallbackQuery` | `answerCallbackQuery` | Answer an inline keyboard tap |

---

[← Previous: Webhooks](11-webhooks.md) | [Documentation Home](README.md) | [Next: Polls, Inline Mode & Topics →](13-polls-inline-topics.md)
