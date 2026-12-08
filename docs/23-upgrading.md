[← Documentation Home](README.md)

# Upgrading to 2.0

Version 2.0 removes the per-domain service classes that only forwarded
parameters to Telegram. Every Telegram method is reached through one
route, `$bot->api()->call(ApiMethod::X, $params)`. The common methods that
need real logic (MarkdownV2 escaping, media-group uploads, bulk fan-out) are
typed methods on the facade, such as `$bot->sendMessage()`. This page lists
every removed call and its replacement.

Parameters and return values are unchanged. Only the call site moves. The
`api()->call()` route never escapes text, so the `Raw` single-message methods
map to the same `ApiMethod` case as before, with no escaping step.

## What stayed

| Accessor | Still provides |
|---|---|
| `$bot->api()` | `call(ApiMethod, array): mixed`, the route to every Telegram method |
| `$bot->sendMessage()`, `editMessageText()`, `editMessageCaption()` | MarkdownV2 auto-escaping of `text` and `caption` (see [Send methods on the facade](#send-methods-on-the-facade)) |
| `$bot->sendBulk()`, `broadcast()`, `sendBulkRaw()`, `broadcastRaw()` | Bulk fan-out (formerly on `$bot->messages()`) |
| `$bot->sendPhoto()`, `sendDocument()`, `sendVideo()`, `sendAudio()`, `sendVoice()`, `sendAnimation()`, `sendMediaGroup()` | Media sends with caption escaping and local `CURLFile` uploads |
| `$bot->media()` | `getFileDownloadUrl` only |
| `$bot->inline()` | Result builders: `createArticle`, `createPhoto`, `createVideo`, `createAudio`, `createDocument`, `createLocation`, `createVenue`, `createContact`, `createGame` |
| `$bot->commands()`, `$bot->formatter()`, `$bot->getLogger()` | Unchanged. `getLogger()` now never returns `null`. |

## Removed calls and their replacements

Add `use AhmCho\Telegram\Enums\ApiMethod;` where you use these. For
`api()->call()` replacements, the parameter array passes through unchanged.
For the typed facade methods, see [Send methods on the facade](#send-methods-on-the-facade).

| Before (1.x) | After (2.0) |
|---|---|
| `$bot->chats()->sendAction()` | `$bot->api()->call(ApiMethod::SendChatAction, ...)` |
| `$bot->chats()->getChat()` | `$bot->api()->call(ApiMethod::GetChat, ...)` |
| `$bot->chats()->getMember()` | `$bot->api()->call(ApiMethod::GetChatMember, ...)` |
| `$bot->chats()->getAdministrators()` | `$bot->api()->call(ApiMethod::GetChatAdministrators, ...)` |
| `$bot->chats()->getMemberCount()` | `$bot->api()->call(ApiMethod::GetChatMemberCount, ...)` |
| `$bot->chats()->banMember()` | `$bot->api()->call(ApiMethod::BanChatMember, ...)` |
| `$bot->chats()->unbanMember()` | `$bot->api()->call(ApiMethod::UnbanChatMember, ...)` |
| `$bot->chats()->restrictMember()` | `$bot->api()->call(ApiMethod::RestrictChatMember, ...)` |
| `$bot->chats()->promoteMember()` | `$bot->api()->call(ApiMethod::PromoteChatMember, ...)` |
| `$bot->chats()->leave()` | `$bot->api()->call(ApiMethod::LeaveChat, ...)` |
| `$bot->chats()->pinMessage()` | `$bot->api()->call(ApiMethod::PinChatMessage, ...)` |
| `$bot->chats()->unpinMessage()` | `$bot->api()->call(ApiMethod::UnpinChatMessage, ...)` |
| `$bot->chats()->unpinAllMessages()` | `$bot->api()->call(ApiMethod::UnpinAllChatMessages, ...)` |
| `$bot->chats()->setChatTitle()` | `$bot->api()->call(ApiMethod::SetChatTitle, ...)` |
| `$bot->chats()->setChatDescription()` | `$bot->api()->call(ApiMethod::SetChatDescription, ...)` |
| `$bot->chats()->setChatPhoto()` | `$bot->api()->call(ApiMethod::SetChatPhoto, ...)` |
| `$bot->chats()->deleteChatPhoto()` | `$bot->api()->call(ApiMethod::DeleteChatPhoto, ...)` |
| `$bot->chats()->setChatPermissions()` | `$bot->api()->call(ApiMethod::SetChatPermissions, ...)` |
| `$bot->chats()->getMenuButton()` | `$bot->api()->call(ApiMethod::GetChatMenuButton, ...)` |
| `$bot->chats()->setMenuButton()` | `$bot->api()->call(ApiMethod::SetChatMenuButton, ...)` |
| `$bot->chats()->answerCallbackQuery()` | `$bot->api()->call(ApiMethod::AnswerCallbackQuery, ...)` |
| `$bot->webhooks()->set()` | `$bot->api()->call(ApiMethod::SetWebhook, ...)` |
| `$bot->webhooks()->getInfo()` | `$bot->api()->call(ApiMethod::GetWebhookInfo, ...)` |
| `$bot->webhooks()->delete()` | `$bot->api()->call(ApiMethod::DeleteWebhook, ...)` |
| `$bot->polls()->send()` | `$bot->api()->call(ApiMethod::SendPoll, ...)` |
| `$bot->polls()->stop()` | `$bot->api()->call(ApiMethod::StopPoll, ...)` |
| `$bot->polls()->close()` | `$bot->api()->call(ApiMethod::ClosePoll, ...)` |
| `$bot->topics()->create()` | `$bot->api()->call(ApiMethod::CreateForumTopic, ...)` |
| `$bot->topics()->edit()` | `$bot->api()->call(ApiMethod::EditForumTopic, ...)` |
| `$bot->topics()->close()` | `$bot->api()->call(ApiMethod::CloseForumTopic, ...)` |
| `$bot->topics()->reopen()` | `$bot->api()->call(ApiMethod::ReopenForumTopic, ...)` |
| `$bot->topics()->delete()` | `$bot->api()->call(ApiMethod::DeleteForumTopic, ...)` |
| `$bot->topics()->unpinAll()` | `$bot->api()->call(ApiMethod::UnpinAllForumTopicMessages, ...)` |
| `$bot->topics()->editGeneral()` | `$bot->api()->call(ApiMethod::EditGeneralForumTopic, ...)` |
| `$bot->topics()->closeGeneral()` | `$bot->api()->call(ApiMethod::CloseGeneralForumTopic, ...)` |
| `$bot->topics()->reopenGeneral()` | `$bot->api()->call(ApiMethod::ReopenGeneralForumTopic, ...)` |
| `$bot->topics()->hideGeneral()` | `$bot->api()->call(ApiMethod::HideGeneralForumTopic, ...)` |
| `$bot->topics()->unhideGeneral()` | `$bot->api()->call(ApiMethod::UnhideGeneralForumTopic, ...)` |
| `$bot->topics()->get()` | `$bot->api()->call(ApiMethod::GetForumTopic, ...)` |
| `$bot->topics()->getAll()` | `$bot->api()->call(ApiMethod::GetForumTopics, ...)` |
| `$bot->topics()->getIconStickers()` | `$bot->api()->call(ApiMethod::GetForumTopicIconStickers, ...)` |
| `$bot->inviteLinks()->create()` | `$bot->api()->call(ApiMethod::CreateChatInviteLink, ...)` |
| `$bot->inviteLinks()->edit()` | `$bot->api()->call(ApiMethod::EditChatInviteLink, ...)` |
| `$bot->inviteLinks()->revoke()` | `$bot->api()->call(ApiMethod::RevokeChatInviteLink, ...)` |
| `$bot->inviteLinks()->export()` | `$bot->api()->call(ApiMethod::ExportChatInviteLink, ...)` |
| `$bot->inviteLinks()->get()` | `$bot->api()->call(ApiMethod::GetChatInviteLink, ...)` |
| `$bot->inviteLinks()->getCounts()` | `$bot->api()->call(ApiMethod::GetChatInviteLinkCounts, ...)` |
| `$bot->inviteLinks()->getMembers()` | `$bot->api()->call(ApiMethod::GetChatInviteLinkMembers, ...)` |
| `$bot->inviteLinks()->editSubscription()` | `$bot->api()->call(ApiMethod::EditChatSubscriptionInviteLink, ...)` |
| `$bot->games()->sendGame()` | `$bot->api()->call(ApiMethod::SendGame, ...)` |
| `$bot->games()->setGameScore()` | `$bot->api()->call(ApiMethod::SetGameScore, ...)` |
| `$bot->games()->getGameHighScores()` | `$bot->api()->call(ApiMethod::GetGameHighScores, ...)` |
| `$bot->payments()->sendInvoice()` | `$bot->api()->call(ApiMethod::SendInvoice, ...)` |
| `$bot->media()->sendSticker()` | `$bot->sendSticker($chatId, $sticker, $options)` |
| `$bot->media()->sendLocation()` | `$bot->sendLocation($chatId, $latitude, $longitude, $options)` |
| `$bot->media()->sendVenue()` | `$bot->sendVenue($chatId, $latitude, $longitude, $title, $address, $options)` |
| `$bot->media()->sendContact()` | `$bot->sendContact($chatId, $phoneNumber, $firstName, $options)` |
| `$bot->media()->sendPoll()` | `$bot->sendPoll($chatId, $question, $pollOptions, $options)` |
| `$bot->media()->sendDice()` | `$bot->sendDice($chatId, $options)` |
| `$bot->media()->getCustomEmojiStickers()` | `$bot->api()->call(ApiMethod::GetCustomEmojiStickers, ...)` |
| `$bot->media()->getFile()` | `$bot->getFile($fileId)` |
| `$bot->messages()->sendRaw()` | `$bot->api()->call(ApiMethod::SendMessage, ...)` |
| `$bot->messages()->editTextRaw()` | `$bot->api()->call(ApiMethod::EditMessageText, ...)` |
| `$bot->messages()->editCaptionRaw()` | `$bot->api()->call(ApiMethod::EditMessageCaption, ...)` |
| `$bot->messages()->delete()` | `$bot->api()->call(ApiMethod::DeleteMessage, ...)` |
| `$bot->messages()->forward()` | `$bot->api()->call(ApiMethod::ForwardMessage, ...)` |
| `$bot->messages()->copy()` | `$bot->api()->call(ApiMethod::CopyMessage, ...)` |
| `$bot->inline()->answer()` | `$bot->api()->call(ApiMethod::AnswerInlineQuery, ...)` |
| `$bot->sendMessage($p)` (1.x array form) | `$bot->sendMessage($chatId, $text, $options)` |
| `$bot->sendPhoto($p)` (1.x array form) | `$bot->sendPhoto($chatId, $photo, $options)` |
| `$bot->getMe()` | `$bot->api()->call(ApiMethod::GetMe)` |
| `$bot->getUpdates($p)` | `$bot->api()->call(ApiMethod::GetUpdates, $p)` |
| `$bot->sendMessageWithRetry($p, $o)` | `$bot->executeWithRetry(fn() => $bot->sendMessage($chatId, $text, $options), $o)` |
| `$bot->sendBulkWithRetry($m, $bo, $ro)` | `$bot->executeWithRetry(fn() => $bot->sendBulk($m, $bo), $ro)` |
| `BotFactory::create*()` | `new TelegramBot(...)` |
| `StreamHttpClient`, `HttpClientFactory` | `CurlHttpClient` (the default). The stream fallback is gone. |
| `LoggerFactory::createDefault()`, `LoggerFactory::createNull()` | `LoggerFactory::create()`, or `new NullLogger()` |
| `$logger->info(...)`, `->error(...)` and the other PSR level methods | `$logger->log('info', ...)` |
| `$bot->getLogger()` returning `null`, checked with `?->` | Returns a `NullLogger`. Remove the `?->` and null checks. |
| `$bot->api()->getBulkManager()` | Removed. Construct `BulkOperationManager` yourself, or use `$bot->sendBulk()`. |

## Send methods on the facade

The send and edit methods that lived on `$bot->messages()` and `$bot->media()`
are now typed methods on `TelegramBot`. Each one routes through
`$bot->api()->call()`. The MarkdownV2 escaping is unchanged: `text` and
`caption` are escaped when `parse_mode` is `MarkdownV2`, except in
`sendMediaGroup()` and the `Raw` bulk twins.

The old calls take a parameter array. The new calls take the required
parameters as positional arguments and the optional ones as `$options`. A
`chat_id`, `text`, or media key inside `$options` is ignored, because the
positional argument always wins.

| Before (1.x / pre-facade) | After (2.0) |
|---|---|
| `$bot->messages()` (accessor) | Removed. Call the facade methods below on `$bot`. |
| `MessageService` (class) | Removed. Use `TelegramBot` methods. |
| `$bot->messages()->send($params)` | `$bot->sendMessage($chatId, $text, $options)` |
| `$bot->messages()->editText($params)` | `$bot->editMessageText($chatId, $messageId, $text, $options)` |
| `$bot->messages()->editCaption($params)` | `$bot->editMessageCaption($chatId, $messageId, $options)` |
| `$bot->messages()->sendBulk($messages, $options)` | `$bot->sendBulk($messages, $options)` (same arguments) |
| `$bot->messages()->sendBulkRaw($messages, $options)` | `$bot->sendBulkRaw($messages, $options)` (same arguments) |
| `$bot->messages()->broadcast($chatIds, $text, $common, $options)` | `$bot->broadcast($chatIds, $text, $common, $options)` (same arguments) |
| `$bot->messages()->broadcastRaw($chatIds, $text, $common, $options)` | `$bot->broadcastRaw($chatIds, $text, $common, $options)` (same arguments) |
| `$bot->media()->sendPhoto($params)` | `$bot->sendPhoto($chatId, $photo, $options)` |
| `$bot->media()->sendDocument($params)` | `$bot->sendDocument($chatId, $document, $options)` |
| `$bot->media()->sendVideo($params)` | `$bot->sendVideo($chatId, $video, $options)` |
| `$bot->media()->sendAudio($params)` | `$bot->sendAudio($chatId, $audio, $options)` |
| `$bot->media()->sendVoice($params)` | `$bot->sendVoice($chatId, $voice, $options)` |
| `$bot->media()->sendAnimation($params)` | `$bot->sendAnimation($chatId, $animation, $options)` |
| `$bot->media()->sendMediaGroup($params)` | `$bot->sendMediaGroup($chatId, $media, $options)` |

`sendBulk()`, `sendBulkRaw()`, `broadcast()`, and `broadcastRaw()` keep their
array-based arguments. Only their receiver changed.

**Inline-message edits lose auto-escaping.** The old `editText()` and
`editCaption()` escaped `text` and `caption` even when the edit was addressed
by `inline_message_id` instead of `chat_id`. `editMessageText()` and
`editMessageCaption()` require `chat_id` and `message_id`, so inline-message
edits now go through `$bot->api()->call(ApiMethod::EditMessageText, ...)`,
which never escapes. Escape the text yourself with `$bot->formatter()->escape()`
when you use `parse_mode => 'MarkdownV2'` for those edits.

## Behavior changes

- **Custom loggers.** The logger contract is `LoggerInterface::log()` and
  `logException()`. It is no longer PSR-3. Wrap a PSR-3 logger in a
  two-method adapter. See [Logging](19-logging.md).
- **Logger exceptions propagate.** The framework no longer swallows
  exceptions thrown by a logger. Keep custom loggers non-throwing.
- **Zero dependencies.** The bundled `Psr\Log` copy is removed. Nothing in
  `src/` or `autoload.php` loads it.
- **`true`-returning methods** such as `setChatMenuButton` no longer raise a
  `TypeError`. The result is returned as-is.
- **New method.** `ApiMethod::AnswerPreCheckoutQuery` is available. See
  [Games & Payments](15-games-and-payments.md).

## Enum case names

Every enum case moved from `SCREAMING_SNAKE_CASE` to `CamelCase`. Backed
values did not change, so `from()`, `tryFrom()`, and what is sent to Telegram
are identical. Only the case names differ. Acronyms follow the class
naming (`Html`, not `HTML`). Replace each old name in your code:

### `ApiMethod`

| Old case | New case |
|---|---|
| `ApiMethod::GET_UPDATES` | `ApiMethod::GetUpdates` |
| `ApiMethod::SEND_MESSAGE` | `ApiMethod::SendMessage` |
| `ApiMethod::EDIT_MESSAGE_TEXT` | `ApiMethod::EditMessageText` |
| `ApiMethod::EDIT_MESSAGE_CAPTION` | `ApiMethod::EditMessageCaption` |
| `ApiMethod::DELETE_MESSAGE` | `ApiMethod::DeleteMessage` |
| `ApiMethod::FORWARD_MESSAGE` | `ApiMethod::ForwardMessage` |
| `ApiMethod::COPY_MESSAGE` | `ApiMethod::CopyMessage` |
| `ApiMethod::GET_FILE` | `ApiMethod::GetFile` |
| `ApiMethod::SEND_MEDIA_GROUP` | `ApiMethod::SendMediaGroup` |
| `ApiMethod::SEND_PHOTO` | `ApiMethod::SendPhoto` |
| `ApiMethod::SEND_DOCUMENT` | `ApiMethod::SendDocument` |
| `ApiMethod::SEND_VIDEO` | `ApiMethod::SendVideo` |
| `ApiMethod::SEND_AUDIO` | `ApiMethod::SendAudio` |
| `ApiMethod::SEND_VOICE` | `ApiMethod::SendVoice` |
| `ApiMethod::SEND_ANIMATION` | `ApiMethod::SendAnimation` |
| `ApiMethod::SEND_STICKER` | `ApiMethod::SendSticker` |
| `ApiMethod::SEND_LOCATION` | `ApiMethod::SendLocation` |
| `ApiMethod::SEND_VENUE` | `ApiMethod::SendVenue` |
| `ApiMethod::SEND_CONTACT` | `ApiMethod::SendContact` |
| `ApiMethod::SEND_POLL` | `ApiMethod::SendPoll` |
| `ApiMethod::STOP_POLL` | `ApiMethod::StopPoll` |
| `ApiMethod::CLOSE_POLL` | `ApiMethod::ClosePoll` |
| `ApiMethod::SEND_DICE` | `ApiMethod::SendDice` |
| `ApiMethod::GET_CUSTOM_EMOJI_STICKERS` | `ApiMethod::GetCustomEmojiStickers` |
| `ApiMethod::SEND_CHAT_ACTION` | `ApiMethod::SendChatAction` |
| `ApiMethod::GET_ME` | `ApiMethod::GetMe` |
| `ApiMethod::GET_CHAT` | `ApiMethod::GetChat` |
| `ApiMethod::GET_CHAT_MEMBER` | `ApiMethod::GetChatMember` |
| `ApiMethod::GET_CHAT_ADMINISTRATORS` | `ApiMethod::GetChatAdministrators` |
| `ApiMethod::GET_CHAT_MEMBER_COUNT` | `ApiMethod::GetChatMemberCount` |
| `ApiMethod::BAN_CHAT_MEMBER` | `ApiMethod::BanChatMember` |
| `ApiMethod::UNBAN_CHAT_MEMBER` | `ApiMethod::UnbanChatMember` |
| `ApiMethod::RESTRICT_CHAT_MEMBER` | `ApiMethod::RestrictChatMember` |
| `ApiMethod::PROMOTE_CHAT_MEMBER` | `ApiMethod::PromoteChatMember` |
| `ApiMethod::LEAVE_CHAT` | `ApiMethod::LeaveChat` |
| `ApiMethod::PIN_CHAT_MESSAGE` | `ApiMethod::PinChatMessage` |
| `ApiMethod::UNPIN_CHAT_MESSAGE` | `ApiMethod::UnpinChatMessage` |
| `ApiMethod::UNPIN_ALL_CHAT_MESSAGES` | `ApiMethod::UnpinAllChatMessages` |
| `ApiMethod::SET_CHAT_TITLE` | `ApiMethod::SetChatTitle` |
| `ApiMethod::SET_CHAT_DESCRIPTION` | `ApiMethod::SetChatDescription` |
| `ApiMethod::SET_CHAT_PHOTO` | `ApiMethod::SetChatPhoto` |
| `ApiMethod::DELETE_CHAT_PHOTO` | `ApiMethod::DeleteChatPhoto` |
| `ApiMethod::SET_CHAT_PERMISSIONS` | `ApiMethod::SetChatPermissions` |
| `ApiMethod::GET_CHAT_MENU_BUTTON` | `ApiMethod::GetChatMenuButton` |
| `ApiMethod::SET_CHAT_MENU_BUTTON` | `ApiMethod::SetChatMenuButton` |
| `ApiMethod::CREATE_CHAT_INVITE_LINK` | `ApiMethod::CreateChatInviteLink` |
| `ApiMethod::EDIT_CHAT_INVITE_LINK` | `ApiMethod::EditChatInviteLink` |
| `ApiMethod::REVOKE_CHAT_INVITE_LINK` | `ApiMethod::RevokeChatInviteLink` |
| `ApiMethod::EXPORT_CHAT_INVITE_LINK` | `ApiMethod::ExportChatInviteLink` |
| `ApiMethod::GET_CHAT_INVITE_LINK` | `ApiMethod::GetChatInviteLink` |
| `ApiMethod::GET_CHAT_INVITE_LINK_COUNTS` | `ApiMethod::GetChatInviteLinkCounts` |
| `ApiMethod::GET_CHAT_INVITE_LINK_MEMBERS` | `ApiMethod::GetChatInviteLinkMembers` |
| `ApiMethod::EDIT_CHAT_SUBSCRIPTION_INVITE_LINK` | `ApiMethod::EditChatSubscriptionInviteLink` |
| `ApiMethod::CREATE_FORUM_TOPIC` | `ApiMethod::CreateForumTopic` |
| `ApiMethod::EDIT_FORUM_TOPIC` | `ApiMethod::EditForumTopic` |
| `ApiMethod::CLOSE_FORUM_TOPIC` | `ApiMethod::CloseForumTopic` |
| `ApiMethod::REOPEN_FORUM_TOPIC` | `ApiMethod::ReopenForumTopic` |
| `ApiMethod::DELETE_FORUM_TOPIC` | `ApiMethod::DeleteForumTopic` |
| `ApiMethod::UNPIN_ALL_FORUM_TOPIC_MESSAGES` | `ApiMethod::UnpinAllForumTopicMessages` |
| `ApiMethod::EDIT_GENERAL_FORUM_TOPIC` | `ApiMethod::EditGeneralForumTopic` |
| `ApiMethod::CLOSE_GENERAL_FORUM_TOPIC` | `ApiMethod::CloseGeneralForumTopic` |
| `ApiMethod::REOPEN_GENERAL_FORUM_TOPIC` | `ApiMethod::ReopenGeneralForumTopic` |
| `ApiMethod::HIDE_GENERAL_FORUM_TOPIC` | `ApiMethod::HideGeneralForumTopic` |
| `ApiMethod::UNHIDE_GENERAL_FORUM_TOPIC` | `ApiMethod::UnhideGeneralForumTopic` |
| `ApiMethod::GET_FORUM_TOPIC` | `ApiMethod::GetForumTopic` |
| `ApiMethod::GET_FORUM_TOPICS` | `ApiMethod::GetForumTopics` |
| `ApiMethod::GET_FORUM_TOPIC_ICON_STICKERS` | `ApiMethod::GetForumTopicIconStickers` |
| `ApiMethod::SET_WEBHOOK` | `ApiMethod::SetWebhook` |
| `ApiMethod::GET_WEBHOOK_INFO` | `ApiMethod::GetWebhookInfo` |
| `ApiMethod::DELETE_WEBHOOK` | `ApiMethod::DeleteWebhook` |
| `ApiMethod::ANSWER_CALLBACK_QUERY` | `ApiMethod::AnswerCallbackQuery` |
| `ApiMethod::ANSWER_INLINE_QUERY` | `ApiMethod::AnswerInlineQuery` |
| `ApiMethod::SEND_GAME` | `ApiMethod::SendGame` |
| `ApiMethod::SET_GAME_SCORE` | `ApiMethod::SetGameScore` |
| `ApiMethod::GET_GAME_HIGH_SCORES` | `ApiMethod::GetGameHighScores` |
| `ApiMethod::SEND_INVOICE` | `ApiMethod::SendInvoice` |
| `ApiMethod::ANSWER_PRE_CHECKOUT_QUERY` | `ApiMethod::AnswerPreCheckoutQuery` |

### `ChatAction`

| Old case | New case |
|---|---|
| `ChatAction::TYPING` | `ChatAction::Typing` |
| `ChatAction::UPLOAD_PHOTO` | `ChatAction::UploadPhoto` |
| `ChatAction::RECORD_VIDEO` | `ChatAction::RecordVideo` |
| `ChatAction::UPLOAD_VIDEO` | `ChatAction::UploadVideo` |
| `ChatAction::RECORD_VOICE` | `ChatAction::RecordVoice` |
| `ChatAction::UPLOAD_VOICE` | `ChatAction::UploadVoice` |
| `ChatAction::UPLOAD_DOCUMENT` | `ChatAction::UploadDocument` |
| `ChatAction::FIND_LOCATION` | `ChatAction::FindLocation` |
| `ChatAction::RECORD_VIDEO_NOTE` | `ChatAction::RecordVideoNote` |
| `ChatAction::UPLOAD_VIDEO_NOTE` | `ChatAction::UploadVideoNote` |

### `HttpMethod`

| Old case | New case |
|---|---|
| `HttpMethod::GET` | `HttpMethod::Get` |
| `HttpMethod::POST` | `HttpMethod::Post` |

### `ParseMode`

| Old case | New case |
|---|---|
| `ParseMode::MARKDOWN` | `ParseMode::Markdown` |
| `ParseMode::MARKDOWN_V2` | `ParseMode::MarkdownV2` |
| `ParseMode::HTML` | `ParseMode::Html` |

### `LogLevel`

| Old case | New case |
|---|---|
| `LogLevel::DEBUG` | `LogLevel::Debug` |
| `LogLevel::INFO` | `LogLevel::Info` |
| `LogLevel::NOTICE` | `LogLevel::Notice` |
| `LogLevel::WARNING` | `LogLevel::Warning` |
| `LogLevel::ERROR` | `LogLevel::Error` |
| `LogLevel::CRITICAL` | `LogLevel::Critical` |
| `LogLevel::ALERT` | `LogLevel::Alert` |
| `LogLevel::EMERGENCY` | `LogLevel::Emergency` |

## Finding old calls in your code

```bash
grep -rnE -- '->(chats|webhooks|polls|topics|inviteLinks|games|payments)\(\)|sendMessageWithRetry|sendBulkWithRetry|BotFactory|StreamHttpClient|HttpClientFactory|getBulkManager' src/ app/
```

---

[← Previous: Cookbook](22-cookbook.md) | [Documentation Home](README.md)
