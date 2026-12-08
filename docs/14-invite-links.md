[← Documentation Home](README.md)

# Invite Links

Invite link methods use `$bot->api()->call()`. The examples assume this import:

```php
use AhmCho\Telegram\Enums\ApiMethod;
```

These methods manage invite links for chats and channels that the bot administers. A chat has one permanent primary link. A bot can also create any number of named links. Each named link can expire, limit the number of members, or require approval.

## Create a link

```php
$link = $bot->api()->call(ApiMethod::CreateChatInviteLink, [
    'chat_id' => $chatId,
    'name' => 'Marketing Campaign A',
    'expire_date' => time() + 86400,  // Expires in 24 hours.
    'member_limit' => 100,             // Maximum number of joins.
]);

$inviteUrl = $link['invite_link']; // For example, https://t.me/+AbCdEfGhIjK
```

Set `creates_join_request` to `true` when each new member needs approval. Use it for gated groups:

```php
$link = $bot->api()->call(ApiMethod::CreateChatInviteLink, [
    'chat_id' => $chatId,
    'name' => 'Apply to join',
    'creates_join_request' => true,
]);
```

## Edit and revoke

```php
$bot->api()->call(ApiMethod::EditChatInviteLink, [
    'chat_id' => $chatId,
    'invite_link' => $inviteUrl,
    'name' => 'Renamed Campaign',
    'member_limit' => 50,
]);

$bot->api()->call(ApiMethod::RevokeChatInviteLink, [
    'chat_id' => $chatId,
    'invite_link' => $inviteUrl,
]); // Disables this link. To replace it, create a new link.
```

## The primary invite link

Each chat also has one primary link. It is separate from the named links:

```php
$primaryLink = $bot->api()->call(ApiMethod::ExportChatInviteLink, ['chat_id' => $chatId]);
// Creates a new primary link. The previous primary link stops working.
```

## Read link information

```php
$info = $bot->api()->call(ApiMethod::GetChatInviteLink, ['chat_id' => $chatId, 'invite_link' => $inviteUrl]);

$counts = $bot->api()->call(ApiMethod::GetChatInviteLinkCounts, ['chat_id' => $chatId]);
// Totals for the chat's invite links, including pending join requests.

$members = $bot->api()->call(ApiMethod::GetChatInviteLinkMembers, [
    'chat_id' => $chatId,
    'invite_link' => $inviteUrl,
]);
// Members who joined through this link.
```

## Subscription invite links

A channel can sell access with a subscription invite link. The subscription uses Telegram Stars:

```php
$bot->api()->call(ApiMethod::EditChatSubscriptionInviteLink, [
    'chat_id' => $chatId,
    'invite_link' => $inviteUrl,
    'name' => 'Premium tier',
]);
```

## Method reference

| `ApiMethod` case | Telegram API method |
|---|---|
| `CreateChatInviteLink` | `createChatInviteLink` |
| `EditChatInviteLink` | `editChatInviteLink` |
| `RevokeChatInviteLink` | `revokeChatInviteLink` |
| `ExportChatInviteLink` | `exportChatInviteLink` |
| `GetChatInviteLink` | `getChatInviteLink` |
| `GetChatInviteLinkCounts` | `getChatInviteLinkCounts` |
| `GetChatInviteLinkMembers` | `getChatInviteLinkMembers` |
| `EditChatSubscriptionInviteLink` | `editChatSubscriptionInviteLink` |

Every method takes `chat_id`. The methods that act on one link also take `invite_link`. These methods do not take `invite_link`: `CreateChatInviteLink`, `ExportChatInviteLink`, and `GetChatInviteLinkCounts`. The bot must have the `can_invite_users` administrator right in the chat.

---

[← Previous: Polls, Inline Mode & Topics](13-polls-inline-topics.md) | [Documentation Home](README.md) | [Next: Games & Payments →](15-games-and-payments.md)
