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
| `$bot->chats()->sendAction()` | `$bot->api()->call(ApiMethod::SEND_CHAT_ACTION, ...)` |
| `$bot->chats()->getChat()` | `$bot->api()->call(ApiMethod::GET_CHAT, ...)` |
| `$bot->chats()->getMember()` | `$bot->api()->call(ApiMethod::GET_CHAT_MEMBER, ...)` |
| `$bot->chats()->getAdministrators()` | `$bot->api()->call(ApiMethod::GET_CHAT_ADMINISTRATORS, ...)` |
| `$bot->chats()->getMemberCount()` | `$bot->api()->call(ApiMethod::GET_CHAT_MEMBER_COUNT, ...)` |
| `$bot->chats()->banMember()` | `$bot->api()->call(ApiMethod::BAN_CHAT_MEMBER, ...)` |
| `$bot->chats()->unbanMember()` | `$bot->api()->call(ApiMethod::UNBAN_CHAT_MEMBER, ...)` |
| `$bot->chats()->restrictMember()` | `$bot->api()->call(ApiMethod::RESTRICT_CHAT_MEMBER, ...)` |
| `$bot->chats()->promoteMember()` | `$bot->api()->call(ApiMethod::PROMOTE_CHAT_MEMBER, ...)` |
| `$bot->chats()->leave()` | `$bot->api()->call(ApiMethod::LEAVE_CHAT, ...)` |
| `$bot->chats()->pinMessage()` | `$bot->api()->call(ApiMethod::PIN_CHAT_MESSAGE, ...)` |
| `$bot->chats()->unpinMessage()` | `$bot->api()->call(ApiMethod::UNPIN_CHAT_MESSAGE, ...)` |
| `$bot->chats()->unpinAllMessages()` | `$bot->api()->call(ApiMethod::UNPIN_ALL_CHAT_MESSAGES, ...)` |
| `$bot->chats()->setChatTitle()` | `$bot->api()->call(ApiMethod::SET_CHAT_TITLE, ...)` |
| `$bot->chats()->setChatDescription()` | `$bot->api()->call(ApiMethod::SET_CHAT_DESCRIPTION, ...)` |
| `$bot->chats()->setChatPhoto()` | `$bot->api()->call(ApiMethod::SET_CHAT_PHOTO, ...)` |
| `$bot->chats()->deleteChatPhoto()` | `$bot->api()->call(ApiMethod::DELETE_CHAT_PHOTO, ...)` |
| `$bot->chats()->setChatPermissions()` | `$bot->api()->call(ApiMethod::SET_CHAT_PERMISSIONS, ...)` |
| `$bot->chats()->getMenuButton()` | `$bot->api()->call(ApiMethod::GET_CHAT_MENU_BUTTON, ...)` |
| `$bot->chats()->setMenuButton()` | `$bot->api()->call(ApiMethod::SET_CHAT_MENU_BUTTON, ...)` |
| `$bot->chats()->answerCallbackQuery()` | `$bot->api()->call(ApiMethod::ANSWER_CALLBACK_QUERY, ...)` |
| `$bot->webhooks()->set()` | `$bot->api()->call(ApiMethod::SET_WEBHOOK, ...)` |
| `$bot->webhooks()->getInfo()` | `$bot->api()->call(ApiMethod::GET_WEBHOOK_INFO, ...)` |
| `$bot->webhooks()->delete()` | `$bot->api()->call(ApiMethod::DELETE_WEBHOOK, ...)` |
| `$bot->polls()->send()` | `$bot->api()->call(ApiMethod::SEND_POLL, ...)` |
| `$bot->polls()->stop()` | `$bot->api()->call(ApiMethod::STOP_POLL, ...)` |
| `$bot->polls()->close()` | `$bot->api()->call(ApiMethod::CLOSE_POLL, ...)` |
| `$bot->topics()->create()` | `$bot->api()->call(ApiMethod::CREATE_FORUM_TOPIC, ...)` |
| `$bot->topics()->edit()` | `$bot->api()->call(ApiMethod::EDIT_FORUM_TOPIC, ...)` |
| `$bot->topics()->close()` | `$bot->api()->call(ApiMethod::CLOSE_FORUM_TOPIC, ...)` |
| `$bot->topics()->reopen()` | `$bot->api()->call(ApiMethod::REOPEN_FORUM_TOPIC, ...)` |
| `$bot->topics()->delete()` | `$bot->api()->call(ApiMethod::DELETE_FORUM_TOPIC, ...)` |
| `$bot->topics()->unpinAll()` | `$bot->api()->call(ApiMethod::UNPIN_ALL_FORUM_TOPIC_MESSAGES, ...)` |
| `$bot->topics()->editGeneral()` | `$bot->api()->call(ApiMethod::EDIT_GENERAL_FORUM_TOPIC, ...)` |
| `$bot->topics()->closeGeneral()` | `$bot->api()->call(ApiMethod::CLOSE_GENERAL_FORUM_TOPIC, ...)` |
| `$bot->topics()->reopenGeneral()` | `$bot->api()->call(ApiMethod::REOPEN_GENERAL_FORUM_TOPIC, ...)` |
| `$bot->topics()->hideGeneral()` | `$bot->api()->call(ApiMethod::HIDE_GENERAL_FORUM_TOPIC, ...)` |
| `$bot->topics()->unhideGeneral()` | `$bot->api()->call(ApiMethod::UNHIDE_GENERAL_FORUM_TOPIC, ...)` |
| `$bot->topics()->get()` | `$bot->api()->call(ApiMethod::GET_FORUM_TOPIC, ...)` |
| `$bot->topics()->getAll()` | `$bot->api()->call(ApiMethod::GET_FORUM_TOPICS, ...)` |
| `$bot->topics()->getIconStickers()` | `$bot->api()->call(ApiMethod::GET_FORUM_TOPIC_ICON_STICKERS, ...)` |
| `$bot->inviteLinks()->create()` | `$bot->api()->call(ApiMethod::CREATE_CHAT_INVITE_LINK, ...)` |
| `$bot->inviteLinks()->edit()` | `$bot->api()->call(ApiMethod::EDIT_CHAT_INVITE_LINK, ...)` |
| `$bot->inviteLinks()->revoke()` | `$bot->api()->call(ApiMethod::REVOKE_CHAT_INVITE_LINK, ...)` |
| `$bot->inviteLinks()->export()` | `$bot->api()->call(ApiMethod::EXPORT_CHAT_INVITE_LINK, ...)` |
| `$bot->inviteLinks()->get()` | `$bot->api()->call(ApiMethod::GET_CHAT_INVITE_LINK, ...)` |
| `$bot->inviteLinks()->getCounts()` | `$bot->api()->call(ApiMethod::GET_CHAT_INVITE_LINK_COUNTS, ...)` |
| `$bot->inviteLinks()->getMembers()` | `$bot->api()->call(ApiMethod::GET_CHAT_INVITE_LINK_MEMBERS, ...)` |
| `$bot->inviteLinks()->editSubscription()` | `$bot->api()->call(ApiMethod::EDIT_CHAT_SUBSCRIPTION_INVITE_LINK, ...)` |
| `$bot->games()->sendGame()` | `$bot->api()->call(ApiMethod::SEND_GAME, ...)` |
| `$bot->games()->setGameScore()` | `$bot->api()->call(ApiMethod::SET_GAME_SCORE, ...)` |
| `$bot->games()->getGameHighScores()` | `$bot->api()->call(ApiMethod::GET_GAME_HIGH_SCORES, ...)` |
| `$bot->payments()->sendInvoice()` | `$bot->api()->call(ApiMethod::SEND_INVOICE, ...)` |
| `$bot->media()->sendSticker()` | `$bot->api()->call(ApiMethod::SEND_STICKER, ...)` |
| `$bot->media()->sendLocation()` | `$bot->api()->call(ApiMethod::SEND_LOCATION, ...)` |
| `$bot->media()->sendVenue()` | `$bot->api()->call(ApiMethod::SEND_VENUE, ...)` |
| `$bot->media()->sendContact()` | `$bot->api()->call(ApiMethod::SEND_CONTACT, ...)` |
| `$bot->media()->sendPoll()` | `$bot->api()->call(ApiMethod::SEND_POLL, ...)` |
| `$bot->media()->sendDice()` | `$bot->api()->call(ApiMethod::SEND_DICE, ...)` |
| `$bot->media()->getCustomEmojiStickers()` | `$bot->api()->call(ApiMethod::GET_CUSTOM_EMOJI_STICKERS, ...)` |
| `$bot->media()->getFile()` | `$bot->api()->call(ApiMethod::GET_FILE, ...)` |
| `$bot->messages()->sendRaw()` | `$bot->api()->call(ApiMethod::SEND_MESSAGE, ...)` |
| `$bot->messages()->editTextRaw()` | `$bot->api()->call(ApiMethod::EDIT_MESSAGE_TEXT, ...)` |
| `$bot->messages()->editCaptionRaw()` | `$bot->api()->call(ApiMethod::EDIT_MESSAGE_CAPTION, ...)` |
| `$bot->messages()->delete()` | `$bot->api()->call(ApiMethod::DELETE_MESSAGE, ...)` |
| `$bot->messages()->forward()` | `$bot->api()->call(ApiMethod::FORWARD_MESSAGE, ...)` |
| `$bot->messages()->copy()` | `$bot->api()->call(ApiMethod::COPY_MESSAGE, ...)` |
| `$bot->inline()->answer()` | `$bot->api()->call(ApiMethod::ANSWER_INLINE_QUERY, ...)` |
| `$bot->sendMessage($p)` | `$bot->messages()->send($p)` |
| `$bot->sendPhoto($p)` | `$bot->media()->sendPhoto($p)` |
| `$bot->getMe()` | `$bot->api()->call(ApiMethod::GET_ME)` |
| `$bot->getUpdates($p)` | `$bot->api()->call(ApiMethod::GET_UPDATES, $p)` |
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
- **New method.** `ApiMethod::ANSWER_PRE_CHECKOUT_QUERY` is available. See
  [Games & Payments](15-games-and-payments.md).

## Finding old calls in your code

```bash
grep -rnE -- '->(chats|webhooks|polls|topics|inviteLinks|games|payments)\(\)|sendMessageWithRetry|sendBulkWithRetry|BotFactory|StreamHttpClient|HttpClientFactory|getBulkManager' src/ app/
```

---

[← Previous: Cookbook](22-cookbook.md) | [Documentation Home](README.md)
