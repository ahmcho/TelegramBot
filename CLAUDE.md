# CLAUDE.md - Developer & AI Assistant Guide

## What is This Framework?

Modern, dependency-free PHP 8.5+ Telegram Bot Framework with a clean, single-route interface. Zero external dependencies required.

Namespace root: `AhmCho\Telegram`

Everything goes through the `TelegramBot` facade (`src/Bot/TelegramBot.php`). Every Telegram method is reached through `api()->call(ApiMethod::X, $params)`. The common ones also have typed facade methods (`sendMessage()`, `sendPhoto()`, `editMessageText()`, ...) that escape MarkdownV2 and call `api()->call()` underneath. The facade also exposes `media()`, `inline()`, `commands()`, `formatter()`, and `getLogger()`. Don't instantiate service classes directly.

## Reference Docs

This file stays short on purpose. Detailed reference material lives in `.claude/docs/`:

| Doc | Covers |
| --- | --- |
| [.claude/docs/architecture.md](.claude/docs/architecture.md) | Layer diagram, design patterns, full directory tree, critical-files table |
| [.claude/docs/api-reference.md](.claude/docs/api-reference.md) | Facade typed methods and accessors, retry, MediaService, InlineService, CommandHandler, ApiService, Bulk, Configuration, Logging, Exceptions |
| [.claude/docs/formatting-and-keyboards.md](.claude/docs/formatting-and-keyboards.md) | `TextFormatterInterface`, MarkdownV2Formatter, HtmlFormatter, InlineKeyboardBuilder, ReplyKeyboardBuilder |
| [.claude/docs/webhooks-and-bulk.md](.claude/docs/webhooks-and-bulk.md) | Webhook setup/handling, CommandHandler usage, sendBulk/broadcast examples, running tests |
| [.claude/docs/extending.md](.claude/docs/extending.md) | Where logic belongs, what to avoid, how to add API methods/services safely, code conventions |

Read the relevant doc before making a change in that area — don't guess method signatures from memory.

## User-Facing Docs (`docs/`)

`docs/` is a separate, Laravel-style documentation set for people *using* this framework (not contributors working on internals). It's 23 numbered pages plus `docs/README.md` as the table-of-contents hub, each with Previous/Next navigation, covering installation through the cookbook and the 2.0 upgrade guide (`docs/23-upgrading.md`).

**When you change public behavior, update the matching `docs/` page in the same commit.** A new accessor or service needs its own `docs/NN-topic.md` page or a section in an existing one, linked into `docs/README.md`'s table of contents. A removed or renamed call must appear in `docs/23-upgrading.md`. A changed default or signature needs the matching page's examples corrected. Stale user-facing docs are worse than none — they actively mislead.

## Quick Orientation

```
src/Bot/TelegramBot.php       Facade — start here
src/Api/Methods/              One service class per Telegram feature area
src/Api/ApiService.php        The single route to Telegram (call(ApiMethod, params))
src/Bulk/                     Parallel-request bulk sending
src/Client/                   HTTP transport: CurlHttpClient + HttpClientInterface
src/Config/                   BotConfig (immutable) + .env loading
src/Logging/                  Two-method LoggerInterface, NullLogger, file logger
src/Keyboard/                 Inline & reply keyboard builders
src/Formatting/               MarkdownV2 / HTML text formatters
src/Command/CommandHandler.php Command routing for webhook updates
public/webhook.php            Production webhook endpoint
tests/                        Unit / Integration / EndToEnd
```

See [.claude/docs/architecture.md](.claude/docs/architecture.md) for the full tree and layer diagram.

## Golden Rules

- Use the `TelegramBot` typed methods and accessors. Never instantiate `Api/Methods/*` classes directly. Call Telegram methods without a typed method through `$bot->api()->call(ApiMethod::X, ...)`. Don't add a service class that only forwards parameters; add a typed facade method only when it needs escaping, uploads, or fan-out.
- Typed send methods take required parameters positionally and optional ones in `$options`. `chat_id` and the media or text field always come from the positional arguments, never from `$options`.
- Send methods auto-escape `text` (`sendMessage`, `editMessageText`, bulk) and `caption` (media sends, `editMessageCaption`) when `parse_mode => 'MarkdownV2'`. `sendMediaGroup()` does not escape. For text that is already MarkdownV2-formatted, use `api()->call()`, which never escapes. Raw bulk twins (`sendBulkRaw`, `broadcastRaw`) exist for fan-out.
- The logger is never null. `getLogger()` and the injected logger are `NullLogger` when logging is off.
- `declare(strict_types=1);` at the top of every file; one class per file; namespace mirrors directory structure under `AhmCho\Telegram`.
- Changing public behavior means updating both this doc set (if internals moved) and the matching `docs/NN-*.md` page (if user-facing behavior changed).

---

**Last Updated:** 2026-12-07
**Framework Version:** 2.0 (breaking: see docs/23-upgrading.md)
**PHP Version:** 8.5+
