[← Documentation Home](README.md)

# Introduction

## What is AhmCho\Telegram?

AhmCho\Telegram is a PHP 8.5+ framework for building Telegram bots. It wraps the [Telegram Bot API](https://core.telegram.org/bots/api) in an object-oriented interface. You write code like this:

```php
$bot->sendMessage(
    $chatId,
    'Hello, world!'
);
```

Without the framework, you write the HTTP request and the JSON encoding for each Telegram method yourself.

The framework has no external dependencies. You do not install Composer packages to use it. It runs on any PHP 8.5+ installation that has the `curl` extension.

## Why does this exist?

Most PHP Telegram bot libraries are one of two types:

- **Thin wrappers.** A thin wrapper calls `file_get_contents()` on a URL. It has no structure and no error handling.
- **Large frameworks.** A large framework depends on many Composer packages for a small set of HTTP calls.

AhmCho\Telegram takes a middle path. It provides typed enums, an exception hierarchy, retry logic, bulk sending, and logging. It needs only PHP and the `curl` extension.

## What problems does it solve?

- **MarkdownV2 escaping.** Telegram rejects a MarkdownV2 message that contains unescaped special characters. The framework escapes `text` and captions when `parse_mode` is `MarkdownV2`. See [Formatting Text](07-formatting-text.md).
- **API errors and network errors.** A rejected request returns `ok: false` from Telegram. A network failure is a different problem. The framework throws a different exception for each. See [Error Handling](18-error-handling.md).
- **Sending to many chats.** Sending one request after another is slow for a long recipient list. The bulk layer sends requests in parallel with `curl_multi_exec`. See [Bulk Operations & Broadcasting](16-bulk-operations.md).
- **Transient failures.** Networks fail, and Telegram returns HTTP 429 when a bot sends too many requests. The retry layer retries these failures with exponential backoff. For HTTP 429, it waits for the `retry_after` value. See [Retry & Resilience](17-retry-and-resilience.md).
- **Command routing.** You register a handler for each command. The router parses arguments, runs middleware, and calls a fallback for unknown commands. See [Commands](10-commands.md).
- **Keyboards.** Builders create inline keyboards and reply keyboards. You do not write the keyboard JSON by hand. See [Keyboards](08-keyboards.md).

## Design

- **Facade.** You create one `TelegramBot` object. Use its send methods and facade methods. Call any other Telegram method with `$bot->api()->call(ApiMethod::...)`. See [The Bot Facade](05-the-bot-facade.md).
- **One route.** Every request goes through `ApiService::call()`. The `ApiMethod` enum lists the supported Telegram methods. Your IDE completes the case names. Static analysis reports a misspelled case.
- **Immutable configuration.** A `BotConfig` object does not change after you create it. Each `with*()` method returns a new object.
- **Backed enums.** `ApiMethod`, `ParseMode`, `ChatAction`, and `LogLevel` are backed enums. You pass enum cases, not raw strings, where the framework accepts them.
- **Exceptions by default.** `BotConfig::$throwExceptions` is `true` by default. Single API calls always throw on failure. A bulk send throws `BulkSendException` only when every request fails. See [Error Handling](18-error-handling.md).

## Requirements

- PHP 8.5 or later. The code uses property hooks, `array_first()`, `json_validate()`, `#[NoDiscard]`, and the `Uri` class.
- The `curl` extension. `CurlHttpClient` throws an `HttpClientException` when `curl` is not loaded.
- The `json` and `mbstring` extensions.

## Where to go next

Read [Installation](02-installation.md) to set up the code and a bot token. Then read [Quickstart](04-quickstart.md) to run your first bot.

---

[← Documentation Home](README.md) | [Next: Installation →](02-installation.md)
