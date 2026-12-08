<div align="center">

# AhmCho\Telegram

**A PHP 8.5+ framework for Telegram bots**

A small framework with no external dependencies. Every Telegram method goes through one route.

![PHP Version](https://img.shields.io/badge/php-8.5%2B-blue.svg)
![License](https://img.shields.io/badge/license-MIT-green.svg)
![Zero Dependencies](https://img.shields.io/badge/dependencies-zero-brightgreen.svg)
![Type Safe](https://img.shields.io/badge/types-strict-red.svg)

</div>

---

## Features

- **No dependencies.** The framework is plain PHP.
- **PHP 8.5.** It uses current language features, such as property hooks, `array_first()` and `array_last()`, `json_validate()`, `#[NoDiscard]`, and the native `Uri` class.
- **One route.** Every Telegram method is called with `api()->call(ApiMethod::...)`. Services exist only where the framework adds logic.
- **Strict types.** The code uses `declare(strict_types=1)`, readonly properties, and enums.
- **Automatic escaping.** The framework escapes MarkdownV2 text and captions when you ask it to.
- **Bulk sends.** `sendBulk()` and `broadcast()` send requests in parallel with `curl_multi`.
- **Commands.** A built-in router handles `/command` messages and supports middleware.
- **Retries.** Failed requests are retried with exponential backoff. Rate limits use Telegram's `retry_after` value.
- **Logging.** The logger contract has two methods. `NullLogger` is the default. A file logger is included.

---

## Requirements

- PHP 8.5 or later
- Extensions: `curl`, `json`, `mbstring`

---

## Installation

```bash
# Clone the repository.
git clone https://github.com/ahmcho/TelegramBot.git tg-bots
cd tg-bots

# Create the environment file.
cp .env.example .env

# Open .env and set your bot token from @BotFather.
# TELEGRAM_BOT_TOKEN=your_actual_bot_token_here
```

---

## Quick Start

```php
<?php
require_once __DIR__ . '/autoload.php';

use AhmCho\Telegram\Bot\TelegramBot;
use AhmCho\Telegram\Enums\ApiMethod;

$bot = new TelegramBot(); // Reads TELEGRAM_BOT_TOKEN from .env or the environment.
$offset = 0;

while (true) {
    $updates = $bot->api()->call(ApiMethod::GetUpdates, ['offset' => $offset, 'timeout' => 30]);

    foreach ($updates as $update) {
        $offset = $update['update_id'] + 1;

        if (isset($update['message'])) {
            $bot->sendMessage(
                $update['message']['chat']['id'],
                'You said: ' . ($update['message']['text'] ?? '')
            );
        }
    }
}
```

---

## Documentation

This README is a short overview. The full guide is in [docs/README.md](docs/README.md). It covers services, commands, webhooks, keyboards, formatting, bulk operations, retries, error handling, logging, and a cookbook of complete recipes. Start with the [Introduction](docs/01-introduction.md) or the [Quickstart](docs/04-quickstart.md).

---

## Examples

| Example | Description |
|---------|-------------|
| `echo.php` | Echo bot with long polling |
| `commands-demo.php` | Command handler demo |
| `retry-demo.php` | Retries and rate limit handling |
| `media.php` | Media file handling |
| `admin.php` | Group administration |
| `menu.php` | Inline keyboard menu |
| `bulk-test.php` | Bulk messaging demo |
| `webhook.php` | Webhook bot |
| `setup-webhook.php` | CLI script that sets or deletes the webhook |
| `logger-test.php` | Logger usage: file logging, levels, and exception logging |
| `ecommerce.php` | Product catalog and ordering flow |
| `multilanguage.php` | Language selection with reply and inline keyboards |
| `support.php` | Support ticket bot |

```bash
php examples/echo.php
php examples/commands-demo.php
php examples/retry-demo.php <chat_id>
```

---

## Development

```bash
vendor/bin/phpunit       # Run the tests.
vendor/bin/phpstan       # Run static analysis.
vendor/bin/rector        # Run automated refactoring. Add --dry-run to preview the changes.
vendor/bin/phpcs         # Check the code style.
```

For testing a bot that uses this framework, see [docs/21-testing.md](docs/21-testing.md).

---

## License

MIT License. You can use the framework in your own projects.

---

## Resources

- [Telegram Bot API documentation](https://core.telegram.org/bots/api)
- [@BotFather](https://t.me/BotFather): create and manage bots
- [Telegram Bots FAQ](https://core.telegram.org/bots/faq)

---

<div align="center">

Built for the Telegram community.

</div>
