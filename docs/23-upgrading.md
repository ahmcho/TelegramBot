[← Documentation Home](README.md)

# Upgrading to 2.0

Version 2.0 removes the per-domain service classes that only forwarded
parameters to Telegram. Every Telegram method is now reached through one
route, `$bot->api()->call(ApiMethod::X, $params)`. Calls that need real
logic keep their accessors. This page lists every removed call and its
replacement.

Parameters and return values are unchanged. Only the call site moves. The
`api()->call()` route never escapes text, so the `Raw` single-message methods
map to the same `ApiMethod` case as before, with no escaping step.

## What stayed

| Accessor | Still provides |
|---|---|
| `$bot->api()` | `call(ApiMethod, array): mixed`, the route to every Telegram method |
| `$bot->messages()` | `send`, `editText`, `editCaption` (MarkdownV2 auto-escaping), `sendBulk`, `broadcast`, `sendBulkRaw`, `broadcastRaw` |
| `$bot->media()` | `sendPhoto`, `sendDocument`, `sendVideo`, `sendAudio`, `sendVoice`, `sendAnimation` (caption escaping), `sendMediaGroup`, `getFileDownloadUrl` |
| `$bot->inline()` | Result builders: `createArticle`, `createPhoto`, `createVideo`, `createAudio`, `createDocument`, `createLocation`, `createVenue`, `createContact`, `createGame` |
| `$bot->commands()`, `$bot->formatter()`, `$bot->getLogger()` | Unchanged. `getLogger()` now never returns `null`. |

## Removed calls and their replacements

Add `use AhmCho\Telegram\Enums\ApiMethod;` where you use these. The
parameter array passes through unchanged.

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
| `$bot->media()->sendSticker()` | `$bot->api()->call(ApiMethod::SendSticker, ...)` |
| `$bot->media()->sendLocation()` | `$bot->api()->call(ApiMethod::SendLocation, ...)` |
| `$bot->media()->sendVenue()` | `$bot->api()->call(ApiMethod::SendVenue, ...)` |
| `$bot->media()->sendContact()` | `$bot->api()->call(ApiMethod::SendContact, ...)` |
| `$bot->media()->sendPoll()` | `$bot->api()->call(ApiMethod::SendPoll, ...)` |
| `$bot->media()->sendDice()` | `$bot->api()->call(ApiMethod::SendDice, ...)` |
| `$bot->media()->getCustomEmojiStickers()` | `$bot->api()->call(ApiMethod::GetCustomEmojiStickers, ...)` |
| `$bot->media()->getFile()` | `$bot->api()->call(ApiMethod::GetFile, ...)` |
| `$bot->messages()->sendRaw()` | `$bot->api()->call(ApiMethod::SendMessage, ...)` |
| `$bot->messages()->editTextRaw()` | `$bot->api()->call(ApiMethod::EditMessageText, ...)` |
| `$bot->messages()->editCaptionRaw()` | `$bot->api()->call(ApiMethod::EditMessageCaption, ...)` |
| `$bot->messages()->delete()` | `$bot->api()->call(ApiMethod::DeleteMessage, ...)` |
| `$bot->messages()->forward()` | `$bot->api()->call(ApiMethod::ForwardMessage, ...)` |
| `$bot->messages()->copy()` | `$bot->api()->call(ApiMethod::CopyMessage, ...)` |
| `$bot->inline()->answer()` | `$bot->api()->call(ApiMethod::AnswerInlineQuery, ...)` |
| `$bot->sendMessage($p)` | `$bot->messages()->send($p)` |
| `$bot->sendPhoto($p)` | `$bot->media()->sendPhoto($p)` |
| `$bot->getMe()` | `$bot->api()->call(ApiMethod::GetMe)` |
| `$bot->getUpdates($p)` | `$bot->api()->call(ApiMethod::GetUpdates, $p)` |
| `$bot->sendMessageWithRetry($p, $o)` | `$bot->executeWithRetry(fn() => $bot->messages()->send($p), $o)` |
| `$bot->sendBulkWithRetry($m, $bo, $ro)` | `$bot->executeWithRetry(fn() => $bot->messages()->sendBulk($m, $bo), $ro)` |
| `BotFactory::create*()` | `new TelegramBot(...)` |
| `StreamHttpClient`, `HttpClientFactory` | `CurlHttpClient` (the default). The stream fallback is gone. |
| `LoggerFactory::createDefault()`, `LoggerFactory::createNull()` | `LoggerFactory::create()`, or `new NullLogger()` |
| `$logger->info(...)`, `->error(...)` and the other PSR level methods | `$logger->log('info', ...)` |
| `$bot->getLogger()` returning `null`, checked with `?->` | Returns a `NullLogger`. Remove the `?->` and null checks. |
| `$bot->api()->getBulkManager()` | Removed. Construct `BulkOperationManager` yourself, or use `messages()->sendBulk()`. |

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
